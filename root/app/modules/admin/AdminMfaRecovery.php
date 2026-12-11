<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSeedCipher.php';
require_once __DIR__.'/AdminAccounts.php';
/** Fixed, non-secret rejection reason. Never include user input in messages or logs. */
final class DF_AdminMfaRecoveryRejected extends InvalidArgumentException {
    public function __construct(public string $reason) { parent::__construct('Recupero MFA non riuscito'); }
}
/** Self-service TOTP replacement. Called only by the CSRF/Origin guarded controller under AdminStore::locked(). */
final class DF_AdminMfaRecovery {
    public const KEY='df_admin_mfa_recovery';
    public static function allows(array $member,array $proof,array $config,int $now): bool {
        return ($member['role']??null)==='administrator' && DF_AdminAccounts::canManage($member,$proof,$config,$now);
    }
    public static function selector(int $id,string $code): string {
        // Exact compatibility with the pinned PHP-Auth createSelectorForOneTimePassword.
        return substr(sha1($id.'#'.$code),0,24);
    }
    public static function validRecovery(string $code): bool { return preg_match('/^[A-Z2-7]{16}$/D',$code)===1; }
    public static function normalizeRecovery(string $code): string {
        // Accept case and visual separators, like the existing login, but reject all other characters.
        return strtoupper(preg_replace('/[\x09-\x0D -]/','',trim($code))??'');
    }
    public static function reject(string $reason): void {
        DF_AdminAccessDiagnostics::mark('mfa.recovery_rejected_'.$reason);
        throw new DF_AdminMfaRecoveryRejected($reason);
    }
    public static function deadline(array $proof,array $config,?array $pending=null): int {
        $deadline=DF_AdminSecurity::recentUntil($proof,$config);
        return $pending===null?$deadline:min($deadline,(int)($pending['issued']??0)+300);
    }
    public static function validPending(mixed $pending,int $id,int $epoch,string $context,int $now): bool {
        return is_array($pending)&&($pending['id']??null)===$id&&($pending['epoch']??null)===$epoch
            &&($pending['context']??null)===$context&&is_int($pending['issued']??null)&&$pending['issued']<=$now
            &&$now-$pending['issued']<300&&is_string($pending['seed']??null);
    }
    public static function prepare(DF_AdminSeedCipher $cipher,int $id,int $epoch,string $context,int $now): array {
        $seed=\Delight\Otp\Otp::createSecret(\Delight\Otp\Otp::SHARED_SECRET_STRENGTH_HIGH);
        return ['id'=>$id,'epoch'=>$epoch,'context'=>$context,'issued'=>$now,'seed'=>$cipher->encrypt($seed,$id,'session')];
    }
    private static function execute(PDO $pdo,string $sql,array $params): PDOStatement {
        $q=$pdo->prepare($sql);if(!$q||!$q->execute($params))throw new RuntimeException('Operazione MFA non disponibile');return $q;
    }
    /** Verify the exact database-context ciphertext and the confirmed seed, without exposing either. */
    private static function requireSeedIntegrity(DF_AdminSeedCipher $cipher,string $encoded,string $seed,int $id,string $reason): void {
        try { $decoded=$cipher->decrypt($encoded,$id,'database'); }
        catch(RuntimeException $e) { self::reject($reason); }
        if(!hash_equals($seed,$decoded))self::reject($reason);
    }
    /** Read the locked factor back in the same transaction; reject missing, ambiguous or changed data. */
    private static function requirePersistedSeed(PDO $pdo,DF_AdminSeedCipher $cipher,int $id,mixed $factorId,string $encoded,string $seed): void {
        if(!$pdo->inTransaction())throw new RuntimeException('Transazione MFA non disponibile');
        $rows=self::execute($pdo,'SELECT seed FROM df_users_2fa WHERE id=? AND user_id=? AND mechanism=1 AND expires_at IS NULL FOR UPDATE',[$factorId,$id])->fetchAll(PDO::FETCH_COLUMN);
        if(count($rows)!==1||!is_string($rows[0])||!hash_equals($encoded,$rows[0]))self::reject('seed_persistence');
        self::requireSeedIntegrity($cipher,$rows[0],$seed,$id,'seed_persistence');
    }
    public static function remaining(PDO $pdo,int $id): int {
        return (int)self::execute($pdo,'SELECT COUNT(*) FROM df_users_otps WHERE user_id=? AND mechanism=1 AND single_factor=0 AND expires_at IS NULL',[$id])->fetchColumn();
    }
    public static function requireTransactionalTables(PDO $pdo): void {
        $names=['df_users','df_members','df_users_2fa','df_users_otps','df_users_remembered','df_users_audit_log'];
        // The admin connection is restricted to my_dealfinder by DF_AdminStore::connect.
        // Fixed SQL, no user inputs; SHOW TABLE STATUS works in the observed Altervista context.
        $q=$pdo->query("SHOW TABLE STATUS FROM `my_dealfinder` WHERE Name IN ('df_users','df_members','df_users_2fa','df_users_otps','df_users_remembered','df_users_audit_log')");
        if(!$q)self::reject('db_engine');
        $engines=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
            $name=$row['Name']??null;
            if(!is_string($name)||!in_array($name,$names,true)||array_key_exists($name,$engines))self::reject('db_engine');
            $engines[$name]=$row['Engine']??null;
        }
        foreach($names as $name)if(!is_string($engines[$name]??null)||strcasecmp($engines[$name],'InnoDB')!==0)self::reject('db_engine');
    }
    /** Read-only, no credentials, no mutation or claim of full transaction readiness. */
    public static function preflight(PDO $pdo): bool {
        DF_AdminAccessDiagnostics::mark('mfa.recovery_preflight');
        try { self::requireTransactionalTables($pdo); }
        catch(Throwable $e) { DF_AdminAccessDiagnostics::mark('mfa.recovery_preflight_failed'); return false; }
        DF_AdminAccessDiagnostics::mark('mfa.recovery_preflight_ok');return true;
    }
    /** Password and throttle must be checked by the gateway immediately before this call. No plaintext secrets persisted. */
    public static function replace(PDO $pdo,DF_AdminSeedCipher $cipher,int $id,int $epoch,string $seed,string $recovery,string $otp,int $now,?int $deadline=null): array {
        $recovery=self::normalizeRecovery($recovery);
        if($id<1||$epoch<0)self::reject('account');
        if(!self::validRecovery($recovery))self::reject('recovery_format');
        if(!preg_match('/^[0-9]{6}$/D',$otp))self::reject('totp_format');
        if(!\Delight\Otp\Otp::verifyTotp($seed,$otp,null,null,$now))self::reject('totp_invalid');
        DF_AdminAccessDiagnostics::mark('mfa.recovery_new_totp_ok');
        DF_AdminAccessDiagnostics::mark('mfa.recovery_preflight');
        self::requireTransactionalTables($pdo);
        DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_roundtrip');
        $encoded=$cipher->encrypt($seed,$id,'database');
        self::requireSeedIntegrity($cipher,$encoded,$seed,$id,'seed_integrity');
        DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_roundtrip_ok');
        // Generate all credentials before starting the transaction; never expose them before commit.
        $codes=[];$records=[];$selectors=[];
        while(count($codes)<6){
            $code=strtoupper(\Delight\Otp\Otp::createSecret(\Delight\Otp\Otp::SHARED_SECRET_STRENGTH_LOW));
            $selector=self::selector($id,$code);if(isset($selectors[$selector])||$selector===self::selector($id,$recovery))continue;
            $hash=\Delight\Auth\TokenHash::from($code);if(!is_string($hash))throw new RuntimeException('Generazione recupero non riuscita');
            $selectors[$selector]=true;$codes[]=$code;$records[]=[$id,$selector,$hash,null];
        }
        // Same anti-replay representation as PHP-Auth. Keep the confirmation OTP off the login path until it expires.
        $otpHash=\Delight\Auth\TokenHash::from($otp);if(!is_string($otpHash))throw new RuntimeException('Generazione antireplay non riuscita');
        $records[]=[$id,self::selector($id,$otp),$otpHash,$now-5];
        if(!$pdo->beginTransaction())throw new RuntimeException('Transazione MFA non disponibile');
        try {
            $member=self::execute($pdo,'SELECT u.force_logout,u.status,u.verified,m.role,m.active FROM df_users u JOIN df_members m ON m.user_id=u.id WHERE u.id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if(!$member||(int)$member['force_logout']!==$epoch||(int)$member['status']!==0||(int)$member['verified']!==1||$member['role']!=='administrator'||(int)$member['active']!==1)self::reject('account');
            $factors=self::execute($pdo,'SELECT id,mechanism FROM df_users_2fa WHERE user_id=? AND expires_at IS NULL FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
            if(count($factors)!==1||(int)$factors[0]['mechanism']!==1)self::reject('factor');
            $rows=self::execute($pdo,'SELECT token FROM df_users_otps WHERE user_id=? AND mechanism=1 AND single_factor=0 AND expires_at IS NULL AND selector=? FOR UPDATE',[$id,self::selector($id,$recovery)])->fetchAll(PDO::FETCH_COLUMN);
            $verified=false;foreach($rows as $hash)if(\Delight\Auth\TokenHash::verify($recovery,$hash)){$verified=true;break;}
            if(!$verified)self::reject('recovery_invalid');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_verified');
            // Revalidate after expensive hashing, before any destructive mutation.
            if($deadline!==null&&time()>=$deadline)self::reject('expired');
            if(!\Delight\Otp\Otp::verifyTotp($seed,$otp))self::reject('totp_expired');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_write_seed');
            $q=self::execute($pdo,'UPDATE df_users_2fa SET seed=?, created_at=? WHERE id=? AND user_id=? AND mechanism=1 AND expires_at IS NULL',[$encoded,time(),$factors[0]['id'],$id]);
            if($q->rowCount()!==1)throw new RuntimeException('Sostituzione MFA non riuscita');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_readback');
            self::requirePersistedSeed($pdo,$cipher,$id,$factors[0]['id'],$encoded,$seed);
            DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_readback_ok');
            // Invalidate all old recovery codes and old TOTP denylist entries for this account only.
            DF_AdminAccessDiagnostics::mark('mfa.recovery_write_codes');
            self::execute($pdo,'DELETE FROM df_users_otps WHERE user_id=? AND mechanism=1',[$id]);
            foreach($records as $record)self::execute($pdo,'INSERT INTO df_users_otps (user_id,mechanism,single_factor,selector,token,expires_at) VALUES (?,1,0,?,?,?)',$record);
            DF_AdminAccessDiagnostics::mark('mfa.recovery_revoke_sessions');
            self::execute($pdo,'DELETE FROM df_users_remembered WHERE `user`=?',[$id]);
            $q=self::execute($pdo,'UPDATE df_users SET force_logout=force_logout+1 WHERE id=? AND force_logout=?',[$id,$epoch]);
            if($q->rowCount()!==1)throw new RuntimeException('Revoca sessioni non riuscita');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_audit');
            self::execute($pdo,'INSERT INTO df_users_audit_log (user_id,event_at,event_type) VALUES (?,?,?)',[$id,time(),'2fa.totp.recovery']);
            // A later statement (e.g. a trigger) must not have changed the factor before commit.
            DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_final_check');
            self::requirePersistedSeed($pdo,$cipher,$id,$factors[0]['id'],$encoded,$seed);
            DF_AdminAccessDiagnostics::mark('mfa.recovery_seed_final_check_ok');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_commit');
            if(!$pdo->commit())throw new RuntimeException('Conferma MFA non riuscita');
            DF_AdminAccessDiagnostics::mark('mfa.recovery_committed');
        }catch(Throwable $e){if($pdo->inTransaction()){ if(!$pdo->rollBack())throw new RuntimeException('Rollback MFA non confermato');DF_AdminAccessDiagnostics::mark('mfa.recovery_rolled_back'); }throw $e;}
        return $codes;
    }
}
