<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
use App\Core\RateLimiter;use App\Core\RequestContext;use App\Core\Response;
if ($_SERVER['REQUEST_METHOD']!=='POST') Response::json(['ok'=>false],405);
try {
 if(!RateLimiter::allow('csp-report',RequestContext::clientIp(),60,300)) Response::json(['ok'=>false],429);
 $raw=mb_substr((string)file_get_contents('php://input'),0,20000);
 $dir=dirname(__DIR__).'/storage/logs';if(!is_dir($dir))@mkdir($dir,0750,true);
 @file_put_contents($dir.'/csp-'.gmdate('Y-m-d').'.jsonl',json_encode(['ts'=>gmdate('c'),'request_id'=>RequestContext::id(),'report'=>json_decode($raw,true)],JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
 Response::json(['ok'=>true],202);
} catch(Throwable $e){Response::json(['ok'=>false],202);}
