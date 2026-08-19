<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class SaasProvisioningService
{
    public static function normalizeCnpj(string $value): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i','',trim($value)) ?? '');
    }

    public static function isSupportedCnpj(string $value): bool
    {
        $cnpj=self::normalizeCnpj($value);
        return (bool)preg_match('/^[A-Z0-9]{12}[0-9]{2}$/',$cnpj);
    }

    public function createTenant(array $data,string $planCode): array
    {
        $pdo=Database::connection();
        $company=trim((string)($data['company']??''));$legal=trim((string)($data['legal_name']??$company));
        $cnpj=self::normalizeCnpj((string)($data['cnpj']??''));$name=trim((string)($data['name']??''));
        $email=mb_strtolower(trim((string)($data['email']??'')));$password=(string)($data['password']??'');
        if(mb_strlen($company)<2||mb_strlen($legal)<2||!self::isSupportedCnpj($cnpj)||mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10)throw new \RuntimeException('Revise empresa, CNPJ, responsável, e-mail e senha. O CNPJ deve ter 14 posições e os 2 dígitos verificadores finais numéricos.');
        $plan=$pdo->prepare('SELECT * FROM saas_plans WHERE code=:c AND active=1 LIMIT 1');$plan->execute([':c'=>$planCode]);$plan=$plan->fetch(PDO::FETCH_ASSOC);if(!$plan)throw new \RuntimeException('Plano indisponível.');
        $pdo->beginTransaction();
        try{
            $exists=$pdo->prepare('SELECT id FROM empresas WHERE cnpj=:c LIMIT 1');$exists->execute([':c'=>$cnpj]);if($exists->fetchColumn())throw new \RuntimeException('Já existe uma empresa cadastrada com este CNPJ.');
            $exists=$pdo->prepare('SELECT id FROM users WHERE email=:e LIMIT 1');$exists->execute([':e'=>$email]);if($exists->fetchColumn())throw new \RuntimeException('Este e-mail já está vinculado a uma conta.');
            $st=$pdo->prepare("INSERT INTO empresas (razao_social,nome_fantasia,cnpj,regime_tributario,ativo) VALUES (:r,:n,:c,'SIMPLES_NACIONAL',1)");$st->execute([':r'=>$legal,':n'=>$company,':c'=>$cnpj]);$empresaId=(int)$pdo->lastInsertId();
            $baseSlug=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$company)?:$company;$baseSlug=strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-',$baseSlug)??'loja','-'))?:'loja';$slug=$baseSlug.'-'.$empresaId;$pdo->prepare('UPDATE empresas SET slug=:s WHERE id=:id')->execute([':s'=>$slug,':id'=>$empresaId]);
            $pdo->prepare("INSERT INTO filiais (empresa_id,nome,codigo,ativo) VALUES (:e,'Matriz','MATRIZ',1)")->execute([':e'=>$empresaId]);$filialId=(int)$pdo->lastInsertId();
            $roles=[['MASTER','Administrador Master'],['GERENTE','Gerente'],['OPERADOR_CAIXA','Operador de Caixa'],['FISCAL_LOJA','Fiscal de Loja'],['ESTOQUISTA','Estoquista'],['ENTREGADOR','Entregador'],['CONTADOR','Contador']];
            $r=$pdo->prepare('INSERT INTO roles (empresa_id,name,code,is_system) VALUES (:e,:n,:c,1)');foreach($roles as $x)$r->execute([':e'=>$empresaId,':n'=>$x[1],':c'=>$x[0]]);
            $roleIds=[];$rl=$pdo->prepare('SELECT id,code FROM roles WHERE empresa_id=:e');$rl->execute([':e'=>$empresaId]);foreach($rl->fetchAll(PDO::FETCH_ASSOC) as $row)$roleIds[$row['code']]=(int)$row['id'];
            $permRows=$pdo->query('SELECT id,code FROM permissions')->fetchAll(PDO::FETCH_ASSOC);$perms=[];foreach($permRows as $p)$perms[$p['code']]=(int)$p['id'];
            $map=['MASTER'=>['*'],'GERENTE'=>['dashboard.view','products.view','products.manage','inventory.manage','finance.view','finance.manage','cash.view','cash.audit','audit.view','fiscal.view','delivery.manage','crm.manage'],'OPERADOR_CAIXA'=>['dashboard.view','products.view','cash.operate'],'FISCAL_LOJA'=>['dashboard.view','products.view','cash.view','cash.audit','delivery.manage'],'ESTOQUISTA'=>['dashboard.view','products.view','products.manage','inventory.manage'],'ENTREGADOR'=>['delivery.rider'],'CONTADOR'=>['dashboard.view','finance.view','finance.manage','audit.view','fiscal.view','fiscal.manage']];
            $g=$pdo->prepare('INSERT INTO role_permissions (empresa_id,role_id,permission_id) VALUES (:e,:r,:p)');foreach($map as $rc=>$codes)foreach($codes as $pc)if(isset($roleIds[$rc],$perms[$pc]))$g->execute([':e'=>$empresaId,':r'=>$roleIds[$rc],':p'=>$perms[$pc]]);
            $u=$pdo->prepare("INSERT INTO users (empresa_id,filial_id,name,email,password_hash,cargo,active) VALUES (:e,:f,:n,:m,:h,'Administrador Master',1)");$u->execute([':e'=>$empresaId,':f'=>$filialId,':n'=>$name,':m'=>$email,':h'=>password_hash($password,PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO user_roles (empresa_id,user_id,role_id) VALUES (:e,:u,:r)')->execute([':e'=>$empresaId,':u'=>$uid,':r'=>$roleIds['MASTER']]);
            $start=new \DateTimeImmutable('now');$end=$start->modify('+2 months');
            $sub=$pdo->prepare("INSERT INTO saas_subscriptions (empresa_id,plan_id,status,trial_starts_at,trial_ends_at) VALUES (:e,:p,'TRIAL',:s,:t)");$sub->execute([':e'=>$empresaId,':p'=>$plan['id'],':s'=>$start->format('Y-m-d H:i:s'),':t'=>$end->format('Y-m-d H:i:s')]);
            $pdo->commit();return ['empresa_id'=>$empresaId,'user_id'=>$uid,'trial_ends_at'=>$end->format('Y-m-d H:i:s'),'plan'=>$plan];
        }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
