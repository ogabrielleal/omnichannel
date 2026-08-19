<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/bootstrap.php';
use App\Core\Database;use App\Core\Response;use App\Core\RateLimiter;use App\Core\RequestContext;
try{
    if(!RateLimiter::allow('delivery-status',RequestContext::clientIp(),120,300))Response::json(['ok'=>false,'error'=>'Muitas consultas. Aguarde.'],429);
    $uuid=trim((string)($_GET['uuid']??''));$store=trim((string)($_GET['store']??''));
    if(!preg_match('/^[a-f0-9-]{36}$/i',$uuid)||$store==='')Response::json(['ok'=>false,'error'=>'Pedido inválido'],422);
    $pdo=Database::connection();$s=$pdo->prepare('SELECT p.id,p.uuid,p.status,p.valor_total,p.pin_confirmacao,p.created_at,p.updated_at FROM pedidos_delivery p JOIN empresas e ON e.id=p.empresa_id WHERE p.uuid=:u AND e.slug=:store AND e.ativo=1 LIMIT 1');$s->execute([':u'=>$uuid,':store'=>$store]);$o=$s->fetch(PDO::FETCH_ASSOC);
    if(!$o)Response::json(['ok'=>false,'error'=>'Pedido não encontrado'],404);Response::json(['ok'=>true,'order'=>$o]);
}catch(Throwable $e){Response::json(['ok'=>false,'error'=>'Falha ao consultar pedido'],500);}
