<?php
declare(strict_types=1);
$root=dirname(__DIR__);$fail=[];
function sec(bool $ok,string $msg):void{global $fail;if($ok)echo "[OK] $msg\n";else{$fail[]=$msg;fwrite(STDERR,"[FAIL] $msg\n");}}
$env=(string)file_get_contents($root.'/.env.example');sec(str_contains($env,'APP_DEBUG=false'),'debug desligado no exemplo');sec(str_contains($env,'FORCE_HTTPS=true'),'HTTPS obrigatório no exemplo');sec(str_contains($env,'APP_KEY='),'APP_KEY declarada');sec(str_contains($env,'ERROR_REPORTING='),'observabilidade configurável');
$boot=(string)file_get_contents($root.'/app/bootstrap.php');sec(str_contains($boot,'EnvSchema::validateProduction'),'schema de ambiente no bootstrap');sec(str_contains($boot,'SecurityHeaders::apply'),'headers aplicados no bootstrap');
$headers=(string)file_get_contents($root.'/app/Core/SecurityHeaders.php');foreach(['Content-Security-Policy','Strict-Transport-Security','X-Content-Type-Options','Permissions-Policy','report-uri {$report}'] as $x)sec(str_contains($headers,$x),'header/política '.$x);
$ht=(string)file_get_contents($root.'/.htaccess');foreach(['app|storage|tests|cron|docs|database|deploy|scripts','.env','ServerSignature Off'] as $x)sec(str_contains($ht,$x),'Apache protege '.$x);
$setup=(string)file_get_contents($root.'/setup.php');sec(str_contains($setup,"@chmod(__DIR__.'/.env',0600)"),'setup restringe permissão do .env');sec(str_contains($setup,"==='https'"),'setup exige APP_URL HTTPS');sec(str_contains($setup,'if(!$secure)throw new RuntimeException'),'setup bloqueia POST sem HTTPS');
$admin=(string)file_get_contents($root.'/admin/index.php');sec(str_contains($admin,'$actionFeatures='),'feature flags validadas em ações backend');
$delivery=(string)file_get_contents($root.'/api/delivery/create.php');sec(str_contains($delivery,'Csrf::validate'),'Delivery create valida CSRF');sec(str_contains($delivery,"RateLimiter::allow('delivery-create'"),'Delivery create possui rate limit');
$err=(string)file_get_contents($root.'/app/Core/ErrorReporter.php');sec(str_contains($err,'observability_events'),'ErrorReporter suporta fila estruturada');sec(!str_contains($err,'$_POST'),'ErrorReporter não serializa POST');
if($fail)exit(1);echo "Security static tests passed.\n";
