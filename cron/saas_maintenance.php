<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
require_once dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database;
$pdo=Database::connection();$grace=max(0,(int)saas_setting('grace_days','5'));
$pdo->beginTransaction();
try{
    $pdo->exec("UPDATE saas_invoices SET status='EXPIRED',updated_at=NOW() WHERE status='OPEN' AND due_at<NOW()");
    $pdo->exec("UPDATE saas_subscriptions SET status='PAST_DUE',grace_ends_at=DATE_ADD(trial_ends_at,INTERVAL {$grace} DAY),updated_at=NOW() WHERE status='TRIAL' AND trial_ends_at<NOW()");
    $pdo->exec("UPDATE saas_subscriptions SET status='PAST_DUE',grace_ends_at=DATE_ADD(current_period_end,INTERVAL {$grace} DAY),updated_at=NOW() WHERE status='ACTIVE' AND current_period_end IS NOT NULL AND current_period_end<NOW()");
    $pdo->exec("UPDATE saas_subscriptions SET status='SUSPENDED',blocked_reason='Mensalidade pendente após prazo de tolerância',updated_at=NOW() WHERE status='PAST_DUE' AND grace_ends_at IS NOT NULL AND grace_ends_at<NOW()");
    $pdo->exec("DELETE FROM rate_limits WHERE window_started_at<DATE_SUB(NOW(),INTERVAL 7 DAY)");
    $pdo->exec("DELETE FROM observability_events WHERE status='SENT' AND sent_at<DATE_SUB(NOW(),INTERVAL 30 DAY)");
    $pdo->exec("DELETE FROM login_attempts WHERE attempted_at<DATE_SUB(NOW(),INTERVAL 90 DAY)");
    $pdo->exec("DELETE FROM saas_login_attempts WHERE attempted_at<DATE_SUB(NOW(),INTERVAL 90 DAY)");
    $companies=$pdo->query('SELECT id FROM empresas')->fetchAll(PDO::FETCH_COLUMN);
    $up=$pdo->prepare("INSERT INTO saas_usage_daily (empresa_id,usage_date,users_count,branches_count,products_count,sales_count,delivery_orders_count,storage_bytes) VALUES (:e,CURDATE(),:u,:b,:p,:s,:d,0) ON DUPLICATE KEY UPDATE users_count=VALUES(users_count),branches_count=VALUES(branches_count),products_count=VALUES(products_count),sales_count=VALUES(sales_count),delivery_orders_count=VALUES(delivery_orders_count),updated_at=NOW()");
    foreach($companies as $empresa){$empresa=(int)$empresa;$counts=[];foreach(['u'=>'SELECT COUNT(*) FROM users WHERE empresa_id=:e AND active=1','b'=>'SELECT COUNT(*) FROM filiais WHERE empresa_id=:e AND ativo=1','p'=>'SELECT COUNT(*) FROM produtos WHERE empresa_id=:e AND ativo=1','s'=>'SELECT COUNT(*) FROM vendas WHERE empresa_id=:e AND DATE(created_at)=CURDATE()','d'=>'SELECT COUNT(*) FROM pedidos_delivery WHERE empresa_id=:e AND DATE(created_at)=CURDATE()'] as $k=>$sql){$st=$pdo->prepare($sql);$st->execute([':e'=>$empresa]);$counts[$k]=(int)$st->fetchColumn();}$up->execute([':e'=>$empresa,':u'=>$counts['u'],':b'=>$counts['b'],':p'=>$counts['p'],':s'=>$counts['s'],':d'=>$counts['d']]);}
    $pdo->commit();echo "SaaS maintenance OK\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
