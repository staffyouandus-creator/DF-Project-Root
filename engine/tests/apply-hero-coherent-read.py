#!/usr/bin/env python3
"""Apply a bounded HERO read consistency fix to the exact tested source.
No DDL, no data manipulation, no public templates or assets."""
import hashlib
import pathlib
import sys
root=pathlib.Path(sys.argv[1])
p=root/'app/services/HeroCampaignRepository.php'
raw=p.read_bytes()
expected='554d857f51154a67c34975d871be213832b6a663820711e637134d64db21c34a'
if hashlib.sha256(raw).hexdigest()!=expected:
    raise SystemExit('HERO baseline changed: refuse unreviewed overlay')
s=raw.decode('utf-8')
a=s.index('    public function snapshot(): array {')
b=s.index('    private function writeRows(',a)
s=s[:a]+'''    /** One consistent InnoDB statement reads authority, generation and rows.
     * Separate SELECTs may otherwise straddle a concurrent committed edit. */
    private function coherentSnapshot(): array {
        if($this->schema()!=='ready')throw new RuntimeException('Hero SQL schema unavailable');
        $records=$this->rows('SELECT s.schema_version,s.authority,s.generation,s.payload_sha256,r.campaign_id,r.ordinal,r.payload_json,r.row_sha256 FROM df_hero_campaign_state s LEFT JOIN df_hero_campaign_record r ON 1=1 WHERE s.id=1 ORDER BY r.ordinal LIMIT '.(DF_HeroCampaigns::MAX+1));
        if(!$records||count($records)>DF_HeroCampaigns::MAX)throw new RuntimeException('Hero SQL catalog unavailable or oversized');
        $state=$records[0];$authority=$state['authority'];$generation=(int)$state['generation'];$hash=$state['payload_sha256'];
        if((int)$state['schema_version']!==1||!in_array($authority,['file','mysql'],true)||$generation<0)throw new RuntimeException('Hero authority state invalid');
        $out=[];foreach($records as $i=>$r){
            $id=$r['campaign_id'];$raw=$r['payload_json'];
            if($id===null){
                if(count($records)!==1||$r['ordinal']!==null||$raw!==null||$r['row_sha256']!==null)throw new RuntimeException('Hero empty row malformed');
                continue;
            }
            if(!is_string($id)||isset($out[$id])||(int)$r['ordinal']!==$i||!is_string($raw)||!is_string($r['row_sha256'])||!hash_equals($r['row_sha256'],hash('sha256',$raw,true)))throw new RuntimeException('Hero SQL row integrity failure');
            $row=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($row)||self::json($row)!==$raw)throw new RuntimeException('Hero SQL row encoding failure');$out[$id]=$row;
        }
        DF_HeroCampaigns::validateRows($out);
        if($generation===0){if($out||$hash!==null||$authority==='mysql')throw new RuntimeException('Hero empty state malformed');}
        elseif(!is_string($hash)||!hash_equals($hash,$this->digest($out)))throw new RuntimeException('Hero catalog digest mismatch');
        return ['authority'=>$authority,'generation'=>$generation,'rows'=>$out,'digest'=>$generation===0?null:bin2hex($hash)];
    }
    public function snapshot(): array {
        $s=$this->coherentSnapshot();unset($s['authority']);return $s;
    }
    public function authority(): string {
        $schema=$this->schema();
        if($schema==='missing'){if($this->auditLast()==='hero_campaign.authority.activate')throw new RuntimeException('Hero SQL authority ledger missing; fail closed');return 'file';}
        if($schema!=='ready')throw new RuntimeException('Hero SQL schema incompatible');
        return $this->coherentSnapshot()['authority'];
    }
    public function read(): array {
        $s=$this->coherentSnapshot();
        if($s['authority']!=='mysql')throw new LogicException('Hero SQL is not authoritative');
        if($s['generation']<1)throw new RuntimeException('Hero SQL catalog uninitialized');return $s['rows'];
    }
'''+s[b:]
p.write_bytes(s.encode('utf-8'))
print('PASS HERO coherent read overlay: '+hashlib.sha256(p.read_bytes()).hexdigest())
