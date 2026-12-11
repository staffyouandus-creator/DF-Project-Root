<?php
declare(strict_types=1);
require_once __DIR__.'/AdminMfaRecovery.php';
/** Must run under AdminStore::locked, after the controller checks CSRF, origin, live proof and throttling. */
final class DF_AdminMfaStepUp {
    public static function returnSection(mixed $value): string {
        return is_string($value)&&in_array($value,['dashboard','settings','promotions','newsletter','api-cache','blog','seo','security','system'],true)?$value:'dashboard';
    }
    private static function q(PDO $pdo,string $sql,array $params): PDOStatement {
        $q=$pdo->prepare($sql);if(!$q||!$q->execute($params))throw new RuntimeException('Verifica non disponibile');return $q;
    }
    public static function verify(PDO $pdo,DF_AdminSeedCipher $cipher,int $id,int $epoch,string $code,array $proof,array $config): bool {
        if($id<1||$epoch<0||!preg_match('/^[0-9]{6}$/D',$code))return false;
        DF_AdminMfaRecovery::requireTransactionalTables($pdo);
        if(!$pdo->beginTransaction())throw new RuntimeException('Verifica non disponibile');
        try {
            $m=self::q($pdo,'SELECT u.force_logout,u.status,u.verified,m.role,m.active FROM df_users u JOIN df_members m ON m.user_id=u.id WHERE u.id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if(!$m||(int)$m['force_logout']!==$epoch||(int)$m['status']!==0||(int)$m['verified']!==1||(int)$m['active']!==1||$m['role']!=='administrator'){$pdo->rollBack();return false;}
            $factors=self::q($pdo,'SELECT mechanism,seed FROM df_users_2fa WHERE user_id=? AND expires_at IS NULL FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
            if(count($factors)!==1||(int)$factors[0]['mechanism']!==1||!is_string($factors[0]['seed'])){$pdo->rollBack();return false;}
            $seed=$cipher->decrypt($factors[0]['seed'],$id,'database');
            $selector=DF_AdminMfaRecovery::selector($id,$code);$now=time();
            $markers=self::q($pdo,'SELECT token FROM df_users_otps WHERE user_id=? AND mechanism=1 AND single_factor=0 AND selector=? AND expires_at>=? FOR UPDATE',[$id,$selector,$now-900])->fetchAll(PDO::FETCH_COLUMN);
            foreach($markers as $marker)if(\Delight\Auth\TokenHash::verify($code,$marker)){$pdo->rollBack();return false;}
            if(!\Delight\Otp\Otp::verifyTotp($seed,$code,null,null,$now)){$pdo->rollBack();return false;}
            $hash=\Delight\Auth\TokenHash::from($code);if(!is_string($hash))throw new RuntimeException('Verifica non disponibile');
            $now=time();DF_AdminSecurity::renewedProof($proof,$config,$now,$id);
            if(!\Delight\Otp\Otp::verifyTotp($seed,$code,null,null,$now)){$pdo->rollBack();return false;}
            // Same replay denylist used by login, with the same expiry representation.
            if(self::q($pdo,'INSERT INTO df_users_otps (user_id,mechanism,single_factor,selector,token,expires_at) VALUES (?,1,0,?,?,?)',[$id,$selector,$hash,$now-5])->rowCount()!==1)throw new RuntimeException('Verifica non disponibile');
            if(self::q($pdo,'INSERT INTO df_users_audit_log (user_id,event_at,event_type) VALUES (?,?,?)',[$id,$now,'2fa.stepup'])->rowCount()!==1)throw new RuntimeException('Verifica non disponibile');
            if(!$pdo->commit())throw new RuntimeException('Verifica non disponibile');return true;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
