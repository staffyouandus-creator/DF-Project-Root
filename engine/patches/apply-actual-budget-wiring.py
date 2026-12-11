#!/usr/bin/env python3
"""Bind actual SQL budget repository; candidate ROOT / disposable CI only."""
import pathlib,hashlib,sys,subprocess
root=pathlib.Path(sys.argv[1]).resolve()
if root.name not in ('df-runtime-wiring-candidate','df-budget-actual-root'):
    raise SystemExit('Explicit disposable ROOT required')
p=root/'app/services/PortalSqlOperationalStateRepository.php'
sha=lambda b:hashlib.sha256(b).hexdigest()
if p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!='09ae8aa34f4de6a41108d6c553258ab240ff7b91e826385545d520a2c765d327':
    raise SystemExit('Actual budget repository source mismatch')
s=p.read_text()
def rep(a,b):
 global s
 if s.count(a)!=1:raise ValueError('Actual budget anchor mismatch: '+a[:90])
 s=s.replace(a,b)
rep('public function __construct(private Closure $connect,private ?Closure $afterCommit=null) {}','public function __construct(private Closure $connect,private ?Closure $afterCommit=null,private ?Closure $budgetAuthority=null) {}')
rep('private function change(string $key,?DF_PortalSqlStateValue $expected,?DF_PortalSqlStateValue $replacement): ?DF_PortalSqlStateValue {','private function change(string $key,?DF_PortalSqlStateValue $expected,?DF_PortalSqlStateValue $replacement,?Closure $budgetMutation=null,mixed &$decision=null): ?DF_PortalSqlStateValue {')
rep("if($replacement===null&&$key!==self::KEYWORD)throw new DF_PortalSqlStateException('invalid_delete');","if($budgetMutation!==null){\n            if($key!=='search:creators-budget.json'||$this->budgetAuthority===null||($this->budgetAuthority)()!==true)throw new DF_PortalSqlStateException('readonly');\n        }elseif($replacement===null&&$key!==self::KEYWORD)throw new DF_PortalSqlStateException('invalid_delete');")
rep('''            if(($current===null)!==($expected===null)||($current!==null&&$expected!==null&&!$current->equals($expected)))
                throw new DF_PortalSqlStateException('conflict');
            if($replacement!==null){''','''            $noChange=false;
            if($budgetMutation!==null){
                if($current===null||($this->budgetAuthority)()!==true)throw new DF_PortalSqlStateException('unavailable');
                $out=$budgetMutation($current);
                if(!is_array($out)||array_keys($out)!==[0,1])throw new DF_PortalSqlStateException('invalid_payload');
                [$raw,$decision]=$out;
                if($raw===null){
                    if(!is_array($decision)||($decision['ok']??null)!==false)throw new DF_PortalSqlStateException('invalid_payload');
                    $replacement=$current;$noChange=true;
                }else{
                    $now=time();
                    if(!is_string($raw)||$current->mtime>$now||!self::valid($key,'budget',$raw,$now,$now))throw new DF_PortalSqlStateException('invalid_payload');
                    $replacement=new DF_PortalSqlStateValue($key,'budget',$raw,$now,$now);
                }
            }elseif(($current===null)!==($expected===null)||($current!==null&&$expected!==null&&!$current->equals($expected)))
                throw new DF_PortalSqlStateException('conflict');
            if($noChange){ /* Denied API decision must not mutate quota. */ }
            elseif($replacement!==null){''')
rep('''            $commitAttempted=true;
            if(!$pdo->commit())''','''            if($budgetMutation!==null&&(($this->budgetAuthority)()!==true||!DF_PortalWriterAdmission::allowed()))throw new DF_PortalSqlStateException('paused');
            $commitAttempted=true;
            if(!$pdo->commit())''')
rep('if($this->afterCommit!==null){','if(!$noChange&&$this->afterCommit!==null){')
rep('    /** Expected null is INSERT-if-absent, not an unconditional overwrite.','''    /** Evaluate and update quota under the existing named lock and SQL row lock.
     * Only the selected runtime authority can write budget. Missing imported
     * state, rejected permission or uncertain commit never grants API access. */
    public function mutateBudget(Closure $mutation):mixed {
        $decision=null;
        $this->change('search:creators-budget.json',null,null,$mutation,$decision);
        return $decision;
    }
    /** Expected null is INSERT-if-absent, not an unconditional overwrite.''')
if sha(s.encode())!='380002bea1e70fd9aa300be81a39f53ccab62a92dc6af97ddab5ed52e9e6cfa0':
    raise ValueError('Actual budget repository output mismatch')
p.write_bytes(s.encode())
if len(sys.argv)==2:
    subprocess.run(['php','-l',str(p)],check=True)
elif sys.argv[2:]!=['--defer-lint-for-php80-compatibility'] or root.name!='df-budget-actual-root':
    raise SystemExit('Invalid lint deferral')
else:
    print('Intermediate PHP 8.1 source: apply PHP 8.0 compatibility transform immediately')
print('PASS exact actual budget repository overlay')
