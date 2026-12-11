<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Administrative account security. No secrets exposed or role changes. */
final class DF_AdminAccounts {
    public static function allows(array $m): bool { return DF_AdminSecurity::permits($m['role']??null,'security.read'); }
    public static function verified(array $m,array $proof,array $config,int $now): bool {
        return self::allows($m) && isset($m['id']) && (int)$m['id']>0 && DF_AdminSecurity::operationalMode($config['mode']??null)
            && DF_AdminSecurity::mfaPolicy($config)==='required' && ($proof['factor']??null)==='totp'
            && DF_AdminSecurity::accessDeadline($config)>$now
            && DF_AdminSecurity::fresh($proof,$now,(int)$m['id']);
    }
    public static function canManage(array $m,array $proof,array $config,int $now): bool {
        return self::verified($m,$proof,$config,$now) && DF_AdminSecurity::permits($m['role'],'security.manage') && DF_AdminSecurity::recentUntil($proof,$config)>$now;
    }
    /** Operational MFA remains valid for the authenticated session; annual ceiling never extends session expiry. */
    public static function canOperate(array $m,array $proof,array $config,int $now): bool {
        $at=DF_AdminSecurity::recentAt($proof);
        return self::verified($m,$proof,$config,$now) && ($m['role']??null)==='administrator' && $at>0 && $now-$at<31536000;
    }
    public static function validPassword(string $password,string $confirm,string $old): bool {
        return strlen($password)<=256 && preg_match('/\A.{16,}\z/us',$password)===1 && trim($password)===$password
            && preg_match('/[\x00-\x1F\x7F]/',$password)===0 && hash_equals($password,$confirm) && !hash_equals($password,$old);
    }
    public static function validEmail(string $email,string $confirm,string $old): bool {
        return strlen($email)<=249 && trim($email)===$email && filter_var($email,FILTER_VALIDATE_EMAIL)!==false && hash_equals($email,$confirm) && strcasecmp($email,$old)!==0;
    }
    /** Own login identifier only. Caller holds auth advisory lock, recent TOTP, CSRF and reconfirmed password. No email-based auth enabled. */
    public static function changeOwnEmail(PDO $pdo,int $id,int $epoch,string $old,string $email,string $confirm): void {
        if($id<=0||$epoch<0||$epoch>=16777215||!self::validEmail($email,$confirm,$old))throw new InvalidArgumentException();
        $run=static function(string $sql,array $args)use($pdo):PDOStatement{$q=$pdo->prepare($sql);$q->execute($args);return $q;};
        // Fail closed on non-transactional schema: no partial email/session update.
        $tables=['df_users','df_members','df_users_2fa','df_users_remembered','df_users_confirmations','df_users_resets','df_users_audit_log'];
        $engines=$run('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($tables),'?')).')',$tables)->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($tables as $table)if(strtolower((string)($engines[$table]??''))!=='innodb')throw new RuntimeException('Schema non transazionale');
        $pdo->beginTransaction();
        try{
            $row=$run('SELECT u.email,u.status,u.verified,u.resettable,u.force_logout,m.active,m.role FROM df_users u JOIN df_members m ON m.user_id=u.id WHERE u.id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if(!$row||!hash_equals($old,(string)$row['email'])||(int)$row['force_logout']!==$epoch||(int)$row['status']!==0||(int)$row['verified']!==1||(int)$row['resettable']!==0||(int)$row['active']!==1||$row['role']!=='administrator')throw new InvalidArgumentException();
            $factors=$run('SELECT mechanism FROM df_users_2fa WHERE user_id=? AND expires_at IS NULL FOR UPDATE',[$id])->fetchAll(PDO::FETCH_COLUMN);
            if(array_map('intval',$factors)!==[1])throw new InvalidArgumentException();
            if($run('SELECT id FROM df_users WHERE email=? AND id<>? FOR UPDATE',[$email,$id])->fetchColumn()!==false)throw new InvalidArgumentException('Email già utilizzata');
            $q=$run('UPDATE df_users SET email=?, force_logout=force_logout+1 WHERE id=? AND force_logout=?',[$email,$id,$epoch]);if($q->rowCount()!==1)throw new RuntimeException();
            $run('DELETE FROM df_users_remembered WHERE `user`=?',[$id]);
            $run('DELETE FROM df_users_confirmations WHERE user_id=?',[$id]);
            $run('DELETE FROM df_users_resets WHERE `user`=?',[$id]);
            $run('INSERT INTO df_users_audit_log (user_id,event_at,event_type) VALUES (?,?,?)',[$id,time(),'email.change']);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public static function page(mixed $v): int {
        if ($v===null) return 1;
        if (!is_string($v)||!preg_match('/^[1-9][0-9]{0,5}$/D',$v)) throw new InvalidArgumentException('Pagina non valida');
        return (int)$v;
    }
    public static function eventLabel(string $event): string {
        return ['login'=>'Accesso','logout'=>'Disconnessione','logout.local'=>'Disconnessione','logout.remote'=>'Revoca sessioni','password.reconfirm'=>'Verifica password','password.change'=>'Cambio password','email.change'=>'Cambio email di accesso','2fa.prompt'=>'Richiesta secondo fattore','2fa.provide'=>'Verifica secondo fattore','2fa.stepup'=>'Rinnovo autorizzazione TOTP','audit.purge.security'=>'Pulizia registro sicurezza','audit.purge.newsletter'=>'Pulizia registro newsletter','audit.purge.api.start'=>'Avvio pulizia diagnostica API','audit.purge.api.finish'=>'Pulizia diagnostica API completata','audit.purge.catalog.view_reset'=>'Azzeramento vista catalogo','cache.snapshot.import'=>'Importazione snapshot MySQL','2fa.totp.enable.start'=>'Avvio configurazione TOTP','2fa.totp.enable.finish'=>'Configurazione TOTP','2fa.totp.disable'=>'Disattivazione TOTP','2fa.totp.recovery'=>'Recupero sicuro TOTP','password.reset.disable'=>'Disattivazione recupero password','register'=>'Registrazione'][$event]??'Altro evento';
    }
    private static function paginate(PDO $pdo,string $countSql,string $selectSql,array $params,int $page,int $size): array {
        $q=$pdo->prepare($countSql);$q->execute($params);$total=(int)$q->fetchColumn();$q->closeCursor();
        $pages=max(1,(int)ceil($total/$size));$page=min(max(1,$page),$pages);
        // Numeric LIMIT/OFFSET derived only from bounded page and fixed size.
        $q=$pdo->prepare($selectSql.' LIMIT '.$size.' OFFSET '.(($page-1)*$size));$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
        return ['rows'=>$rows,'page'=>$page,'pages'=>$pages,'total'=>$total];
    }
    public static function report(PDO $pdo,array $m,array $proof,array $config,int $now,int $accountPage=1,int $auditPage=1): array {
        if (!self::allows($m)||!DF_AdminSecurity::fresh($proof,$now,(int)($m['id']??0))) throw new InvalidArgumentException('Accesso negato');
        $verified=self::verified($m,$proof,$config,$now);
        if (!$verified) throw new InvalidArgumentException('Accesso negato');
        $session=DF_AdminSecurity::sessionPolicy();
        $r=['verified'=>$verified,'can_manage'=>self::canManage($m,$proof,$config,$now),'policy'=>DF_AdminSecurity::mfaPolicy($config),'issued'=>$proof['issued'],'last'=>$proof['last'],'until'=>min(DF_AdminSecurity::accessDeadline($config),$proof['issued']+$session['absolute_seconds'],$proof['last']+$session['idle_seconds']), 'accounts'=>null,'audit'=>null,'roles'=>DF_ConfigRegistry::load('admin')['roles']];
        $r['accounts']=self::paginate($pdo,'SELECT COUNT(*) FROM df_users','SELECT u.id,u.email,u.verified,u.status,u.last_login,m.role,m.active,EXISTS(SELECT 1 FROM df_users_2fa f WHERE f.user_id=u.id AND f.expires_at IS NULL) AS mfa_active FROM df_users u LEFT JOIN df_members m ON m.user_id=u.id ORDER BY u.id',[],$accountPage,10);
        $r['audit']=self::paginate($pdo,'SELECT COUNT(*) FROM df_users_audit_log WHERE user_id=?','SELECT event_at,event_type FROM df_users_audit_log WHERE user_id=? ORDER BY event_at DESC,id DESC',[(int)$m['id']],$auditPage,15);
        foreach($r['audit']['rows'] as &$row) {$row=['event_at'=>(int)$row['event_at'],'event'=>self::eventLabel((string)$row['event_type'])];}unset($row);
        return $r;
    }
    public static function epochMatches(PDO $pdo,int $id,mixed $epoch): bool {
        if (!is_int($epoch)||$epoch<0) return false;
        $q=$pdo->prepare('SELECT force_logout FROM df_users WHERE id=?');$q->execute([$id]);$actual=$q->fetchColumn();
        return $actual!==false && (int)$actual===$epoch;
    }
}
