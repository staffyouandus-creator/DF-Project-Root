#!/usr/bin/env python3
"""Pinned PHP 8.0 value-object compatibility; no live source mutation."""
import hashlib,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name not in ('df-budget-actual-root','df-runtime-wiring-candidate','candidate','df-php80-actual-root'):
    raise SystemExit('Explicit disposable ROOT required')
sha=lambda b:hashlib.sha256(b).hexdigest()
files={
 'app/services/PortalSqlOperationalStateRepository.php':'380002bea1e70fd9aa300be81a39f53ccab62a92dc6af97ddab5ed52e9e6cfa0',
 'app/services/PortalCacheRepository.php':'c8057533128e2ae50ae7ee4a69fba6f06d47ca2669d78eecf1ebf2a655e2fc3f',
}
source={}
for rel,h in files.items():
 p=root/rel
 if not p.is_file() or p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=h:raise ValueError('PHP 8.0 source mismatch: '+rel)
 source[rel]=p.read_bytes().decode('utf-8')
def rep(s,a,b):
 if s.count(a)!=1:raise ValueError('PHP 8.0 anchor mismatch')
 return s.replace(a,b,1)
def access(names):
 allow=','.join("'"+n+"'" for n in names)
 return f'''    public function __get(string $name): mixed {{
        if(!in_array($name,[{allow}],true))throw new Error('Unknown immutable field');
        return $this->$name;
    }}
    public function __isset(string $name): bool {{return in_array($name,[{allow}],true);}}
    public function __set(string $name,mixed $value): void {{throw new Error('Immutable field');}}
    public function __unset(string $name): void {{throw new Error('Immutable field');}}
'''
p='app/services/PortalSqlOperationalStateRepository.php'
s=source[p]
s=rep(s,'''    public function __construct(public readonly string $reason) {
        parent::__construct('Operational SQL state: '.$reason);
    }
''','''    private string $reason;
    public function __construct(string $reason) {
        if(isset($this->reason))throw new Error('Immutable field');
        $this->reason=$reason;
        parent::__construct('Operational SQL state: '.$reason);
    }
'''+access(['reason']))
s=rep(s,'''    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly string $payload,
        public readonly int $mtime,
        public readonly int $copiedAt
    ) {}
''','''    private string $key;
    private string $kind;
    private string $payload;
    private int $mtime;
    private int $copiedAt;
    public function __construct(string $key,string $kind,string $payload,int $mtime,int $copiedAt) {
        if(isset($this->key))throw new Error('Immutable field');
        $this->key=$key;$this->kind=$kind;$this->payload=$payload;$this->mtime=$mtime;$this->copiedAt=$copiedAt;
    }
'''+access(['key','kind','payload','mtime','copiedAt']))
source[p]=s
p='app/services/PortalCacheRepository.php'
s=source[p]
s=rep(s,'''    private function __construct(public readonly string $key,public readonly string $kind,public readonly string $market,public readonly int $fetchedAt,public readonly string $payload) {}
''','''    private function __construct(private string $key,private string $kind,private string $market,private int $fetchedAt,private string $payload) {}
'''+access(['key','kind','market','fetchedAt','payload']))
source[p]=s
expected={'app/services/PortalSqlOperationalStateRepository.php':'9f5f853bc85f6a366439422bfc7dfdd631399e0d5f0d6e7dd0504b3d68fb3f11','app/services/PortalCacheRepository.php':'80483e70de9e1ad3979107aba8b12d530b4f41f9f24529ce5a74b79120b85ee1'}
for rel,s in source.items():
 if sha(s.encode('utf-8'))!=expected[rel]:raise ValueError('PHP 8.0 output mismatch')
for rel,s in source.items():
 p=root/rel; p.write_bytes(s.encode('utf-8'));subprocess.run(['php','-l',str(p)],check=True);print(sha(p.read_bytes()),rel)
