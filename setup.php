<?php
declare(strict_types=1);

require_once __DIR__.'/app/Core/Env.php';
require_once __DIR__.'/app/Support/helpers.php';

header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data:; style-src 'self'");

$secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';
if($secure)header('Strict-Transport-Security: max-age=31536000');
if(session_status()!==PHP_SESSION_ACTIVE){
    session_name('erpomni_setup');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_start();
}
if(empty($_SESSION['_setup_csrf']))$_SESSION['_setup_csrf']=bin2hex(random_bytes(32));
$lock=__DIR__.'/storage/installed.lock';$error='';$success=false;
$requirements=['PHP >= 8.4'=>version_compare(PHP_VERSION,'8.4.0','>='),'PDO'=>extension_loaded('pdo'),'PDO MySQL'=>extension_loaded('pdo_mysql'),'mbstring'=>extension_loaded('mbstring'),'fileinfo'=>extension_loaded('fileinfo'),'storage gravável'=>is_writable(__DIR__.'/storage')];
if(is_file($lock)){http_response_code(403);exit('A plataforma já está instalada. O setup permanece bloqueado por storage/installed.lock.');}
function env_quote(string $v):string{return '"'.str_replace(["\\",'"',"\n","\r"],['\\\\','\\"','\\n',''],$v).'"';}
function money_db(string $v):float{$r=preg_replace('/[^0-9,.-]/','',trim($v))??'0';if(str_contains($r,',')&&str_contains($r,'.')){$r=str_replace('.','',$r);$r=str_replace(',','.',$r);}elseif(str_contains($r,','))$r=str_replace(',','.',$r);return round((float)$r,2);}

