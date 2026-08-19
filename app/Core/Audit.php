<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, string $entityType = '', ?string $entityId = null, array $before = [], array $after = []): void
    {
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare('INSERT INTO audit_logs (empresa_id, user_id, action, entity_type, entity_id, ip_address, user_agent, before_json, after_json, created_at) VALUES (:empresa_id,:user_id,:action,:entity_type,:entity_id,:ip,:ua,:before_json,:after_json,NOW())');
            $stmt->execute([
                ':empresa_id' => current_empresa_id(),
                ':user_id' => $_SESSION['user_id'] ?? null,
                ':action' => mb_substr($action, 0, 120),
                ':entity_type' => mb_substr($entityType, 0, 80),
                ':entity_id' => $entityId,
                ':ip' => mb_substr(RequestContext::clientIp(), 0, 45),
                ':ua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                ':before_json' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                ':after_json' => $after ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('[AUDIT] ' . $e->getMessage());
        }
    }
}
