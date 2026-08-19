<?php
declare(strict_types=1);
namespace App\Core;

use RuntimeException;

final class TenantContext
{
    public static function id(bool $required=false): ?int
    {
        $id=isset($_SESSION['empresa_id'])?(int)$_SESSION['empresa_id']:null;
        if ($required && (!$id || $id<1)) throw new RuntimeException('Tenant não resolvido para esta operação.');
        return $id && $id>0?$id:null;
    }
    public static function requireId(): int { return (int)self::id(true); }
    public static function assert(int $empresaId): void
    {
        if ($empresaId<1 || $empresaId!==self::requireId()) throw new RuntimeException('Violação de isolamento de tenant.');
    }
}
