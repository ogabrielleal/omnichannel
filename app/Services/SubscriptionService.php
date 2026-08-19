<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class SubscriptionService
{
    public static function current(int $empresaId): ?array
    {
        $sql='SELECT s.*,p.code plan_code,p.name plan_name,p.monthly_price,p.max_users,p.max_branches,p.max_products,p.max_orders_month,p.features_json FROM saas_subscriptions s JOIN saas_plans p ON p.id=s.plan_id WHERE s.empresa_id=:e LIMIT 1';
        $st=Database::connection()->prepare($sql);$st->execute([':e'=>$empresaId]);$r=$st->fetch(PDO::FETCH_ASSOC);return $r?:null;
    }

    public static function state(int $empresaId): array
    {
        $s=self::current($empresaId);if(!$s)return ['allowed'=>false,'status'=>'NO_SUBSCRIPTION','message'=>'Assinatura não encontrada.','subscription'=>null];
        $now=new \DateTimeImmutable('now');$status=(string)$s['status'];
        if($status==='TRIAL'){
            $end=new \DateTimeImmutable((string)$s['trial_ends_at']);
            return ['allowed'=>$now<=$end,'status'=>$now<=$end?'TRIAL':'TRIAL_EXPIRED','message'=>$now<=$end?'Período gratuito ativo.':'Seu período gratuito terminou.','subscription'=>$s];
        }
        if($status==='ACTIVE'){
            $end=$s['current_period_end']?new \DateTimeImmutable((string)$s['current_period_end']):$now;
            return ['allowed'=>$now<=$end,'status'=>$now<=$end?'ACTIVE':'EXPIRED','message'=>$now<=$end?'Assinatura ativa.':'Mensalidade vencida.','subscription'=>$s];
        }
        if($status==='PAST_DUE'){
            $grace=$s['grace_ends_at']?new \DateTimeImmutable((string)$s['grace_ends_at']):$now;
            return ['allowed'=>$now<=$grace,'status'=>'PAST_DUE','message'=>$now<=$grace?'Pagamento pendente dentro do prazo de tolerância.':'Pagamento pendente; acesso operacional suspenso.','subscription'=>$s];
        }
        return ['allowed'=>false,'status'=>$status,'message'=>'Acesso suspenso. Regularize a assinatura para continuar.','subscription'=>$s];
    }

    public static function enforce(int $empresaId): void
    {
        $state=self::state($empresaId);if($state['allowed'])return;
        header('Location: '.app_url('account/billing.php?blocked=1'));exit;
    }

    public static function assertLimit(int $empresaId,string $resource): void
    {
        $s=self::current($empresaId);if(!$s)return;
        $pdo=Database::connection();
        $map=[
            'users'=>['SELECT COUNT(*) FROM users WHERE empresa_id=:e AND active=1','max_users','usuários ativos'],
            'products'=>['SELECT COUNT(*) FROM produtos WHERE empresa_id=:e AND ativo=1','max_products','produtos ativos'],
            'branches'=>['SELECT COUNT(*) FROM filiais WHERE empresa_id=:e AND ativo=1','max_branches','filiais ativas'],
        ];
        if(!isset($map[$resource]))return;[$sql,$limitKey,$label]=$map[$resource];
        $st=$pdo->prepare($sql);$st->execute([':e'=>$empresaId]);$count=(int)$st->fetchColumn();$limit=(int)$s[$limitKey];
        if($limit>0 && $count>=$limit)throw new \RuntimeException('Limite do plano atingido: '.$limit.' '.$label.'. Faça upgrade na área de assinatura.');
    }


    public static function assertMonthlyOrderCapacity(int $empresaId, int $incoming = 1): void
    {
        $s=self::current($empresaId);if(!$s)return;$limit=(int)$s['max_orders_month'];if($limit<=0)return;
        $pdo=Database::connection();
        $sql="SELECT (SELECT COUNT(*) FROM vendas WHERE empresa_id=:e1 AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')) + (SELECT COUNT(*) FROM pedidos_delivery WHERE empresa_id=:e2 AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01'))";
        $st=$pdo->prepare($sql);$st->execute([':e1'=>$empresaId,':e2'=>$empresaId]);$used=(int)$st->fetchColumn();
        if($used+$incoming>$limit)throw new \RuntimeException('Limite mensal do plano atingido: '.$limit.' vendas/pedidos. Faça upgrade para continuar novas operações.');
    }

    public static function usage(int $empresaId): array
    {
        $pdo=Database::connection();$queries=[
            'users'=>'SELECT COUNT(*) FROM users WHERE empresa_id=:e AND active=1',
            'branches'=>'SELECT COUNT(*) FROM filiais WHERE empresa_id=:e AND ativo=1',
            'products'=>'SELECT COUNT(*) FROM produtos WHERE empresa_id=:e AND ativo=1',
            'sales_month'=>'SELECT COUNT(*) FROM vendas WHERE empresa_id=:e AND created_at>=DATE_FORMAT(CURDATE(),\'%Y-%m-01\')',
            'delivery_month'=>'SELECT COUNT(*) FROM pedidos_delivery WHERE empresa_id=:e AND created_at>=DATE_FORMAT(CURDATE(),\'%Y-%m-01\')',
        ];$out=[];foreach($queries as $k=>$sql){$s=$pdo->prepare($sql);$s->execute([':e'=>$empresaId]);$out[$k]=(int)$s->fetchColumn();}return $out;
    }
}
