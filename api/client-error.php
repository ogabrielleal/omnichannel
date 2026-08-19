<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
use App\Core\ErrorReporter;use App\Core\RateLimiter;use App\Core\RequestContext;use App\Core\Response;
if ($_SERVER['REQUEST_METHOD']!=='POST') Response::json(['ok'=>false],405);
try {
    if (!RateLimiter::allow('client-error',RequestContext::clientIp(),30,300)) Response::json(['ok'=>false],429);
    $data=json_decode((string)file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
    ErrorReporter::client(is_array($data)?$data:[]); Response::json(['ok'=>true],202);
} catch(Throwable $e) { Response::json(['ok'=>false],202); }
