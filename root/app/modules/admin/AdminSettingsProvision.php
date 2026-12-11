<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSettingsMigration.php';
/** Explicit protected admin POST only. Fixed additive DDL. No live authority changes. */
final class DF_AdminSettingsProvision {
    private static function assertDatabase(PDO $pdo):void {
        $db=$pdo->query('SELECT DATABASE()')->fetchColumn();
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->inTransaction()||($db!=='my_dealfinder'&&!($db==='df_r17_ci'&&PHP_SAPI==='cli'&&getenv('DF_R17_DISPOSABLE_MYSQL')==='YES')))throw new LogicException('Invalid settings database');
    }
    public static function assertSafe(PDO $pdo):void {
        self::assertDatabase($pdo);
        $filter="('df_settings_scope','df_settings','df_settings_revisions','df_settings_schema_version')";
        if((int)$pdo->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN '.$filter)->fetchColumn()!==0)throw new RuntimeException('Unexpected settings triggers');
        $q=$pdo->query('SELECT TABLE_NAME,REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN '.$filter." AND NOT (TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_settings','df_settings_revisions') AND REFERENCED_TABLE_NAME='df_settings_scope') LIMIT 1");
        if($q->fetchColumn()!==false)throw new RuntimeException('Unexpected settings dependencies');$q->closeCursor();
    }
    public static function prepare(PDO $pdo,Closure $read):void {
        self::assertDatabase($pdo);
        $r=DF_AdminSettingsMigration::report($pdo,$read,['offers','provider','forward']);
        if($r['schema']!=='missing'||count(array_filter($r['domains'],static fn($x)=>$x['source']==='valid'))!==3)throw new RuntimeException('Schema/source not eligible');
        // MySQL DDL implicitly commits; stop on first failure, never drop or repair partial tables.
        foreach([
            'CREATE TABLE df_settings_scope (domain VARBINARY(32) NOT NULL PRIMARY KEY, revision BIGINT UNSIGNED NOT NULL DEFAULT 0, payload_sha256 BINARY(32) NULL) ENGINE=InnoDB',
            "CREATE TABLE df_settings (domain VARBINARY(32) NOT NULL, setting_key VARBINARY(96) NOT NULL, value_type ENUM('bool','int','float','string') NOT NULL, value_json VARBINARY(128) NOT NULL, PRIMARY KEY(domain,setting_key), FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)) ENGINE=InnoDB",
            'CREATE TABLE df_settings_revisions (domain VARBINARY(32) NOT NULL, revision BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NOT NULL, payload VARBINARY(16384) NOT NULL, payload_sha256 BINARY(32) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(domain,revision), FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)) ENGINE=InnoDB',
            'CREATE TABLE df_settings_schema_version (migration_key VARBINARY(48) NOT NULL PRIMARY KEY, schema_version INT UNSIGNED NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB'
        ] as $sql)if($pdo->exec($sql)===false)throw new RuntimeException('Settings DDL failed');
        $pdo->beginTransaction();try{
            if($pdo->exec("INSERT INTO df_settings_scope(domain) VALUES ('offers'),('provider'),('forward')")!==3||$pdo->exec("INSERT INTO df_settings_schema_version(migration_key,schema_version) VALUES ('r17-r5-settings-v2',2)")!==1||!$pdo->commit())throw new RuntimeException('Schema initialization failed');
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        if(DF_AdminSettingsMigration::report($pdo,$read,['offers','provider','forward'])['schema']!=='ready')throw new RuntimeException('Schema verification failed');
    }
}
