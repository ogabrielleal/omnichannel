<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use PDO;
use RuntimeException;

final class InventoryService
{
    public function move(int $empresaId, int $produtoId, string $type, float $quantity, int $userId, ?int $originId = null, ?string $note = null): array
    {
        $allowed = ['ENTRADA_COMPRA','VENDA_PDV','VENDA_DELIVERY','PERDA_AVARIA','PERDA_VENCIMENTO','PERDA_FURTO','CONSUMO_INTERNO','AJUSTE_INVENTARIO'];
        if (!in_array($type, $allowed, true)) {
            throw new RuntimeException('Tipo de movimentação de estoque inválido.');
        }
        if ($quantity == 0.0) {
            throw new RuntimeException('A quantidade da movimentação não pode ser zero.');
        }

        $pdo = Database::connection();
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, estoque_atual FROM produtos WHERE id=:id AND empresa_id=:empresa_id FOR UPDATE');
            $stmt->execute([':id'=>$produtoId, ':empresa_id'=>$empresaId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) throw new RuntimeException('Produto não encontrado.');

            $before = (float)$product['estoque_atual'];
            $after = $before + $quantity;
            if ($after < 0) throw new RuntimeException('Movimentação resultaria em estoque negativo.');
            if ($quantity < 0) {
                $reservedStmt = $pdo->prepare("SELECT id, quantidade FROM estoque_reservas WHERE empresa_id=:empresa_id AND produto_id=:produto_id AND status='ACTIVE' AND (expires_at IS NULL OR expires_at > NOW()) FOR UPDATE");
                $reservedStmt->execute([':empresa_id'=>$empresaId, ':produto_id'=>$produtoId]);
                $reserved = array_sum(array_map(static fn(array $row): float => (float)$row['quantidade'], $reservedStmt->fetchAll(PDO::FETCH_ASSOC)));
                if ($after + 0.0001 < $reserved) throw new RuntimeException('Estoque disponível está reservado para pedidos de delivery.');
            }

            $up = $pdo->prepare('UPDATE produtos SET estoque_atual=:stock, updated_at=NOW() WHERE id=:id AND empresa_id=:empresa_id');
            $up->execute([':stock'=>$after, ':id'=>$produtoId, ':empresa_id'=>$empresaId]);

            $ins = $pdo->prepare('INSERT INTO estoque_movimentacoes (empresa_id,produto_id,tipo,quantidade,quantidade_anterior,quantidade_posterior,origem_id,usuario_id,observacao,created_at) VALUES (:empresa_id,:produto_id,:tipo,:qtd,:antes,:depois,:origem,:usuario,:obs,NOW())');
            $ins->execute([
                ':empresa_id'=>$empresaId, ':produto_id'=>$produtoId, ':tipo'=>$type,
                ':qtd'=>$quantity, ':antes'=>$before, ':depois'=>$after, ':origem'=>$originId,
                ':usuario'=>$userId, ':obs'=>$note,
            ]);
            $movementId = (int)$pdo->lastInsertId();
            if ($ownTx) $pdo->commit();
            Audit::log('inventory.move','produto',(string)$produtoId,['estoque'=>$before],['estoque'=>$after,'tipo'=>$type]);
            return ['id'=>$movementId,'before'=>$before,'after'=>$after];
        } catch (\Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
