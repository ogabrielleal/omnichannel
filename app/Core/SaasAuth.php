<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class SaasAuth
{
    public static function check(): bool { return !empty($_SESSION['saas_admin_id']); }
    public static function id(): ?int { return isset($_SESSION['saas_admin_id']) ? (int)$_SESSION['saas_admin_id'] : null; }

    public static function user(): ?array
    {
        if (!self::check()) return null;
        $stmt=Database::connection()->prepare('SELECT id,name,email,active,last_login_at FROM saas_admins WHERE id=:id LIMIT 1');
        $stmt->execute([':id'=>self::id()]);
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function attempt(string $email,string $password): bool
    {
        $pdo=Database::connection();
        $email=mb_strtolower(trim($email));
        $ip=RequestContext::clientIp();
        $th=$pdo->prepare('SELECT COUNT(*) FROM saas_login_attempts WHERE ip_address=:ip AND success=0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
        $th->execute([':ip'=>$ip]);$thEmail=$pdo->prepare('SELECT COUNT(*) FROM saas_login_attempts WHERE email=:email AND success=0 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');$thEmail->execute([':email'=>$email]);
        if((int)$th->fetchColumn()>=8||(int)$thEmail->fetchColumn()>=10){usleep(350000);return false;}
        $st=$pdo->prepare('SELECT id,name,email,password_hash,active FROM saas_admins WHERE email=:email LIMIT 1');
        $st->execute([':email'=>$email]);$u=$st->fetch(PDO::FETCH_ASSOC);
        $ok=$u && (int)$u['active']===1 && password_verify($password,(string)$u['password_hash']);
        $log=$pdo->prepare('INSERT INTO saas_login_attempts (email,ip_address,success,attempted_at) VALUES (:e,:ip,:s,NOW())');
        $log->execute([':e'=>mb_substr($email,0,190),':ip'=>$ip,':s'=>$ok?1:0]);
        if(!$ok){usleep(250000);return false;}
        session_regenerate_id(true);
        $_SESSION['saas_admin_id']=(int)$u['id'];
        $_SESSION['saas_last_activity']=time();
        $_SESSION['_csrf']=bin2hex(random_bytes(32));
        $pdo->prepare('UPDATE saas_admins SET last_login_at=NOW() WHERE id=:id')->execute([':id'=>$u['id']]);
        return true;
    }

    public static function requireLogin(): void
    {
        if(!self::check()){header('Location: '.app_url('saas/login.php'));exit;}
        if(isset($_SESSION['saas_last_activity']) && time()-(int)$_SESSION['saas_last_activity']>28800){self::logout();header('Location: '.app_url('saas/login.php?expired=1'));exit;}
        $u=self::user();if(!$u || (int)$u['active']!==1){self::logout();header('Location: '.app_url('saas/login.php?disabled=1'));exit;}
        $_SESSION['saas_last_activity']=time();
    }

    public static function logout(): void
    {
        unset($_SESSION['saas_admin_id'],$_SESSION['saas_last_activity']);
        session_regenerate_id(true);
    }
}
