<?php
declare(strict_types=1);
require_once __DIR__.'/AdminDatabaseSchema.php';
require_once dirname(__DIR__,2).'/services/PortalWriterAdmission.php';
/** Only expired OTP and rate-limit records. Caller holds the established auth advisory lock. */
final class DF_AdminDatabaseMaintenance {
    public const LIMIT=500;
    public const OTP_GRACE=900;
    private const OTP_WHERE='expires_at IS NOT NULL AND expires_at < ?';
    private const THROTTLE_WHERE='expires_at < ?';
    private static function q(PDO $pdo,string $sql,array $args=[]): PDOStatement {
        $q=$pdo->prepare($sql);if(!$q||!$q->execute($args))throw new RuntimeException('Manutenzione database non disponibile');return $q;
    }
    public static function preview(PDO $pdo,int $now): array {
        $engines=DF_AdminDatabaseSchema::inventory($pdo);
        $r=['ready'=>DF_AdminDatabaseSchema::ready($engines),'tables'=>[],'otp'=>null,'throttling'=>null];
        foreach(DF_AdminDatabaseSchema::TABLES as $table)$r['tables'][$table]=$engines[$table]??null;
        if($r['ready']){
            $r['otp']=(int)self::q($pdo,'SELECT COUNT(*) FROM df_users_otps WHERE '.self::OTP_WHERE,[$now-self::OTP_GRACE])->fetchColumn();
            $r['throttling']=(int)self::q($pdo,'SELECT COUNT(*) FROM df_users_throttling WHERE '.self::THROTTLE_WHERE,[$now])->fetchColumn();
        }return $r;
    }
    public static function automaticEnabled(): bool {return (DF_ConfigRegistry::load('portal')['database_auto_cleanup']??false)===true;}
    public static function purge(PDO $pdo,int $actor,int $now): array {
        DF_PortalWriterAdmission::assertAllowed();
        if($actor<1||$now<=self::OTP_GRACE||$pdo->inTransaction())throw new InvalidArgumentException();
        if(!DF_AdminDatabaseSchema::ready(DF_AdminDatabaseSchema::inventory($pdo)))throw new RuntimeException('Schema non pronto');
        if(!$pdo->beginTransaction())throw new RuntimeException('Transazione non disponibile');
        try{
            $a=self::q($pdo,'DELETE FROM df_users_otps WHERE '.self::OTP_WHERE.' ORDER BY expires_at,id LIMIT '.self::LIMIT,[$now-self::OTP_GRACE])->rowCount();
            $b=self::q($pdo,'DELETE FROM df_users_throttling WHERE '.self::THROTTLE_WHERE.' ORDER BY expires_at,bucket LIMIT '.self::LIMIT,[$now])->rowCount();
            if($a+$b>0&&self::q($pdo,'INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,$now,'audit.purge.database',json_encode(['otp'=>$a,'throttling'=>$b],JSON_THROW_ON_ERROR)])->rowCount()!==1)throw new RuntimeException('Audit non disponibile');
            if(!$pdo->commit())throw new RuntimeException('Transazione non disponibile');
            return ['otp'=>$a,'throttling'=>$b];
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
