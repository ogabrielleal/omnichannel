<?php
declare(strict_types=1);
namespace App\Core;

use Throwable;

final class ErrorReporter
{
    public static function register(): void
    {
        set_exception_handler(function(Throwable $e): void {
            self::capture($e,'uncaught');
            if (PHP_SAPI==='cli') { fwrite(STDERR,"Unhandled: {$e->getMessage()}\n"); exit(1); }
            if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=UTF-8'); }
            $id=RequestContext::id();
            echo '<h1>Não foi possível concluir a operação.</h1><p>Referência: '.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'</p>';
        });
        register_shutdown_function(function(): void {
            $e=error_get_last();
            if (!$e || !in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true)) return;
            self::write('fatal',['message'=>$e['message'],'file'=>basename($e['file']),'line'=>$e['line']]);
        });
    }
    public static function capture(Throwable $e,string $type='exception'): void
    {
        self::write($type,[
            'exception'=>get_class($e),'message'=>self::scrub($e->getMessage()),
            'file'=>basename($e->getFile()),'line'=>$e->getLine(),
            'trace'=>array_slice(array_map(static fn($x)=>['file'=>isset($x['file'])?basename((string)$x['file']):null,'line'=>$x['line']??null,'function'=>$x['function']??null],$e->getTrace()),0,20)
        ]);
    }
    public static function client(array $payload): void
    {
        self::write('client_error',[
            'message'=>self::scrub(mb_substr((string)($payload['message']??'Erro de cliente'),0,500)),
            'source'=>mb_substr((string)($payload['source']??''),0,300),
            'line'=>(int)($payload['line']??0),'column'=>(int)($payload['column']??0),
            'kind'=>mb_substr((string)($payload['kind']??'window.error'),0,80),
        ]);
    }
    private static function write(string $type,array $extra): void
    {
        try {
            $dir=dirname(__DIR__,2).'/storage/logs'; if(!is_dir($dir)) @mkdir($dir,0750,true);
            $row=array_merge([
                'ts'=>gmdate('c'),'type'=>$type,'request_id'=>RequestContext::id(),
                'tenant_id'=>TenantContext::id(),'user_id'=>$_SESSION['user_id']??null,
                'route'=>RequestContext::route(),'method'=>$_SERVER['REQUEST_METHOD']??null,
                'ip'=>RequestContext::clientIp(),'user_agent'=>mb_substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,250)
            ],$extra);
            $json=json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            @file_put_contents($dir.'/app-'.gmdate('Y-m-d').'.jsonl',$json."\n",FILE_APPEND|LOCK_EX);
            $mode=strtolower((string)Env::get('ERROR_REPORTING','local'));
            if(in_array($mode,['database','webhook'],true) && is_file(dirname(__DIR__,2).'/storage/installed.lock')){
                try{$status=$mode==='webhook'?'QUEUED':'STORED';$st=Database::connection()->prepare('INSERT INTO observability_events (empresa_id,request_id,event_type,severity,payload_json,status,available_at) VALUES (:e,:r,:t,:s,:p,:st,NOW())');$st->execute([':e'=>TenantContext::id(),':r'=>RequestContext::id(),':t'=>$type,':s'=>'ERROR',':p'=>$json,':st'=>$status]);}catch(Throwable $dbError){error_log('[ObservabilityQueue] '.$dbError->getMessage());}
            }
        } catch (Throwable $ignore) { error_log('[ErrorReporter] '.$ignore->getMessage()); }
    }
    private static function scrub(string $value): string
    {
        $value=preg_replace('/Bearer\s+[A-Za-z0-9._~+\/-]+=*/i','Bearer [REDACTED]',$value)??$value;
        $value=preg_replace('/(["\']?(?:password|passwd|token|secret|api[_-]?key)["\']?\s*[:=]\s*)[^,;\s]+/i','$1[REDACTED]',$value)??$value;
        $value=preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i','[EMAIL]',$value)??$value;
        return mb_substr($value,0,1200);
    }
}
