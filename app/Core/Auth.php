<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        static $user = null;
        if (!self::check()) {
            return null;
        }
        if ($user !== null) {
            return $user;
        }
        $stmt = Database::connection()->prepare('SELECT id, empresa_id, name, email, active FROM users WHERE id = :id AND empresa_id=:empresa LIMIT 1');
        $stmt->execute([':id' => self::id(), ':empresa'=>TenantContext::requireId()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user = $row ?: null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::connection();
        $ip = RequestContext::clientIp();

        $normalized=mb_strtolower(trim($email));
        $throttle = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND success = 0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
        $throttle->execute([':ip' => $ip]);
        $byEmail=$pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=:email AND success=0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');$byEmail->execute([':email'=>$normalized]);
        if ((int)$throttle->fetchColumn() >= 8 || (int)$byEmail->fetchColumn()>=12) {
            usleep(350000);
            return false;
        }

        $stmt = $pdo->prepare('SELECT id, empresa_id, name, email, password_hash, active FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $normalized]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $ok = $user && (int)$user['active'] === 1 && password_verify($password, (string)$user['password_hash']);

        $log = $pdo->prepare('INSERT INTO login_attempts (email, ip_address, success, attempted_at) VALUES (:email,:ip,:success,NOW())');
        $log->execute([':email' => mb_substr($email,0,190), ':ip' => $ip, ':success' => $ok ? 1 : 0]);

        if (!$ok) {
            usleep(250000);
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['empresa_id'] = (int)$user['empresa_id'];
        $_SESSION['last_activity'] = time();
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        Audit::log('auth.login', 'user', (string)$user['id']);
        return true;
    }

    public static function logout(): void
    {
        if (self::check()) {
            Audit::log('auth.logout', 'user', (string) self::id());
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(bool $checkSubscription = true): void
    {
        if (!self::check()) {
            header('Location: ' . app_url('login.php'));
            exit;
        }
        if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 28800) {
            self::logout();
            header('Location: ' . app_url('login.php?expired=1'));
            exit;
        }
        $user = self::user();
        if (!$user || (int)($user['active'] ?? 0) !== 1) {
            self::logout();
            header('Location: ' . app_url('login.php?disabled=1'));
            exit;
        }
        $_SESSION['last_activity'] = time();
        if ($checkSubscription) {
            \App\Services\SubscriptionService::enforce((int)($_SESSION['empresa_id'] ?? 0));
        }
    }

    public static function permissions(): array
    {
        static $cache = null;
        if ($cache !== null) return $cache;
        if (!self::check()) return [];
        $sql = 'SELECT DISTINCT p.code FROM permissions p JOIN role_permissions rp ON rp.permission_id=p.id JOIN user_roles ur ON ur.role_id=rp.role_id WHERE ur.user_id=:uid AND ur.empresa_id=:empresa AND rp.empresa_id=:empresa2';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([':uid' => self::id(), ':empresa'=>TenantContext::requireId(), ':empresa2'=>TenantContext::requireId()]);
        return $cache = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'code');
    }

    public static function can(string $permission): bool
    {
        return in_array('*', self::permissions(), true) || in_array($permission, self::permissions(), true);
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        if (!self::can($permission)) {
            http_response_code(403);
            exit('Acesso negado para esta operação.');
        }
    }
}
