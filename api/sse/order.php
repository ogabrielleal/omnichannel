<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/bootstrap.php';
use App\Core\Database;use App\Core\RateLimiter;use App\Core\RequestContext;
$uuid=trim((string)($_GET['uuid']??''));$store=trim((string)($_GET['store']??''));
if(!preg_match('/^[a-f0-9-]{36}$/i',$uuid)||$store===''){http_response_code(422);exit;}
if(!RateLimiter::allow('delivery-sse',RequestContext::clientIp(),40,300)){http_response_code(429);exit;}
header('Content-Type: text/event-stream; charset=utf-8');header('Cache-Control: no-cache, no-store');header('X-Accel-Buffering: no');
try{$pdo=Database::connection();$start=time();$last='';while(time()-$start<20){$s=$pdo->prepare('SELECT p.status,p.updated_at FROM pedidos_delivery p JOIN empresas e ON e.id=p.empresa_id WHERE p.uuid=:u AND e.slug=:store AND e.ativo=1 LIMIT 1');$s->execute([':u'=>$uuid,':store'=>$store]);$r=$s->fetch(PDO::FETCH_ASSOC);if(!$r){echo "event: error\ndata: {\"error\":\"nao_encontrado\"}\n\n";break;}$sig=$r['status'].'|'.$r['updated_at'];if($sig!==$last){echo "event: status\ndata: ".json_encode($r,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n\n";$last=$sig;}else echo ": keepalive\n\n";if(function_exists('ob_flush'))@ob_flush();flush();sleep(2);}}catch(Throwable $e){echo "event: error\ndata: {\"error\":\"indisponivel\"}\n\n";}