if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!$secure)throw new RuntimeException('Por segurança, conclua a instalação somente por HTTPS.');
        $posted=(string)($_POST['_setup_csrf']??'');if($posted===''||!hash_equals((string)$_SESSION['_setup_csrf'],$posted))throw new RuntimeException('Sessão de instalação inválida. Recarregue a página.');
        foreach($requirements as $name=>$ok)if(!$ok)throw new RuntimeException('Requisito não atendido: '.$name);
        $host=trim((string)($_POST['db_host']??''));$port=max(1,(int)($_POST['db_port']??3306));$db=trim((string)($_POST['db_name']??''));$dbUser=trim((string)($_POST['db_user']??''));$dbPass=(string)($_POST['db_pass']??'');
        $url=rtrim(trim((string)($_POST['app_url']??'')),'/');$platform=trim((string)($_POST['platform_name']??'ERP Omnichannel'));
        $admin=trim((string)($_POST['admin_name']??''));$email=mb_strtolower(trim((string)($_POST['admin_email']??'')));$password=(string)($_POST['admin_password']??'');
        $pixKey=trim((string)($_POST['pix_key']??'75982097699'));$pixType=strtoupper((string)($_POST['pix_type']??'PHONE'));$pixName=trim((string)($_POST['pix_name']??''));$pixCity=trim((string)($_POST['pix_city']??'FEIRA DE SANTANA'));
        $p1=money_db((string)($_POST['price_essential']??'59,90'));$p2=money_db((string)($_POST['price_management']??'99,90'));$p3=money_db((string)($_POST['price_pro']??'169,90'));
        $parts=parse_url($url);$validUrl=is_array($parts)&&strtolower((string)($parts['scheme']??''))==='https'&&!empty($parts['host']);
        if($host===''||$db===''||$dbUser===''||!$validUrl||mb_strlen($platform)<2||mb_strlen($admin)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10||$pixKey===''||!in_array($pixType,['PHONE','CPF','CNPJ','EMAIL','RANDOM'],true)||mb_strlen($pixName)<2||mb_strlen($pixCity)<2||min($p1,$p2,$p3)<=0)throw new RuntimeException('Revise os campos obrigatórios. A senha deve ter ao menos 10 caracteres.');
        $dsn="mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";$pdo=new PDO($dsn,$dbUser,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        $schema=(string)file_get_contents(__DIR__.'/app/Installer/schema.sql');$statements=array_filter(array_map('trim',preg_split('/;\s*(?:\r?\n|$)/',$schema)?:[]));foreach($statements as $statement)$pdo->exec($statement);
        $pdo->beginTransaction();
        try{
            $permissions=[['*','Acesso Master','system'],['dashboard.view','Visualizar dashboard','dashboard'],['products.view','Visualizar produtos','stock'],['products.manage','Gerenciar produtos','stock'],['inventory.manage','Gerenciar estoque','stock'],['finance.view','Visualizar financeiro','finance'],['finance.manage','Gerenciar financeiro','finance'],['cash.view','Visualizar caixas','cash'],['cash.operate','Operar PDV','cash'],['cash.audit','Auditar caixas','cash'],['users.manage','Gerenciar usuários','people'],['audit.view','Visualizar auditoria','people'],['fiscal.view','Visualizar fiscal','fiscal'],['fiscal.manage','Gerenciar fiscal','fiscal'],['delivery.manage','Gerenciar delivery','delivery'],['delivery.rider','Operar entregas','delivery'],['crm.manage','Gerenciar clientes','crm'],['settings.manage','Gerenciar configurações','settings']];
            $ps=$pdo->prepare('INSERT IGNORE INTO permissions (code,name,module) VALUES (:c,:n,:m)');foreach($permissions as $x)$ps->execute([':c'=>$x[0],':n'=>$x[1],':m'=>$x[2]]);
            $features=[['pdv','PDV'],['inventory','Estoque e suprimentos'],['finance','Financeiro e controladoria'],['delivery','Delivery e logística'],['fiscal','Fiscal e contabilidade'],['crm','CRM e fidelidade'],['integrations','Integrações']];
        $fs=$pdo->prepare('INSERT INTO saas_features (code,name,default_enabled,active) VALUES (:c,:n,1,1) ON DUPLICATE KEY UPDATE name=VALUES(name),active=1');foreach($features as $f)$fs->execute([':c'=>$f[0],':n'=>$f[1]]);
        $plans=[
              ['ESSENTIAL','Essencial','Para pequenos comércios que querem organizar estoque, vendas e financeiro.',$p1,3,1,3000,4000,['Estoque e produtos','PDV e caixas','Financeiro','Delivery básico']],
              ['MANAGEMENT','Gestão','Operação completa com mais usuários, delivery e controles gerenciais.',$p2,8,2,12000,12000,['Tudo do Essencial','DRE e controladoria','CRM e fidelidade','Mais usuários e filiais']],
              ['PRO','Pro','Para operações em expansão que precisam de maior capacidade e governança.',$p3,20,5,50000,50000,['Tudo do Gestão','Maior capacidade','Auditoria avançada','Prioridade para integrações']]
            ];
            $pl=$pdo->prepare('INSERT INTO saas_plans (code,name,description,monthly_price,max_users,max_branches,max_products,max_orders_month,features_json,active,sort_order) VALUES (:c,:n,:d,:p,:u,:b,:pr,:o,:f,1,:s) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),monthly_price=VALUES(monthly_price),max_users=VALUES(max_users),max_branches=VALUES(max_branches),max_products=VALUES(max_products),max_orders_month=VALUES(max_orders_month),features_json=VALUES(features_json),active=1');
            foreach($plans as $i=>$x)$pl->execute([':c'=>$x[0],':n'=>$x[1],':d'=>$x[2],':p'=>$x[3],':u'=>$x[4],':b'=>$x[5],':pr'=>$x[6],':o'=>$x[7],':f'=>json_encode($x[8],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),':s'=>$i+1]);
            $featureMatrix=['ESSENTIAL'=>['pdv','inventory','finance','delivery'],'MANAGEMENT'=>['pdv','inventory','finance','delivery','fiscal','crm'],'PRO'=>['pdv','inventory','finance','delivery','fiscal','crm','integrations']];
            $planRows=$pdo->query('SELECT code,id FROM saas_plans')->fetchAll(PDO::FETCH_KEY_PAIR);$featureRows=$pdo->query('SELECT code,id FROM saas_features')->fetchAll(PDO::FETCH_KEY_PAIR);
            $pf=$pdo->prepare('INSERT INTO saas_plan_features (plan_id,feature_id,enabled) VALUES (:p,:f,1) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)');
            foreach($featureMatrix as $planCode=>$codes){$planId=(int)($planRows[$planCode]??0);foreach($codes as $featureCode){$featureId=(int)($featureRows[$featureCode]??0);if($planId>0&&$featureId>0)$pf->execute([':p'=>$planId,':f'=>$featureId]);}}
            $a=$pdo->prepare('SELECT id FROM saas_admins WHERE email=:e LIMIT 1');$a->execute([':e'=>$email]);$aid=(int)($a->fetchColumn()?:0);if(!$aid){$a=$pdo->prepare('INSERT INTO saas_admins (name,email,password_hash,active) VALUES (:n,:e,:h,1)');$a->execute([':n'=>$admin,':e'=>$email,':h'=>password_hash($password,PASSWORD_DEFAULT)]);}
            $settings=['platform_name'=>$platform,'pix_key'=>$pixKey,'pix_key_type'=>$pixType,'pix_merchant_name'=>$pixName,'pix_merchant_city'=>$pixCity,'trial_months'=>'2','grace_days'=>'5','support_email'=>$email];
            $ss=$pdo->prepare('INSERT INTO saas_settings (setting_key,setting_value,is_secret) VALUES (:k,:v,0) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()');foreach($settings as $k=>$v)$ss->execute([':k'=>$k,':v'=>$v]);
            $pdo->prepare("INSERT IGNORE INTO migrations (version) VALUES ('0.2.0-saas')")->execute();$pdo->prepare("INSERT IGNORE INTO migrations (version) VALUES ('0.3.0-devsecops')")->execute();$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        $appKey=bin2hex(random_bytes(32));
        $env="APP_NAME=".env_quote($platform)."\nAPP_URL=".env_quote($url)."\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_KEY=".env_quote($appKey)."\nDB_HOST=".env_quote($host)."\nDB_PORT={$port}\nDB_DATABASE=".env_quote($db)."\nDB_USERNAME=".env_quote($dbUser)."\nDB_PASSWORD=".env_quote($dbPass)."\nSAAS_ENABLED=true\nCACHE_DRIVER=file\nREDIS_ENABLED=false\nFORCE_HTTPS=true\nHSTS_ENABLED=true\nHSTS_MAX_AGE=31536000\nHSTS_INCLUDE_SUBDOMAINS=false\nCSP_MODE=enforce\nSESSION_SAMESITE=Lax\nSAAS_SESSION_SAMESITE=Strict\nTRUST_CLOUDFLARE=false\nALLOWED_HOSTS=\"\"\nERROR_REPORTING=local\nERROR_WEBHOOK_URL=\"\"\nERROR_WEBHOOK_TOKEN=\"\"\nLOG_LEVEL=warning\n";
        if(file_put_contents(__DIR__.'/.env',$env,LOCK_EX)===false)throw new RuntimeException('Falha ao gravar .env.');@chmod(__DIR__.'/.env',0600);
        file_put_contents($lock,"installed_at=".date(DATE_ATOM)."\nversion=0.3.0\n",LOCK_EX);@chmod($lock,0640);$success=true;
    }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup — ERP Omnichannel SaaS</title><link rel="stylesheet" href="assets/css/saas.css"></head><body class="setup-saas"><main class="setup-wrap"><section class="setup-panel"><div class="brand-pill">ERP OMNICHANNEL · SaaS 0.3.0</div><h1>Instalação da plataforma</h1><p class="lead">Conecte o MySQL, defina o administrador geral, configure o PIX e os preços iniciais. A URL da aplicação deve usar HTTPS. As empresas clientes serão criadas depois pela página comercial.</p>
<?php if($success):?><div class="notice success"><strong>Instalação concluída.</strong> Banco, planos, PIX e administrador SaaS foram configurados.</div><div class="setup-actions"><a class="btn primary" href="saas/login.php">Administrar plataforma</a><a class="btn ghost" href="index.php">Ver página comercial</a></div><?php else:?>
<?php if($error):?><div class="notice error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif;?>
<div class="requirements"><?php foreach($requirements as $name=>$ok):?><span class="req <?=$ok?'ok':'bad'?>"><?=$ok?'✓':'!'?> <?=htmlspecialchars($name)?></span><?php endforeach;?></div>
<form method="post" autocomplete="off"><input type="hidden" name="_setup_csrf" value="<?=htmlspecialchars((string)$_SESSION['_setup_csrf'],ENT_QUOTES,'UTF-8')?>">
<fieldset><legend>Aplicação</legend><label>Nome da plataforma<input name="platform_name" required value="<?=htmlspecialchars((string)($_POST['platform_name']??'ERP Omnichannel'))?>"></label><label>URL base<input name="app_url" required placeholder="https://erp.seudominio.com.br" value="<?=htmlspecialchars((string)($_POST['app_url']??''))?>"></label></fieldset>
<fieldset><legend>Banco MySQL</legend><div class="form-grid"><label>Host<input name="db_host" required value="<?=htmlspecialchars((string)($_POST['db_host']??''))?>"></label><label>Porta<input type="number" name="db_port" value="<?=htmlspecialchars((string)($_POST['db_port']??'3306'))?>"></label><label>Banco<input name="db_name" required value="<?=htmlspecialchars((string)($_POST['db_name']??''))?>"></label><label>Usuário<input name="db_user" required value="<?=htmlspecialchars((string)($_POST['db_user']??''))?>"></label></div><label>Senha do banco<input type="password" name="db_pass"></label></fieldset>
<fieldset><legend>Administrador SaaS</legend><div class="form-grid"><label>Nome<input name="admin_name" required value="<?=htmlspecialchars((string)($_POST['admin_name']??''))?>"></label><label>E-mail<input type="email" name="admin_email" required value="<?=htmlspecialchars((string)($_POST['admin_email']??''))?>"></label></div><label>Senha (mínimo 10 caracteres)<input type="password" minlength="10" name="admin_password" required></label></fieldset>
<fieldset><legend>Recebimento via PIX</legend><div class="form-grid"><label>Chave PIX<input name="pix_key" required value="<?=htmlspecialchars((string)($_POST['pix_key']??'75982097699'))?>"></label><label>Tipo<select name="pix_type"><?php $selectedPixType=strtoupper((string)($_POST['pix_type']??'PHONE'));?><option value="PHONE" <?=$selectedPixType==='PHONE'?'selected':''?>>Telefone</option><option value="CPF" <?=$selectedPixType==='CPF'?'selected':''?>>CPF</option><option value="CNPJ" <?=$selectedPixType==='CNPJ'?'selected':''?>>CNPJ</option><option value="EMAIL" <?=$selectedPixType==='EMAIL'?'selected':''?>>E-mail</option><option value="RANDOM" <?=$selectedPixType==='RANDOM'?'selected':''?>>Aleatória</option></select></label><label>Nome do recebedor<input name="pix_name" required maxlength="25" placeholder="Nome exibido no PIX" value="<?=htmlspecialchars((string)($_POST['pix_name']??''))?>"></label><label>Cidade<input name="pix_city" required maxlength="15" value="<?=htmlspecialchars((string)($_POST['pix_city']??'FEIRA DE SANTANA'))?>"></label></div><p class="hint">A chave informada já vem preenchida como 75982097699. Para telefone, o gerador normaliza o formato no momento da cobrança.</p></fieldset>
<fieldset><legend>Mensalidades iniciais</legend><div class="form-grid three"><label>Essencial<input name="price_essential" value="<?=htmlspecialchars((string)($_POST['price_essential']??'59,90'))?>"></label><label>Gestão<input name="price_management" value="<?=htmlspecialchars((string)($_POST['price_management']??'99,90'))?>"></label><label>Pro<input name="price_pro" value="<?=htmlspecialchars((string)($_POST['price_pro']??'169,90'))?>"></label></div><p class="hint">Todos os planos começam com 2 meses grátis e podem ser alterados depois no painel SaaS.</p></fieldset>
<button class="btn primary full" type="submit">Instalar plataforma SaaS</button></form><?php endif;?></section></main></body></html>
