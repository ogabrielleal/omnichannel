<?php
declare(strict_types=1);
$root=dirname(__DIR__);$schema=(string)file_get_contents($root.'/app/Installer/schema.sql');$fail=[];
function ten(bool $ok,string $msg):void{global $fail;if($ok)echo "[OK] $msg\n";else{$fail[]=$msg;fwrite(STDERR,"[FAIL] $msg\n");}}
$children=['user_roles','role_permissions','produto_codigos','produto_embalagens','inventario_itens','caixa_movimentacoes','venda_itens','venda_pagamentos','pedido_itens','delivery_events'];
foreach($children as $table){if(!preg_match('/CREATE TABLE IF NOT EXISTS\\s+'.preg_quote($table,'/').'\\s*\\((.*?)\\) ENGINE=/is',$schema,$m)){ten(false,"tabela $table localizada");continue;}ten(str_contains($m[1],'empresa_id BIGINT UNSIGNED NOT NULL'),"$table possui empresa_id obrigatório");}
foreach(['fk_ur_user_tenant','fk_prod_codigo_prod_tenant','fk_invi_inv_tenant','fk_cm_caixa_tenant','fk_vi_venda_tenant','fk_vp_venda_tenant','fk_pi_pedido_tenant','fk_de_pedido_tenant'] as $fk)ten(str_contains($schema,$fk),"FK tenant-aware $fk");
$auth=(string)file_get_contents($root.'/app/Core/Auth.php');ten(str_contains($auth,'ur.empresa_id=:empresa'),'RBAC filtra user_roles por tenant');ten(str_contains($auth,'rp.empresa_id=:empresa2'),'RBAC filtra role_permissions por tenant');
$provision=(string)file_get_contents($root.'/app/Services/SaasProvisioningService.php');ten(str_contains($provision,'INSERT INTO user_roles (empresa_id'),'provisionamento grava tenant em user_roles');ten(str_contains($provision,'INSERT INTO role_permissions (empresa_id'),'provisionamento grava tenant em role_permissions');
$pdv=(string)file_get_contents($root.'/app/Services/PdvSyncService.php');ten(str_contains($pdv,'INSERT INTO venda_itens (empresa_id'),'PDV grava tenant em itens');ten(str_contains($pdv,'INSERT INTO venda_pagamentos (empresa_id'),'PDV grava tenant em pagamentos');
$del=(string)file_get_contents($root.'/app/Services/DeliveryService.php');ten(str_contains($del,'INSERT INTO pedido_itens (empresa_id'),'Delivery grava tenant em itens');ten(str_contains($del,'INSERT INTO delivery_events (empresa_id'),'Delivery grava tenant em eventos');
$status=(string)file_get_contents($root.'/api/delivery/status.php');ten(str_contains($status,'e.slug=:store'),'Status público vincula pedido ao slug do tenant');
if($fail)exit(1);echo "Tenant static tests passed.\n";
