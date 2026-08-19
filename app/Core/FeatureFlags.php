<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

final class FeatureFlags
{
    private static array $cache=[];
    public static function enabled(string $code, ?int $empresaId=null): bool
    {
        $empresaId=$empresaId??TenantContext::id();
        if (!$empresaId) return false;
        $key=$empresaId.':'.$code;
        if (array_key_exists($key,self::$cache)) return self::$cache[$key];
        $sql="SELECT COALESCE(cf.enabled,pf.enabled,f.default_enabled) enabled
              FROM saas_features f
              JOIN saas_subscriptions s ON s.empresa_id=:empresa
              LEFT JOIN saas_plan_features pf ON pf.feature_id=f.id AND pf.plan_id=s.plan_id
              LEFT JOIN saas_company_features cf ON cf.feature_id=f.id AND cf.empresa_id=s.empresa_id
              WHERE f.code=:code AND f.active=1 LIMIT 1";
        $st=Database::connection()->prepare($sql);$st->execute([':empresa'=>$empresaId,':code'=>$code]);
        $value=$st->fetchColumn();
        return self::$cache[$key]=$value!==false && (int)$value===1;
    }
    public static function require(string $code, ?int $empresaId=null): void
    {
        if (!self::enabled($code,$empresaId)) { http_response_code(403); exit('Recurso não habilitado para este cliente/plano.'); }
    }
}
