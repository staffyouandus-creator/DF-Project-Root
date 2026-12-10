#!/usr/bin/env python3
"""Extend the existing operational repository; no automatic authority cutover."""
import pathlib,sys
p=pathlib.Path(sys.argv[1])
s=p.read_text()
def replace(a,b):
 global s
 if s.count(a)!=1:raise SystemExit('Unexpected operational repository source anchor: '+a[:90])
 s=s.replace(a,b,1)
replace('private ?Closure $afterCommit=null) {}','private ?Closure $afterCommit=null,private ?Closure $budgetAuthority=null) {}')
replace('private function change(string $key,?DF_PortalSqlStateValue $expected,?DF_PortalSqlStateValue $replacement): ?DF_PortalSqlStateValue {','private function change(string $key,?DF_PortalSqlStateValue $expected,?DF_PortalSqlStateValue $replacement,?Closure $budgetMutation=null): ?DF_PortalSqlStateValue {')
replace('if($replacement===null&&$key!==self::KEYWORD)','if($budgetMutation===null&&$replacement===null&&$key!==self::KEYWORD)')
replace('$current=$this->fetch($pdo,$key,true);', '''$current=$this->fetch($pdo,$key,true);
            $noWrite=false;
            if($budgetMutation!==null){
                // Authority is checked while holding the same namespace as shadow writes.
                // The caller must additionally fence every legacy writer before enabling it.
                if($key!=='search:creators-budget.json'||$this->budgetAuthority===null||($this->budgetAuthority)()!==true||$this->afterCommit!==null)
                    throw new DF_PortalSqlStateException('readonly');
                if($current===null)throw new DF_PortalSqlStateException('missing');
                $expected=$current;
                $raw=$budgetMutation($current);
                $now=time();
                if($raw===null){$replacement=$current;$noWrite=true;}
                elseif(!is_string($raw)||$current->mtime>$now||!self::valid($key,'budget',$raw,$now,$now))
                    throw new DF_PortalSqlStateException('invalid_payload');
                else $replacement=new DF_PortalSqlStateValue($key,'budget',$raw,$now,$now);
            }''')
replace('            if($replacement!==null){','            if($noWrite){ /* Confirmed decision without changing persisted state. */ }\n            elseif($replacement!==null){')
replace('if($this->afterCommit!==null){','if(!$noWrite&&$this->afterCommit!==null){')
anchor='    /** Expected null is INSERT-if-absent, not an unconditional overwrite.'
replace(anchor,'''    /** Atomic budget transition. A null payload represents a read-only decision.
     * The callback returns [replacement JSON|null, decision]. Never replay a
     * callback on contention or an uncertain transaction. Explicit authority
     * capability is required, and no diagnostic/other kind becomes writable. */
    public function mutateBudget(Closure $transition): mixed {
        if($this->budgetAuthority===null)throw new DF_PortalSqlStateException('readonly');
        $decision=null;
        $mutation=static function(DF_PortalSqlStateValue $current)use($transition,&$decision):?string{
            $result=$transition($current);
            if(!is_array($result)||array_keys($result)!==[0,1]||($result[0]!==null&&!is_string($result[0])))throw new DF_PortalSqlStateException('invalid_payload');
            $decision=$result[1];
            return $result[0];
        };
        $this->change('search:creators-budget.json',null,null,$mutation);
        return $decision;
    }
'''+anchor)
replace("!in_array($error,['busy','conflict'],true)","!in_array($error,['busy','conflict','missing','readonly'],true)")
p.write_text(s)
print('PASS budget atomic mutation source transform (explicit authority only)')
