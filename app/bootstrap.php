<?php
declare(strict_types=1);

require_once __DIR__ . '/Core/Env.php';
require_once __DIR__ . '/Core/EnvSchema.php';
require_once __DIR__ . '/Core/RequestContext.php';
require_once __DIR__ . '/Core/SecurityHeaders.php';
require_once __DIR__ . '/Core/TenantContext.php';
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Csrf.php';
require_once __DIR__ . '/Core/Response.php';
require_once __DIR__ . '/Core/RateLimiter.php';
require_once __DIR__ . '/Core/ErrorReporter.php';
require_once __DIR__ . '/Support/helpers.php';
require_once __DIR__ . '/Core/Audit.php';
require_once __DIR__ . '/Services/SubscriptionService.php';
require_once __DIR__ . '/Core/FeatureFlags.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/SaasAuth.php';

use App\Core\Env;
use App\Core\EnvSchema;
use App\Core\ErrorReporter;
use App\Core\SecurityHeaders;

Env::load(dirname(__DIR__) . '/.env');
SecurityHeaders::validateHost();
SecurityHeaders::enforceTransport();
ErrorReporter::register();
if (is_file(dirname(__DIR__) . '/storage/installed.lock')) EnvSchema::validateProduction();

$secure = SecurityHeaders::isHttps();
$isSaasRequest=(bool)preg_match('~/(?:saas)(?:/|$)~',(string)($_SERVER['SCRIPT_NAME']??''));
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($isSaasRequest?'erpomni_saas_session':'erpomni_session');
    session_set_cookie_params([
        'lifetime' => 0,'path' => '/','domain' => '',
        'secure' => $secure,'httponly' => true,
        'samesite' => (string)Env::get($isSaasRequest?'SAAS_SESSION_SAMESITE':'SESSION_SAMESITE',$isSaasRequest?'Strict':'Lax'),
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly','1');
    if ($secure) ini_set('session.cookie_secure','1');
    session_start();
}
SecurityHeaders::apply();

if (!is_file(dirname(__DIR__) . '/storage/installed.lock') && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'setup.php') {
    header('Location: ' . app_url('setup.php'));
    exit;
}
