<?php
declare(strict_types=1);
namespace App\Core;

final class SecurityHeaders
{
    private static ?string $nonce=null;
    public static function nonce(): string { return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(18)),'+/','-_'),'='); }
    public static function validateHost(): void
    {
        if (PHP_SAPI==='cli') return;
        $host=strtolower(preg_replace('/:\d+$/','',trim((string)($_SERVER['HTTP_HOST']??'')))??'');
        if ($host==='') { http_response_code(400); exit('Host inválido.'); }
        $allowed=[];$appHost=strtolower((string)(parse_url((string)Env::get('APP_URL',''),PHP_URL_HOST)?:''));if($appHost!=='')$allowed[]=$appHost;
        foreach(explode(',',(string)Env::get('ALLOWED_HOSTS','')) as $item){$item=strtolower(trim($item));if($item!=='')$allowed[]=$item;}
        $allowed=array_values(array_unique($allowed));
        if ($allowed && !in_array($host,$allowed,true)) { http_response_code(400); exit('Host não permitido.'); }
    }
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS'])!=='off') return true;
        if (Env::bool('TRUST_CLOUDFLARE',false) && strtolower((string)($_SERVER['HTTP_CF_VISITOR']??''))!=='') {
            $v=json_decode((string)$_SERVER['HTTP_CF_VISITOR'],true); if (($v['scheme']??'')==='https') return true;
        }
        return false;
    }
    public static function enforceTransport(): void
    {
        if ((string)Env::get('APP_ENV','production')!=='production' || !Env::bool('FORCE_HTTPS',true) || self::isHttps()) return;
        $url=rtrim((string)Env::get('APP_URL',''),'/');
        if (str_starts_with($url,'https://')) {
            $parts=parse_url($url);$request=(string)($_SERVER['REQUEST_URI']??'/');
            $origin='https://'.(string)($parts['host']??'');
            if (!empty($parts['port'])) $origin.=':'.(int)$parts['port'];
            $base=rtrim((string)($parts['path']??''),'/');
            $target=($base!=='' && ($request===$base || str_starts_with($request,$base.'/')))?$origin.$request:$url.'/'.ltrim($request,'/');
            header('Location: '.$target,true,301); exit;
        }
    }
    public static function apply(): void
    {
        header('X-Request-ID: '.RequestContext::id());
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(self), camera=(self), microphone=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        if (self::isHttps() && Env::bool('HSTS_ENABLED',true)) {
            $age=max(0,(int)Env::get('HSTS_MAX_AGE','31536000'));
            $h='max-age='.$age;
            if (Env::bool('HSTS_INCLUDE_SUBDOMAINS',false)) $h.='; includeSubDomains';
            header('Strict-Transport-Security: '.$h);
        }
        $nonce=self::nonce();
        $base=rtrim((string)(parse_url((string)Env::get('APP_URL',''),PHP_URL_PATH)?:''),'/');$report=($base!==''?$base:'').'/api/csp-report.php';
        $policy="default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; connect-src 'self' http://127.0.0.1:9100 http://localhost:9100; manifest-src 'self'; worker-src 'self' blob:; report-uri {$report}";
        $mode=strtolower((string)Env::get('CSP_MODE','enforce'));
        header(($mode==='report-only'?'Content-Security-Policy-Report-Only':'Content-Security-Policy').': '.$policy);
    }
}
