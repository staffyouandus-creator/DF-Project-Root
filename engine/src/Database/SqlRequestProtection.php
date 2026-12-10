<?php
declare(strict_types=1);
/** Candidate storage for the existing Search endpoint protection contracts.
 * Scopes must be explicitly provisioned/imported before use. No implicit DDL,
 * implicit reset, file fallback or replay on uncertain SQL commit. */
final class DF_SqlRequestProtection {
    private const RATE=['endpoint-rate-limit.json','compare-batch-rate-limit.json','provider-status-rate-limit.json','capabilities-rate-limit.json','browse-node-endpoint-rate-limit.json','suggestions-rate-limit.json'];
    private const REASONS=['throttled','auth_or_access','server_error','network_error','temporary_failure'];
    private bool $failed=false;
    public function __construct(private PDO $pdo,private Closure $admit) {
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid protection connection');
    }
    private function query(string $sql,array $args=[]):PDOStatement{
        $q=$this->pdo->prepare($sql);
        if(!$q||!$q->execute($args))throw new RuntimeException('Protection SQL unavailable');
        return $q;
    }
    private function one(string $sql,array $args):array|false{
        $q=$this->query($sql,$args);try{return $q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    private function execute(string $sql,array $args):void{$this->query($sql,$args)->closeCursor();}
    private function available():void{if($this->failed||$this->pdo->inTransaction())throw new RuntimeException('Protection SQL unavailable');}
    private function tx(Closure $work):mixed{
        $this->available();
        if(($this->admit)()!==true)throw new RuntimeException('Protection writer paused');
        $attempted=false;
        try{
            if(!$this->pdo->beginTransaction())throw new RuntimeException('Protection transaction unavailable');
            $result=$work();
            $attempted=true;
            if(!$this->pdo->commit())throw new RuntimeException('Protection commit unconfirmed');
            return $result;
        }catch(Throwable $e){
            // A failed commit or failed rollback must never be replayed.
            try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())$this->failed=true;}catch(Throwable){$this->failed=true;}
            if($attempted)$this->failed=true;
            throw new RuntimeException('Protection SQL unavailable');
        }
    }
    private static function rateScope(string $scope):void{if(!in_array($scope,self::RATE,true))throw new InvalidArgumentException('Unknown rate scope');}
    private static function circuitScope(string $scope):void{if(!preg_match('/^creators-circuit-[a-z0-9_-]{1,12}\.json$/D',$scope))throw new InvalidArgumentException('Unknown circuit scope');}
    private static function timestamp(int $now):void{if($now<1||$now>PHP_INT_MAX-172800)throw new InvalidArgumentException('Invalid clock');}
    /** Exact fixed-window semantics, bounded client cardinality and cleanup.
     * Hashes are identical to the legacy key (binary representation in SQL).
     * Lock the existing scope row, not just one bucket, to serialize capacity. */
    public function check(string $scope,string $clientKey,int $maxRequests,int $windowSeconds,int $maxClients,int $now):array{
        self::rateScope($scope);self::timestamp($now);
        $maxRequests=max(1,$maxRequests);$windowSeconds=max(1,$windowSeconds);$maxClients=max(1,min(8192,$maxClients));
        if($windowSeconds>31536000||$maxRequests>2147483647)throw new InvalidArgumentException('Protection policy out of bounds');
        return $this->tx(function()use($scope,$clientKey,$maxRequests,$windowSeconds,$maxClients,$now){
            $state=$this->one('SELECT scope FROM df_runtime_rate_scope WHERE scope=? FOR UPDATE',[$scope]);
            if(!$state)throw new RuntimeException('Rate scope not imported');
            $this->execute('DELETE FROM df_runtime_rate_bucket WHERE scope=? AND window_start<?',[$scope,max(0,$now-$windowSeconds*2)]);
            $key=hash('sha256',$clientKey,true);
            $bucket=$this->one('SELECT window_start,requests FROM df_runtime_rate_bucket WHERE scope=? AND client_hash=? FOR UPDATE',[$scope,$key]);
            if(!$bucket){
                $count=$this->one('SELECT COUNT(*) AS n FROM df_runtime_rate_bucket WHERE scope=?',[$scope]);
                if(!$count)throw new RuntimeException('Rate capacity unavailable');
                if((int)$count['n']>=$maxClients)return ['ok'=>false,'retry_after'=>$windowSeconds,'reason'=>'rate_capacity'];
            }
            $start=$bucket?(int)$bucket['window_start']:0;$count=$bucket?(int)$bucket['requests']:0;
            if($bucket&&($start<=0||$start>$now||$count<1||$count>2147483647))throw new RuntimeException('Rate bucket corrupt');
            if($start<=0||$now-$start>=$windowSeconds){$start=$now;$count=0;}
            if($count>=$maxRequests)return ['ok'=>false,'retry_after'=>max(1,$windowSeconds-($now-$start)),'reason'=>'endpoint_rate_limit'];
            $this->execute('INSERT INTO df_runtime_rate_bucket(scope,client_hash,window_start,requests) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE window_start=VALUES(window_start),requests=VALUES(requests)',[$scope,$key,$start,$count+1]);
            return ['ok'=>true,'remaining'=>max(0,$maxRequests-($count+1))];
        });
    }
    private function circuit(string $scope,bool $lock=false):array{
        $row=$this->one('SELECT reason,open_until,updated_at FROM df_runtime_circuit WHERE scope=?'.($lock?' FOR UPDATE':''),[$scope]);
        if(!$row)throw new RuntimeException('Circuit scope not imported');
        $until=(int)$row['open_until'];$at=(int)$row['updated_at'];$reason=$row['reason'];
        if($until<0||$at<0||($until===0&&$reason!=='')||($until>0&&(!in_array($reason,self::REASONS,true)||$at<1||$until<=$at)))throw new RuntimeException('Circuit state corrupt');
        return ['open_until'=>$until,'updated_at'=>$at,'reason'=>$reason];
    }
    /** Existing Admin snapshot contract, including expired vs absent state. */
    public function diagnosticStatus(string $scope,int $now):array{
        self::circuitScope($scope);self::timestamp($now);$this->available();
        $row=$this->circuit($scope);
        if($row['updated_at']>$now)throw new RuntimeException('Circuit clock invalid');
        if($row['open_until']===0)return ['state'=>'missing','retry_after'=>null];
        $remaining=max(0,$row['open_until']-$now);
        return ['state'=>$remaining>0?'open':'expired','retry_after'=>$remaining,'reason'=>$row['reason']];
    }
    public function status(string $scope,int $now):array{
        self::circuitScope($scope);self::timestamp($now);$this->available();
        $row=$this->circuit($scope);
        // No unlink/delete on read: cannot accidentally erase a newer cooldown.
        if($row['updated_at']>$now)throw new RuntimeException('Circuit clock invalid');
        if($row['open_until']<=$now)return ['open'=>false,'reason'=>''];
        return ['open'=>true,'reason'=>$row['reason'],'retry_after'=>max(1,$row['open_until']-$now)];
    }
    public function open(string $scope,string $reason,int $seconds,int $now):void{
        self::circuitScope($scope);self::timestamp($now);
        if(!in_array($reason,self::REASONS,true)||$seconds>31536000||$now>PHP_INT_MAX-max(1,$seconds))throw new InvalidArgumentException('Invalid circuit cooldown');
        $seconds=max(1,$seconds);
        $this->tx(function()use($scope,$reason,$seconds,$now){
            $row=$this->circuit($scope,true);
            if($row['updated_at']>$now)throw new RuntimeException('Circuit clock invalid');
            $this->execute('UPDATE df_runtime_circuit SET reason=?,open_until=?,updated_at=? WHERE scope=?',[$reason,$now+$seconds,$now,$scope]);
        });
    }
    public function clear(string $scope,int $now):void{
        self::circuitScope($scope);self::timestamp($now);
        $this->tx(function()use($scope,$now){
            $row=$this->circuit($scope,true);
            if($row['updated_at']>$now)throw new RuntimeException('Circuit clock invalid');
            $this->execute("UPDATE df_runtime_circuit SET reason='',open_until=0,updated_at=? WHERE scope=?",[$now,$scope]);
        });
    }
}
