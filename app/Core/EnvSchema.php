<?php
declare(strict_types=1);
namespace App\Core;

use RuntimeException;

final class EnvSchema
{
    /** @var array<string,string> */
    private const REQUIRED = [
        'APP_NAME'=>'string','APP_URL'=>'url','APP_ENV'=>'env','APP_KEY'=>'secret',
        'DB_HOST'=>'string','DB_PORT'=>'port','DB_DATABASE'=>'string','DB_USERNAME'=>'string','DB_PASSWORD'=>'present'
    ];

    public static function validateProduction(): void
    {
        if (!is_file(dirname(__DIR__,2).'/storage/installed.lock')) return;
        $errors=[];
        foreach (self::REQUIRED as $key=>$type) {
            $value=(string)Env::get($key,'');
            if ($value==='') { $errors[]="$key ausente"; continue; }
            if ($type==='url' && (!filter_var($value,FILTER_VALIDATE_URL) || !str_starts_with(strtolower($value),'https://'))) $errors[]="$key deve ser URL HTTPS";
            if ($type==='port' && ((int)$value<1 || (int)$value>65535)) $errors[]="$key inválida";
            if ($type==='env' && !in_array($value,['production','staging','development','test'],true)) $errors[]="$key inválido";
            if ($type==='secret' && strlen($value)<32) $errors[]="$key deve ter pelo menos 32 caracteres";
        }
        if (Env::get('APP_ENV','production')==='production' && Env::bool('APP_DEBUG',false)) $errors[]='APP_DEBUG deve ser false em produção';
        $sameSite=(string)Env::get('SESSION_SAMESITE','Lax');if(!in_array($sameSite,['Lax','Strict','None'],true))$errors[]='SESSION_SAMESITE inválido';
        $saasSameSite=(string)Env::get('SAAS_SESSION_SAMESITE','Strict');if(!in_array($saasSameSite,['Lax','Strict'],true))$errors[]='SAAS_SESSION_SAMESITE inválido';
        if($sameSite==='None'&&!Env::bool('FORCE_HTTPS',true))$errors[]='SESSION_SAMESITE=None exige HTTPS';
        $csp=strtolower((string)Env::get('CSP_MODE','enforce'));if(!in_array($csp,['enforce','report-only'],true))$errors[]='CSP_MODE inválido';
        $reporting=strtolower((string)Env::get('ERROR_REPORTING','local'));if(!in_array($reporting,['local','database','webhook'],true))$errors[]='ERROR_REPORTING inválido';
        if($reporting==='webhook'){$hook=(string)Env::get('ERROR_WEBHOOK_URL','');if(!filter_var($hook,FILTER_VALIDATE_URL)||!str_starts_with(strtolower($hook),'https://'))$errors[]='ERROR_WEBHOOK_URL deve ser HTTPS quando ERROR_REPORTING=webhook';}
        if ($errors) throw new RuntimeException('Configuração de ambiente insegura: '.implode('; ',$errors));
    }
}
