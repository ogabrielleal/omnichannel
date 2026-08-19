<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class RateLimiter
{
    public static function allow(string $bucket, string $key, int $limit, int $windowSeconds): bool
    {
        $pdo = Database::connection();
        $hash = hash('sha256', $key);
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id,hits,window_started_at FROM rate_limits WHERE bucket=:bucket AND key_hash=:hash FOR UPDATE');
            $stmt->execute([':bucket'=>$bucket, ':hash'=>$hash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $now = time();
            if (!$row) {
                $ins = $pdo->prepare('INSERT INTO rate_limits (bucket,key_hash,hits,window_started_at) VALUES (:bucket,:hash,1,NOW())');
                $ins->execute([':bucket'=>$bucket, ':hash'=>$hash]);
                if ($ownTx) $pdo->commit();
                return true;
            }
            $started = strtotime((string)$row['window_started_at']) ?: 0;
            if (($now - $started) >= $windowSeconds) {
                $reset = $pdo->prepare('UPDATE rate_limits SET hits=1,window_started_at=NOW() WHERE id=:id');
                $reset->execute([':id'=>$row['id']]);
                if ($ownTx) $pdo->commit();
                return true;
            }
            if ((int)$row['hits'] >= $limit) {
                if ($ownTx) $pdo->commit();
                return false;
            }
            $pdo->prepare('UPDATE rate_limits SET hits=hits+1 WHERE id=:id')->execute([':id'=>$row['id']]);
            if ($ownTx) $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
