<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}
$pdo=Database::connection();
$pdo->beginTransaction();
try{
    $expired=$pdo->query("SELECT DISTINCT pedido_delivery_id FROM estoque_reservas WHERE status='ACTIVE' AND expires_at IS NOT NULL AND expires_at<=NOW() AND pedido_delivery_id IS NOT NULL FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    $pdo->exec("UPDATE estoque_reservas SET status='RELEASED',updated_at=NOW() WHERE status='ACTIVE' AND expires_at IS NOT NULL AND expires_at<=NOW()");
    if($expired){$marks=implode(',',array_fill(0,count($expired),'?'));$s=$pdo->prepare("UPDATE pedidos_delivery SET status='CANCELADO',updated_at=NOW() WHERE id IN ($marks) AND status='RECEBIDO'");$s->execute(array_map('intval',$expired));}
    $pdo->exec("DELETE FROM rate_limits WHERE updated_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
    $pdo->commit();
    echo 'Reservas expiradas processadas: '.count($expired).PHP_EOL;
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
