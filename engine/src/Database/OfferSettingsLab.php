<?php
declare(strict_types=1);
/** Isolated SQL prototype. No production factory, file fallback or automatic migration. */
final class DF_OfferSettingsLab {
    private const KEYS=['economy_mode','min_market_refresh_interval_seconds','max_homepage_products','max_queries_per_refresh','max_category_queries_per_refresh','max_collection_queries_per_refresh','min_saving_percent','max_products_per_theme'];
    public function __construct(private PDO $pdo){
        if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES'||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->query('SELECT DATABASE()')->fetchColumn()!=='df_r17_ci'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Disposable MySQL required');
    }
    private static function raw(array $values):string {
        if(array_diff(array_keys($values),self::KEYS))throw new InvalidArgumentException('Unknown offer setting');
        return DF_PortalOperationalConfigProjection::project('offers',$values);
    }
    private function query(string $sql,array $args=[]):PDOStatement{$q=$this->pdo->prepare($sql);$q->execute($args);return $q;}
    public function read():array {
        $q=$this->query('SELECT g.revision,g.payload_sha256,v.setting_key,v.value_type,v.value_int FROM df_r17_lab_offer_scope g LEFT JOIN df_r17_lab_offer_setting v ON v.scope_id=g.id WHERE g.id=1 ORDER BY v.setting_key');
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();if(!$rows)throw new RuntimeException('Scope missing');
        $revision=(int)$rows[0]['revision'];$hash=$rows[0]['payload_sha256'];$values=[];
        foreach($rows as $r){$k=$r['setting_key'];if($k===null)continue;if(isset($values[$k]))throw new RuntimeException('Duplicate setting');$v=(int)$r['value_int'];if($r['value_type']==='bool'&&in_array($v,[0,1],true))$values[$k]=(bool)$v;elseif($r['value_type']==='int')$values[$k]=$v;else throw new RuntimeException('Invalid SQL type');}
        if($revision===0){if($values||$hash!==null)throw new RuntimeException('Invalid empty scope');return ['revision'=>0,'values'=>[]];}
        if(!is_string($hash)||!hash_equals($hash,hash('sha256',self::raw($values),true)))throw new RuntimeException('Invalid SQL settings hash');
        return ['revision'=>$revision,'values'=>$values];
    }
    /** Whole-scope replacement only. Missing keys retain their original meaning: no local override. */
    public function replace(int $expected,array $values,int $actor):array {
        if($expected<0||$actor<=0||$this->pdo->inTransaction())throw new InvalidArgumentException('Invalid revision/actor/transaction');
        $raw=self::raw($values);$canonical=DF_PortalOperationalConfigProjection::decode('offers',$raw);$hash=hash('sha256',$raw,true);
        $this->pdo->beginTransaction();
        try{
            $q=$this->query('SELECT revision FROM df_r17_lab_offer_scope WHERE id=1 FOR UPDATE');$current=$q->fetchColumn();$q->closeCursor();
            if($current===false||(int)$current!==$expected)throw new RuntimeException('Stale revision');
            $old=$this->read();if($old['revision']!==$expected)throw new RuntimeException('Inconsistent read');
            if($old['values']===$canonical){$this->pdo->commit();return $old;}
            $revision=$expected+1;
            $this->query('DELETE FROM df_r17_lab_offer_setting WHERE scope_id=1')->closeCursor();
            foreach($canonical as $k=>$v)$this->query('INSERT INTO df_r17_lab_offer_setting(scope_id,setting_key,value_type,value_int) VALUES (1,?,?,?)',[$k,is_bool($v)?'bool':'int',(int)$v])->closeCursor();
            $q=$this->query('UPDATE df_r17_lab_offer_scope SET revision=?,payload_sha256=? WHERE id=1 AND revision=?',[$revision,$hash,$expected]);if($q->rowCount()!==1)throw new RuntimeException('CAS failed');$q->closeCursor();
            $this->query('INSERT INTO df_r17_lab_offer_revision(revision,actor_id,payload,payload_sha256) VALUES (?,?,?,?)',[$revision,$actor,$raw,$hash])->closeCursor();
            $next=$this->read();if($next!==['revision'=>$revision,'values'=>$canonical])throw new RuntimeException('Readback failed');
            $this->pdo->commit();return $next;
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
