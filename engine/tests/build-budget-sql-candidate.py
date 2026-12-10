#!/usr/bin/env python3
"""Build a laboratory SQL variant of the pinned legacy budget, not a live overlay."""
import hashlib
import pathlib
import sys
src=pathlib.Path(sys.argv[1])
raw=src.read_bytes()
if hashlib.sha256(raw).hexdigest()!='5e812986b32968c09a69b45ab17ac8904b545554fb866e2d8f946a409154682f':
    raise SystemExit('Budget source changed: review policy before regenerating')
s=raw.decode('utf-8')
def replace(old,new):
    global s
    if s.count(old)!=1:
        raise SystemExit('Nonunique budget transformation anchor')
    s=s.replace(old,new,1)
def method(start,end,new):
    global s
    a=s.index(start)
    b=s.index(end,a+len(start)) if end else s.rindex('\n}')
    s=s[:a]+new+'\n\n'+s[b:]
replace('final class DF_ApiBudget {','''// Generated laboratory candidate; intentionally not registered in the public runtime.
final class DF_ApiBudgetSqlCandidate {''')
replace('    private $path;', '''    private const SQL_KEY='search:creators-budget.json';
    private DF_PortalSqlOperationalStateRepository $repository;''')
replace('public function __construct(string $path, array $config, bool $createDirectory = true) {\n        $this->path = $path;', 'public function __construct(DF_PortalSqlOperationalStateRepository $repository, array $config) {\n        $this->repository = $repository;')
replace('''        $dir = dirname($path);
        if ($createDirectory && !is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
''','')
replace('''        $fp = $this->openForWrite($created);
        if (!$fp) {
            return ['ok' => false, 'reason' => 'budget_state_unavailable'];
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                return ['ok' => false, 'reason' => 'budget_lock_failed'];
            }
            $state = $this->readFromHandle($fp, $created);
            if ($state === null) return ['ok'=>false, 'reason'=>'budget_state_invalid'];''','''        try {
            [$version,$state]=$this->loadSqlState();''')
replace('''            if (!$this->writeToHandle($fp, $state)) {
                return ['ok' => false, 'reason' => 'budget_write_failed'];
            }''','''            $this->saveSqlState($version,$state);''')
replace('''        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    public function recordCache''','''        } catch (Throwable $e) {
            // No upstream API call until the reservation is acknowledged.
            // Never replay an uncertain commit or fall back to a file.
            return ['ok'=>false,'reason'=>$this->sqlFailure($e)];
        }
    }

    public function recordCache''')
method('    private function recordStats(', '    private function incrementStat(', '''    private function recordStats(array $names, string $operation, string $marketplace): void {
        try {
            [$version,$state]=$this->loadSqlState();
            foreach ($names as $name) $this->incrementStat($state, $name, $operation, $marketplace);
            $state['updated_at']=time();
            $this->saveSqlState($version,$state);
        } catch (Throwable $e) {
            error_log('DealFinder budget SQL statistics not confirmed: '.$this->sqlFailure($e));
        }
    }''')
method('    public function holdGroups(', '    private function softCap(', '''    public function holdGroups(int $seconds): void {
        if(!$this->groupEnabled())return;
        try{
            [$version,$state]=$this->loadSqlState();
            $state['group_hold_until']=max((int)($state['group_hold_until']??0),time()+max(1,$seconds));
            $this->saveSqlState($version,$state);
        }catch(Throwable $e){
            // A provider 429 must never be treated as a confirmed persisted hold.
            // Fail the caller explicitly until the runtime integration handles it.
            throw new RuntimeException('Budget SQL cooldown not confirmed: '.$this->sqlFailure($e));
        }
    }''')
# Keep the existing validState() check, replace every file-based access method.
a=s.index('    private function validState(')
b=s.index('    private function readFromHandle(',a)
validator=s[a:b].rstrip()
method('    private function readState(',None,'''    private function sqlFailure(Throwable $e): string {
        if($e instanceof DF_PortalSqlStateException){
            if(in_array($e->reason,['busy','conflict'],true))return 'budget_lock_failed';
            if(in_array($e->reason,['corrupt','invalid_payload'],true))return 'budget_state_invalid';
            if(in_array($e->reason,['outcome_unknown','replica_unconfirmed'],true))return 'budget_write_failed';
        }
        return 'budget_state_unavailable';
    }

    private function loadSqlState(): array {
        $version=$this->repository->read(self::SQL_KEY);
        // Missing must never become an implicit reset of the daily quota.
        if($version===null)throw new DF_PortalSqlStateException('unavailable');
        $state=json_decode($version->payload,true,64,JSON_THROW_ON_ERROR);
        if(!$this->validState($state))throw new DF_PortalSqlStateException('corrupt');
        return [$version,$this->normalizeState($state),$state['day']];
    }

    private function saveSqlState(DF_PortalSqlStateValue $version,array $state): void {
        $now=time();
        // Reject clock rollback or a UTC day boundary during a mutation.
        if(!$this->validState($state)||$state['day']!==gmdate('Y-m-d',$now)||$version->mtime>$now)
            throw new DF_PortalSqlStateException('invalid_payload');
        $raw=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        $this->repository->compareAndSet(self::SQL_KEY,$version,$raw,$now,$now);
    }

    private function readState(?string &$status=null,bool $bounded=false): array {
        try{
            [$version,$state,$previousDay]=$this->loadSqlState();
            $status=$previousDay===gmdate('Y-m-d')?'current':'previous_day';
            return $state;
        }catch(Throwable $e){
            $status=$this->sqlFailure($e)==='budget_state_invalid'?'invalid':'unavailable';
            return $this->freshState();
        }
    }

'''+validator)
if any(x in s for x in ('flock(', 'fopen(', 'ftruncate(', 'file_put_contents(', '$this->path')):
    raise SystemExit('Unexpected residual file persistence')
pathlib.Path(sys.argv[2]).write_text(s,encoding='utf-8')
