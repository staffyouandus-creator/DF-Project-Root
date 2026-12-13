#!/usr/bin/env python3
"""Exact allowlist verifier for the v3.7.13 ROOT overlay."""
import hashlib,json,os,pathlib,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3713_DISPOSABLE')!='YES':raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
root=pathlib.Path(sys.argv[1]).resolve();baseline_path=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate' or not baseline_path.is_relative_to(temp):raise ValueError('Invalid disposable paths')
def inv(folder):
    out={}
    for p in sorted(folder.rglob('*')):
        if p.is_symlink():raise ValueError('Symlink')
        if p.is_dir():continue
        if not p.is_file():raise ValueError('Unexpected entry')
        out[p.relative_to(folder).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return out
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
before=json.loads(baseline_path.read_text(encoding='utf-8'));after=inv(root)
MODIFIED={
 'app/config/release-manifest.php',
 'app/modules/admin/AdminController.php',
 'app/config/ConfigLocator.php',
 'app/modules/search-engine/services/CreatorsCredentials.php',
 'app/modules/admin/AdminSettingsRenderer.php',
 'app/services/CreatorsVaultRepository.php',
}
ADDED={'app/services/ProductDetailQuery.php','api/v1/products/detail.php','app/services/CreatorsVaultKeyProvider.php'}
added=set(after)-set(before);removed=set(before)-set(after)
changed={p for p in set(before)&set(after) if before[p]!=after[p]}
BASELINE='4d46d2df39ad7386a05d37b69ec37fd49dadf78a361c19100f98ee8bb8c8293b'
if len(before)!=1519 or digest(before)!=BASELINE:raise ValueError('v3.7.12 baseline mismatch')
if len(after)!=1522 or sum(p.endswith('.php') for p in after)!=516:raise ValueError('v3.7.13 inventory mismatch')
if added!=ADDED or removed or changed!=MODIFIED:raise ValueError('ROOT delta outside exact allowlist')
manifest=(root/'app/config/release-manifest.php').read_text(encoding='utf-8')
admin=(root/'app/modules/admin/AdminController.php').read_text(encoding='utf-8')
if "'version'=>'3.7.13'" not in manifest or "'channel'=>'stable'" not in manifest:raise ValueError('Release version mismatch')
if "$m['version']==='3.7.13'&&$m['channel']==='stable'" not in admin:raise ValueError('Admin release gate mismatch')
for p in ADDED:
    source=(repo/'engine/src/Database/CreatorsVaultKeyProvider.php') if p=='app/services/CreatorsVaultKeyProvider.php' else (repo/'engine/patches/r17-read-api'/p)
    if not source.is_file() or after[p]!=hashlib.sha256(source.read_bytes()).hexdigest():
        raise ValueError('New release source differs from pinned patch: '+p)

# Product Detail generated an intermediate manifest before the Vault overlay.
# Publish the final, validated inventory before any later test can mutate ROOT.
work=root.parent
if baseline_path != work/'v3713-baseline.json':
    raise ValueError('Unexpected baseline manifest location')
if inv(work/'v3712-baseline') != before:
    raise ValueError('Reconstructed v3.7.12 baseline differs from pinned manifest')
final_report={
    'schema':1,'version':'3.7.13','baseline_version':'3.7.12',
    'baseline_sha256':digest(before),'candidate_sha256':digest(after),
    'baseline_files':len(before),'candidate_files':len(after),
    'php_files':sum(p.endswith('.php') for p in after),
    'modified':sorted(changed),'added':sorted(added),'removed':sorted(removed),
    'new_ddl':False,'public_page_templates_changed':False,
    'public_footer_version_aligned':True,'next_product_detail_lab_public':False,
    'production_deployed':False,'synthetic_only':True,'release_certified':False,
}
for name, data in (
    ('v3713-candidate-root.json',after),
    ('v3713-assembly.json',final_report),
):
    target=work/name
    temporary=work/(name+'.tmp')
    if target.is_symlink() or temporary.exists() or temporary.is_symlink():
        raise ValueError('Unsafe manifest output path')
    with temporary.open('x',encoding='utf-8') as stream:
        stream.write(json.dumps(data,sort_keys=True,indent=2)+'\n')
    temporary.replace(target)

print(f"PASS exact v3.7.13 ROOT delta: {len(changed)} modified, {len(added)} added, {len(removed)} removed, {len(before)-len(changed)} v3.7.12 files byte-identical; SHA256 {digest(after)}")
