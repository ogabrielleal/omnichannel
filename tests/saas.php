<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/Services/PixService.php';
require_once dirname(__DIR__).'/app/Services/SaasProvisioningService.php';
use App\Services\PixService;
use App\Services\SaasProvisioningService;
function ok(bool $cond,string $label):void{if(!$cond){fwrite(STDERR,"[FAIL] {$label}\n");exit(1);}echo "[OK] {$label}\n";}
$key=PixService::normalizeKey('75982097699','PHONE');ok($key==='+5575982097699','PIX telefone normalizado para +55');
ok(PixService::normalizeKey('12.ABC.345/DE67-89','CNPJ')==='12ABC345DE6789','Chave PIX CNPJ preserva formato alfanumérico normalizado');
ok(SaasProvisioningService::normalizeCnpj('12.ABC.345/DE67-89')==='12ABC345DE6789','Cadastro SaaS normaliza CNPJ alfanumérico');
ok(SaasProvisioningService::isSupportedCnpj('12ABC345DE6789'),'Cadastro SaaS aceita 12 posições alfanuméricas + 2 dígitos finais');
ok(SaasProvisioningService::isSupportedCnpj('12345678000195'),'Cadastro SaaS mantém compatibilidade com CNPJ numérico');
$payload=PixService::payload($key,'ERP OMNICHANNEL','FEIRA SANTANA',59.90,'ERP123','Mensalidade');ok(str_starts_with($payload,'000201'),'Payload PIX inicia com formato EMV');ok(str_contains($payload,'BR.GOV.BCB.PIX'),'Payload PIX contém GUI oficial');ok(str_contains($payload,'5303986'),'Payload PIX usa moeda BRL 986');
$body=substr($payload,0,-4);$crc=substr($payload,-4);ok(PixService::crc16($body)===$crc,'CRC16 do payload PIX confere');
$schema=(string)file_get_contents(dirname(__DIR__).'/app/Installer/schema.sql');foreach(['saas_admins','saas_plans','saas_subscriptions','saas_invoices','saas_usage_daily','saas_settings','saas_audit_logs','saas_login_attempts','saas_features','saas_plan_features','saas_company_features'] as $t)ok(str_contains($schema,'CREATE TABLE IF NOT EXISTS '.$t),'Tabela '.$t.' declarada');
$delivery=(string)file_get_contents(dirname(__DIR__).'/api/delivery/create.php');ok(str_contains($delivery,"slug=:s"),'Delivery resolve tenant por slug');ok(!str_contains($delivery,'ORDER BY id LIMIT 1'),'Delivery não usa primeira empresa como fallback');
$products=(string)file_get_contents(dirname(__DIR__).'/api/products.php');ok(str_contains($products,'Empresa não identificada'),'Catálogo público exige tenant explícito');
$auth=(string)file_get_contents(dirname(__DIR__).'/app/Core/Auth.php');ok(str_contains($auth,'SubscriptionService::enforce'),'Login operacional aplica gate de assinatura');
$admin=(string)file_get_contents(dirname(__DIR__).'/admin/index.php');ok(str_contains($admin,"assertLimit(\$empresaId,'users')"),'Limite de usuários aplicado');ok(str_contains($admin,"assertLimit(\$empresaId,'products')"),'Limite de produtos aplicado');
echo "SaaS tests passed.\n";
