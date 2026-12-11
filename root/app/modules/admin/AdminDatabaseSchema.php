<?php
declare(strict_types=1);
/** Canonical schema names. Keep the historical advisory lock ID separate from table naming. */
final class DF_AdminDatabaseSchema {
    public const PREFIX='df_';
    public const TABLES=['df_members','df_users','df_users_2fa','df_users_audit_log','df_users_confirmations','df_users_otps','df_users_remembered','df_users_resets','df_users_throttling','df_newsletter_audit','df_newsletter_subscribers'];
    public const LEGACY=['df_admin_test_members','df_admin_test_users','df_admin_test_users_2fa','df_admin_test_users_audit_log','df_admin_test_users_confirmations','df_admin_test_users_otps','df_admin_test_users_remembered','df_admin_test_users_resets','df_admin_test_users_throttling','df_admin_newsletter_audit'];
    public static function inventory(PDO $pdo): array {
        $names=array_merge(self::TABLES,self::LEGACY);
        $q=$pdo->prepare('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($names),'?')).')');
        if(!$q||!$q->execute($names))throw new RuntimeException('Schema non disponibile');
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    public static function ready(array $engines): bool {
        foreach(self::TABLES as $n)if(strcasecmp((string)($engines[$n]??''),'InnoDB')!==0)return false;
        foreach(self::LEGACY as $n)if(array_key_exists($n,$engines))return false;
        return true;
    }
}
