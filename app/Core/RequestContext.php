<?php
declare(strict_types=1);
namespace App\Core;

final class RequestContext
{
    private static ?string $requestId=null;
    public static function id(): string
    {
        if (self::$requestId!==null) return self::$requestId;
        $incoming=(string)($_SERVER['HTTP_X_REQUEST_ID']??'');
        self::$requestId=preg_match('/^[A-Za-z0-9._-]{8,80}$/',$incoming)?$incoming:bin2hex(random_bytes(12));
        return self::$requestId;
    }
    public static function clientIp(): string
    {
        // CF-Connecting-IP só é confiável quando a origem aceita tráfego exclusivamente da Cloudflare.
        if (Env::bool('TRUST_CLOUDFLARE',false)) {
            $cf=trim((string)($_SERVER['HTTP_CF_CONNECTING_IP']??''));
            if ($cf!=='' && filter_var($cf,FILTER_VALIDATE_IP)) return $cf;
        }
        $ip=trim((string)($_SERVER['REMOTE_ADDR']??''));
        return filter_var($ip,FILTER_VALIDATE_IP)?$ip:'';
    }
    public static function route(): string { return mb_substr((string)($_SERVER['REQUEST_URI']??'/'),0,500); }
}
