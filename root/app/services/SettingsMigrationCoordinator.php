<?php
declare(strict_types=1);
require_once __DIR__.'/SettingsDomainService.php';
require_once __DIR__.'/SettingsRuntime.php';
require_once dirname(__DIR__).'/modules/admin/AdminSettingsMigration.php';
require_once dirname(__DIR__).'/modules/admin/AdminStore.php';
/** Protected migration orchestration. Not registered as a public/Admin HTTP action.
 * It never creates or drops tables or changes authority. Import is one domain at
 * a time, under the exact existing Admin advisory lock, with a bound plan token. */
final class DF_SettingsMigrationCoordinator {
    private DF_SettingsRepository $repo;
    private DF_SettingsDomainService $service;
    private string $key;
    public function __construct(private PDO $pdo,private Closure $authorize,string $keyHex){
        if(!preg_match('/^[a-f0-9]{64}$/D',$keyHex))throw new InvalidArgumentException('Invalid migration key');
        $this->key=hash_hkdf('sha256',hex2bin($keyHex),32,'DealFinder R5 settings migration approval');
        $this->repo=new DF_SettingsRepository($pdo,$authorize);$this->service=new DF_SettingsDomainService($this->repo);
    }
    private function authorize(string $domain,int $actor):void {
        if(!DF_SettingsDomainService::supported($domain)||$actor<1||($this->authorize)($domain,$actor)!==true)throw new LogicException('Settings migration not authorized');
    }
    private function plan(string $domain,int $actor,Closure $readSource,string $operation):array {
        $this->authorize($domain,$actor);
        $report=DF_AdminSettingsMigration::report($this->pdo,$readSource,[$domain]);
        if($report['schema']!=='ready'||($report['domains'][$domain]['source']??null)!=='valid')throw new RuntimeException('Settings migration preflight failed');
        $legacy=$readSource($domain);if(!is_array($legacy))throw new RuntimeException('Invalid settings source');
        $parts=DF_SettingsRepository::splitLocal($domain,$legacy);$sql=$this->repo->read($domain);
        if($operation==='initialize'&&$sql['revision']!==0&&($sql['revision']!==1||$sql['values']!==$parts['values']))throw new RuntimeException('Existing SQL settings differ');
        if($operation==='reconcile'&&($sql['revision']<1||DF_SettingsRuntime::active($domain,$this->pdo)))throw new RuntimeException('Candidate reconcile unavailable');
        if($operation==='rollback'&&$sql['revision']<1)throw new RuntimeException('SQL settings not initialized');
        if($readSource($domain)!==$legacy)throw new RuntimeException('Settings source changed');
        $body=DF_SettingsDomainService::canonical([$operation,$domain,$actor,$legacy,$sql]);
        $token=hash_hmac('sha256',json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION),$this->key);
        return ['token'=>$token,'legacy'=>$legacy,'sql'=>$sql,'count'=>count($parts['values'])];
    }
    /** Redacted plan: no residuals, raw SQL values or credential data. */
    public function preview(string $domain,int $actor,Closure $readSource,string $operation='initialize'):array {
        if(!in_array($operation,['initialize','reconcile','rollback'],true))throw new InvalidArgumentException();
        return (new DF_AdminStore($this->pdo))->locked(function()use($domain,$actor,$readSource,$operation){
            $p=$this->plan($domain,$actor,$readSource,$operation);return ['token'=>$p['token'],'revision'=>$p['sql']['revision'],'rows'=>$p['count'],'operation'=>$operation];
        });
    }
    /** Source/token must still match under the same cooperative writer lock.
     * Authority stays unchanged even if the operation succeeds. */
    public function initializeApproved(string $domain,int $actor,Closure $readSource,string $token):array {
        require_once __DIR__.'/SettingsRuntime.php';
        if(DF_SettingsRuntime::active($domain,$this->pdo))throw new LogicException('Cannot initialize an active domain');
        return (new DF_AdminStore($this->pdo))->locked(function()use($domain,$actor,$readSource,$token){
            $p=$this->plan($domain,$actor,$readSource,'initialize');
            if(!hash_equals($p['token'],$token))throw new RuntimeException('Settings migration approval stale');
            // Enforce the approved source on each read by the domain service.
            $bound=static function(string $kind)use($readSource,$p){$v=$readSource($kind);if($v!==$p['legacy'])throw new RuntimeException('Settings source changed');return $v;};
            $s=$this->service->initialize($domain,$bound,$actor);
            return ['revision'=>$s['revision'],'rows'=>count($s['values'])];
        });
    }
    /** Reconcile an imported candidate explicitly while the files are still authoritative.
     * No background mirroring, no rewrite of an active SQL domain. */
    public function reconcileApproved(string $domain,int $actor,Closure $readSource,string $token):array {
        return (new DF_AdminStore($this->pdo))->locked(function()use($domain,$actor,$readSource,$token){
            $p=$this->plan($domain,$actor,$readSource,'reconcile');
            if(!hash_equals($p['token'],$token)||DF_SettingsRuntime::active($domain,$this->pdo)||$readSource($domain)!==$p['legacy'])throw new RuntimeException('Candidate reconciliation stale');
            require_once dirname(__DIR__).'/modules/admin/AdminOperationalConfig.php';
            DF_AdminOperationalConfig::change($domain,$p['legacy'],[]);
            $values=DF_SettingsRepository::splitLocal($domain,$p['legacy'])['values'];
            $s=$this->repo->replace($domain,$p['sql']['revision'],$values,$actor);
            if($readSource($domain)!==$p['legacy'])throw new RuntimeException('Source changed after reconciliation; verify again');
            return ['revision'=>$s['revision'],'rows'=>count($s['values'])];
        });
    }
    /** Rollback to file authority is an operator maintenance operation. No
     * file writes or code switch here: the callback must stage the current
     * map privately while readers/writers are quiesced. This class never
     * returns it to an HTTP caller or changes ownership. */
    public function stageRollbackApproved(string $domain,int $actor,Closure $readSource,string $token,Closure $quiesced,Closure $stage):void {
        (new DF_AdminStore($this->pdo))->locked(function()use($domain,$actor,$readSource,$token,$quiesced,$stage){
            if($quiesced()!==true)throw new LogicException('Maintenance window required');
            $p=$this->plan($domain,$actor,$readSource,'rollback');
            if(!hash_equals($p['token'],$token))throw new RuntimeException('Settings rollback approval stale');
            $map=$this->service->rollbackSource($domain,$p['legacy']);
            if($this->repo->read($domain)!==$p['sql']||$readSource($domain)!==$p['legacy']||$quiesced()!==true)throw new RuntimeException('Settings rollback changed');
            if($stage($domain,$map)!==true)throw new RuntimeException('Settings rollback staging failed');
        });
    }
}
