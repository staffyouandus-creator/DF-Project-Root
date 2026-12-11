<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccounts.php';
require_once __DIR__.'/AdminNewsletterSupport.php';
require_once dirname(__DIR__,2).'/services/Newsletter.php';
/** Real newsletter, explicit opt-in, MFA and administrator only. No send/resubscribe or token access. */
final class DF_AdminNewsletterOperational {
    public const MAX_BATCH=5000;
    public const PAGE_SIZE=50;
    private const FIELDS='id,email,locale,status,source_page,consent_version,consent_at,created_at,updated_at';
    public static function allows(array $m,array $proof,array $config,int $now,bool $write=false): bool {
        return ($config['operational_newsletter']??false)===true && ($m['role']??null)==='administrator'
            && DF_AdminSecurity::permits($m['role'],'newsletter.read')
            && DF_AdminAccounts::verified($m,$proof,$config,$now)
            && (!$write || DF_AdminAccounts::canOperate($m,$proof,$config,$now));
    }
    public static function allowsAction(array $m,array $proof,array $config,int $now,string $action): bool {
        if(!in_array($action,['import','export','unsubscribe','delete'],true))return false;
        $permission=$action==='export'?'newsletter.export':'newsletter.manage';
        return DF_AdminSecurity::permits($m['role']??null,$permission)&&self::allows($m,$proof,$config,$now,$action!=='import');
    }
    private static function query(PDO $pdo,string $sql,array $args=[]): PDOStatement {
        $q=$pdo->prepare($sql);$q->execute($args);return $q;
    }
    public static function ready(PDO $pdo): bool {
        $q=self::query($pdo,"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_newsletter_subscribers','df_newsletter_audit') AND ENGINE='InnoDB'");
        return (int)$q->fetchColumn()===2;
    }
    public static function where(array $f): array {
        $clauses=[];$args=[];
        if($f['q']!=='') {$clauses[]="email LIKE ? ESCAPE '!'";$args[]='%'.strtr($f['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
        if($f['status']!=='') {$clauses[]='status=?';$args[]=$f['status'];}
        if($f['locale']!=='') {$clauses[]='locale=?';$args[]=$f['locale'];}
        return [$clauses?' WHERE '.implode(' AND ',$clauses):'',$args];
    }
    public static function selection(mixed $scope,mixed $raw,array $filters): array {
        if($scope==='all'||$scope==='filtered') {
            if($raw!==null&&$raw!==[])throw new InvalidArgumentException('Selezione ambigua');
            return $scope==='all'?['',[]]:self::where($filters);
        }
        if($scope!=='selected'||!is_array($raw)||count($raw)<1||count($raw)>self::MAX_BATCH||array_keys($raw)!==range(0,count($raw)-1))throw new InvalidArgumentException('Selezione non valida');
        $ids=[];foreach($raw as $id){if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,18}$/D',$id)||isset($ids[$id]))throw new InvalidArgumentException('ID non valido');$ids[$id]=$id;}
        return [' WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',array_values($ids)];
    }
    public static function report(PDO $pdo,array $f): array {
        if(!self::ready($pdo))throw new RuntimeException('Schema newsletter non disponibile');
        $summary=['total'=>0,'active'=>0,'unsubscribed'=>0,'other'=>0,'locales'=>array_fill_keys(DF_AdminNewsletterSupport::LOCALES,0)];
        foreach(self::query($pdo,'SELECT locale,status,COUNT(*) AS n FROM df_newsletter_subscribers GROUP BY locale,status')->fetchAll(PDO::FETCH_ASSOC) as $r){$n=(int)$r['n'];$summary['total']+=$n;$summary[in_array($r['status'],['active','unsubscribed'],true)?$r['status']:'other']+=$n;if(isset($summary['locales'][$r['locale']]))$summary['locales'][$r['locale']]+=$n;}
        [$where,$args]=self::where($f);$total=(int)self::query($pdo,'SELECT COUNT(*) FROM df_newsletter_subscribers'.$where,$args)->fetchColumn();$pages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=min($pages,$f['page']);
        $rows=self::query($pdo,'SELECT '.self::FIELDS.' FROM df_newsletter_subscribers'.$where.' ORDER BY id DESC LIMIT '.self::PAGE_SIZE.' OFFSET '.(($page-1)*self::PAGE_SIZE),$args)->fetchAll(PDO::FETCH_ASSOC);
        $at=(int)self::query($pdo,'SELECT COUNT(*) FROM df_newsletter_audit')->fetchColumn();$ap=max(1,(int)ceil($at/10));$an=min($ap,$f['audit_page']);
        $audit=self::query($pdo,'SELECT event_at,actor_id,action,affected FROM df_newsletter_audit ORDER BY id DESC LIMIT 10 OFFSET '.(($an-1)*10))->fetchAll(PDO::FETCH_ASSOC);
        return ['summary'=>$summary,'rows'=>$rows,'total'=>$total,'page'=>$page,'pages'=>$pages,'audit'=>$audit,'audit_total'=>$at,'audit_page'=>$an,'audit_pages'=>$ap];
    }
    /** Caller verifies auth/CSRF/Origin and holds admin advisory lock. Audit and mutation share transaction. */
    public static function execute(PDO $pdo,string $action,mixed $scope,mixed $ids,array $f,int $actor,?int $expected=null): ?string {
        if(!in_array($action,['export','unsubscribe','delete'],true)||$actor<1||!self::ready($pdo))throw new InvalidArgumentException('Operazione non disponibile');
        [$where,$args]=self::selection($scope,$ids,$f);
        $pdo->beginTransaction();
        try {
            $rows=self::query($pdo,'SELECT '.($action==='export'?self::FIELDS:'id,status').' FROM df_newsletter_subscribers'.$where.' ORDER BY id LIMIT '.(self::MAX_BATCH+1).' FOR UPDATE',$args)->fetchAll(PDO::FETCH_ASSOC);
            if(($expected!==null&&count($rows)!==$expected)||count($rows)>self::MAX_BATCH||($scope==='selected'&&count($rows)!==count($args)))throw new InvalidArgumentException('Selezione cambiata o troppo grande');
            $count=0;$csv=null;
            if($action==='export'){$csv=DF_AdminNewsletterSupport::csv($rows);$count=count($rows);}
            else {
                $chosen=[];foreach($rows as $row)if($action==='delete'||$row['status']==='active')$chosen[]=(string)$row['id'];
                foreach(array_chunk($chosen,500) as $chunk){$in=implode(',',array_fill(0,count($chunk),'?'));$sql=$action==='delete'?'DELETE FROM df_newsletter_subscribers WHERE id IN ('.$in.')':"UPDATE df_newsletter_subscribers SET status='unsubscribed',updated_at=UTC_TIMESTAMP() WHERE status='active' AND id IN (".$in.')';$count+=self::query($pdo,$sql,$chunk)->rowCount();}
            }
            self::query($pdo,'INSERT INTO df_newsletter_audit (event_at,actor_id,action,affected) VALUES (UTC_TIMESTAMP(),?,?,?)',[$actor,$action,$count]);
            $pdo->commit();return $csv;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
