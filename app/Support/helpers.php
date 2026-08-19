<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\FeatureFlags;
use App\Core\SecurityHeaders;
use App\Core\TenantContext;

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function base_path(string $path = ''): string { return dirname(__DIR__, 2) . ($path !== '' ? '/' . ltrim($path, '/') : ''); }
function app_url(string $path = ''): string
{
    $base = rtrim((string) Env::get('APP_URL', ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $scheme = $https ? 'https' : 'http';
        $host = preg_replace('/[^A-Za-z0-9.:-]/','',(string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
        $root = preg_replace('~/(admin|pdv|delivery|entregador|api)(/.*)?$~', '', dirname($script));
        $root = rtrim((string)$root, '/.');
        $base = $scheme . '://' . $host . ($root !== '' ? '/' . ltrim($root, '/') : '');
    }
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}
function current_empresa_id(): ?int { return TenantContext::id(); }
function csp_nonce(): string { return SecurityHeaders::nonce(); }
function feature_enabled(string $code, ?int $empresaId=null): bool { return FeatureFlags::enabled($code,$empresaId); }
function money(float|int|string|null $value): string { return 'R$ ' . number_format((float)$value, 2, ',', '.'); }
function decimal_input(mixed $value): float {
    $raw = preg_replace('/[^0-9,.-]/', '', trim((string)$value)) ?? '0';
    if (str_contains($raw, ',') && str_contains($raw, '.')) {
        $raw = str_replace('.', '', $raw);
        $raw = str_replace(',', '.', $raw);
    } elseif (str_contains($raw, ',')) {
        $raw = str_replace(',', '.', $raw);
    }
    return (float) $raw;
}
function flash(string $type, string $message): void { $_SESSION['_flash'][] = ['type'=>$type,'message'=>$message]; }
function pull_flashes(): array { $f=$_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return is_array($f)?$f:[]; }
function redirect(string $path): never { header('Location: ' . app_url($path)); exit; }
function uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function saas_setting(string $key, mixed $default = null): mixed
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $rows = \App\Core\Database::connection()->query('SELECT setting_key,setting_value FROM saas_settings')->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $row) $settings[(string)$row['setting_key']] = $row['setting_value'];
        } catch (\Throwable $e) {
            return $default;
        }
    }
    return $settings[$key] ?? $default;
}
