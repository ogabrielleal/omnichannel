<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use PDO;
use RuntimeException;

final class DeliveryService
{
    public function createOrder(int $empresaId, array $payload): array
    {
        $items = $payload['items'] ?? [];
        if (!is_array($items) || $items === [] || count($items) > 100) throw new RuntimeException('Carrinho inválido.');
        $name = trim((string)($payload['customer_name'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($payload['phone'] ?? ''));
        $address = trim((string)($payload['address'] ?? ''));
        if (mb_strlen($name) < 2 || strlen($phone) < 10 || mb_strlen($address) < 8) throw new RuntimeException('Identificação e endereço são obrigatórios.');

        SubscriptionService::assertMonthlyOrderCapacity($empresaId,1);
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT id FROM clientes WHERE empresa_id=:empresa_id AND telefone=:phone LIMIT 1');
            $find->execute([':empresa_id'=>$empresaId,':phone'=>$phone]);
            $clientId = (int)($find->fetchColumn() ?: 0);
            if (!$clientId) {
                $ins = $pdo->prepare('INSERT INTO clientes (empresa_id,nome,telefone,endereco,created_at) VALUES (:empresa_id,:nome,:telefone,:endereco,NOW())');
                $ins->execute([':empresa_id'=>$empresaId,':nome'=>$name,':telefone'=>$phone,':endereco'=>$address]);
                $clientId = (int)$pdo->lastInsertId();
            }

            $subtotal = 0.0; $normalized = [];
            $productStmt = $pdo->prepare("SELECT p.id,p.nome,p.preco_delivery,p.preco_venda,p.estoque_atual,p.ativo FROM produtos p WHERE p.id=:id AND p.empresa_id=:empresa_id LIMIT 1 FOR UPDATE");
            $reservationStmt = $pdo->prepare("SELECT id, quantidade FROM estoque_reservas WHERE empresa_id=:empresa_id AND produto_id=:produto_id AND status='ACTIVE' AND (expires_at IS NULL OR expires_at>NOW()) FOR UPDATE");
            foreach ($items as $item) {
                $id=(int)($item['product_id']??0); $qty=round((float)($item['quantity']??0),3);
                if ($id<=0 || $qty<=0) throw new RuntimeException('Item inválido no carrinho.');
                $productStmt->execute([':id'=>$id,':empresa_id'=>$empresaId]);
                $p=$productStmt->fetch(PDO::FETCH_ASSOC);
                if(!$p || !(int)$p['ativo']) throw new RuntimeException('Produto indisponível.');
                $reservationStmt->execute([':empresa_id'=>$empresaId, ':produto_id'=>$id]);
                $reserved = array_sum(array_map(static fn(array $row): float => (float)$row['quantidade'], $reservationStmt->fetchAll(PDO::FETCH_ASSOC)));
                if(((float)$p['estoque_atual']-$reserved) + 0.0001 < $qty) throw new RuntimeException('Estoque disponível insuficiente para ' . $p['nome'] . '.');
                $price=(float)$p['preco_delivery']>0?(float)$p['preco_delivery']:(float)$p['preco_venda'];
                $line=round($price*$qty,2); $subtotal += $line;
                $normalized[]=['id'=>$id,'name'=>$p['nome'],'qty'=>$qty,'price'=>$price,'total'=>$line];
            }
            $feeStmt=$pdo->prepare("SELECT setting_value FROM system_settings WHERE empresa_id=:empresa AND setting_key='delivery_fee_default' LIMIT 1");$feeStmt->execute([':empresa'=>$empresaId]);$fee=max(0,round((float)($feeStmt->fetchColumn()?:0),2));
            $method=strtoupper((string)($payload['payment_method']??'PIX_ONLINE'));
            if(!in_array($method,['PIX_ONLINE','CARTAO_ENTREGA','DINHEIRO'],true)) throw new RuntimeException('Forma de pagamento inválida.');
            $pin=(string)random_int(1000,9999);
            $uuid=uuid_v4();
            $order=$pdo->prepare('INSERT INTO pedidos_delivery (uuid,empresa_id,cliente_id,status,valor_subtotal,taxa_entrega,valor_total,forma_pagamento,troco_para,pin_confirmacao,endereco_entrega,created_at,updated_at) VALUES (:uuid,:empresa_id,:cliente,\'RECEBIDO\',:subtotal,:fee,:total,:method,:change,:pin,:address,NOW(),NOW())');
            $order->execute([':uuid'=>$uuid,':empresa_id'=>$empresaId,':cliente'=>$clientId,':subtotal'=>round($subtotal,2),':fee'=>$fee,':total'=>round($subtotal+$fee,2),':method'=>$method,':change'=>isset($payload['change_for'])?(float)$payload['change_for']:null,':pin'=>$pin,':address'=>$address]);
            $orderId=(int)$pdo->lastInsertId();
            $oi=$pdo->prepare('INSERT INTO pedido_itens (empresa_id,pedido_id,produto_id,quantidade,preco_unitario,valor_total) VALUES (:empresa_id,:pedido,:produto,:qtd,:preco,:total)');
            $reserve=$pdo->prepare("INSERT INTO estoque_reservas (empresa_id,produto_id,pedido_delivery_id,quantidade,status,expires_at,created_at) VALUES (:empresa,:produto,:pedido,:qtd,'ACTIVE',DATE_ADD(NOW(),INTERVAL 30 MINUTE),NOW())");
            foreach($normalized as $i){$oi->execute([':empresa_id'=>$empresaId,':pedido'=>$orderId,':produto'=>$i['id'],':qtd'=>$i['qty'],':preco'=>$i['price'],':total'=>$i['total']]);$reserve->execute([':empresa'=>$empresaId,':produto'=>$i['id'],':pedido'=>$orderId,':qtd'=>$i['qty']]);}
            $ev=$pdo->prepare('INSERT INTO delivery_events (empresa_id,pedido_id,status,message,created_at) VALUES (:empresa_id,:pedido,\'RECEBIDO\',\'Pedido recebido\',NOW())');$ev->execute([':empresa_id'=>$empresaId,':pedido'=>$orderId]);
            $pdo->commit();
            Audit::log('delivery.order_created','pedido_delivery',(string)$orderId,[],['total'=>round($subtotal+$fee,2)]);
            return ['id'=>$orderId,'uuid'=>$uuid,'pin'=>$pin,'total'=>round($subtotal+$fee,2),'status'=>'RECEBIDO'];
        } catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
