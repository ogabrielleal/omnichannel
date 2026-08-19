<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use PDO;
use RuntimeException;

final class PdvSyncService
{
    public function processBatch(array $sales, int $empresaId, int $userId): array
    {
        if (count($sales) > 100) throw new RuntimeException('Lote excede o limite de 100 vendas.');
        $pdo = Database::connection();
        $inventory = new InventoryService();
        $processed = 0;
        $duplicates = 0;
        $ids = [];

        $pdo->beginTransaction();
        try {
            foreach ($sales as $sale) {
                $uuid = (string)($sale['uuid_local'] ?? '');
                if (!preg_match('/^[a-f0-9-]{36}$/i', $uuid)) throw new RuntimeException('UUID local inválido.');

                $dup = $pdo->prepare('SELECT id FROM vendas WHERE uuid_local=:uuid LIMIT 1');
                $dup->execute([':uuid'=>$uuid]);
                if ($existing = $dup->fetchColumn()) {
                    $duplicates++;
                    $ids[] = (int)$existing;
                    continue;
                }

                SubscriptionService::assertMonthlyOrderCapacity($empresaId,1);

                $sessionId = (int)($sale['caixa_sessao_id'] ?? 0);
                $session = $pdo->prepare('SELECT id FROM caixa_sessoes WHERE id=:id AND empresa_id=:empresa_id AND status=\'ABERTO\' LIMIT 1');
                $session->execute([':id'=>$sessionId, ':empresa_id'=>$empresaId]);
                if (!$session->fetchColumn()) throw new RuntimeException('Sessão de caixa inválida ou fechada.');

                $items = $sale['itens'] ?? [];
                if (!is_array($items) || $items === []) throw new RuntimeException('Venda sem itens.');

                $subtotal = 0.0; $discount = 0.0;
                foreach ($items as $item) {
                    $qty = round((float)($item['quantidade'] ?? 0), 3);
                    $price = round((float)($item['preco_unitario'] ?? 0), 2);
                    $disc = round((float)($item['desconto'] ?? 0), 2);
                    if ($qty <= 0 || $price < 0 || $disc < 0) throw new RuntimeException('Item de venda inválido.');
                    $subtotal += $qty * $price;
                    $discount += $disc;
                }
                $total = round($subtotal - $discount, 2);
                if ($total < 0) throw new RuntimeException('Total da venda inválido.');

                $stmt = $pdo->prepare('INSERT INTO vendas (uuid_local,empresa_id,caixa_sessao_id,cliente_id,valor_subtotal,valor_desconto,valor_total,status,created_at) VALUES (:uuid,:empresa_id,:sessao,:cliente,:subtotal,:desconto,:total,\'CONCLUIDA\',NOW())');
                $stmt->execute([
                    ':uuid'=>$uuid, ':empresa_id'=>$empresaId, ':sessao'=>$sessionId,
                    ':cliente'=>isset($sale['cliente_id']) ? (int)$sale['cliente_id'] : null,
                    ':subtotal'=>round($subtotal,2), ':desconto'=>round($discount,2), ':total'=>$total,
                ]);
                $saleId = (int)$pdo->lastInsertId();

                foreach ($items as $item) {
                    $productId = (int)$item['produto_id'];
                    $qty = round((float)$item['quantidade'],3);
                    $price = round((float)$item['preco_unitario'],2);
                    $disc = round((float)($item['desconto'] ?? 0),2);
                    $line = round(($qty*$price)-$disc,2);
                    $i = $pdo->prepare('INSERT INTO venda_itens (empresa_id,venda_id,produto_id,quantidade,preco_unitario,desconto,valor_total) VALUES (:empresa_id,:venda,:produto,:qtd,:preco,:desconto,:total)');
                    $i->execute([':empresa_id'=>$empresaId,':venda'=>$saleId,':produto'=>$productId,':qtd'=>$qty,':preco'=>$price,':desconto'=>$disc,':total'=>$line]);
                    $inventory->move($empresaId,$productId,'VENDA_PDV',-$qty,$userId,$saleId,'Baixa por sincronização PDV');
                }

                $payments = $sale['pagamentos'] ?? [['forma'=>'DINHEIRO','valor'=>$total]];
                $paid = 0.0;
                foreach ($payments as $p) {
                    $method = strtoupper((string)($p['forma'] ?? ''));
                    if (!in_array($method,['DINHEIRO','CREDITO','DEBITO','PIX','CREDIARIO'],true)) throw new RuntimeException('Forma de pagamento inválida.');
                    $value = round((float)($p['valor'] ?? 0),2);
                    if ($value <= 0) throw new RuntimeException('Valor de pagamento inválido.');
                    $paid += $value;
                    $pay = $pdo->prepare('INSERT INTO venda_pagamentos (empresa_id,venda_id,forma,valor,referencia,created_at) VALUES (:empresa_id,:venda,:forma,:valor,:ref,NOW())');
                    $pay->execute([':empresa_id'=>$empresaId,':venda'=>$saleId,':forma'=>$method,':valor'=>$value,':ref'=>mb_substr((string)($p['referencia'] ?? ''),0,100)]);
                }
                if ($paid + 0.009 < $total) throw new RuntimeException('Pagamento insuficiente para concluir a venda.');

                $processed++; $ids[] = $saleId;
            }
            $pdo->commit();
            Audit::log('pdv.batch_sync','vendas',null,[],['processadas'=>$processed,'duplicadas'=>$duplicates]);
            return ['processed'=>$processed,'duplicates'=>$duplicates,'sale_ids'=>$ids];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
