#!/usr/bin/env python3
"""Apply the v3.7.13 read-only Product Detail overlay to an exact v3.7.12 ROOT."""
import hashlib,json,os,pathlib,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3713_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
root=pathlib.Path(sys.argv[1]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate' or not root.is_dir():
    raise ValueError('Invalid disposable ROOT')
def inventory(folder):
    rows={}
    for path in sorted(folder.rglob('*')):
        if path.is_symlink():raise ValueError('ROOT symlink rejected')
        if path.is_dir():continue
        if not path.is_file():raise ValueError('Unexpected ROOT entry')
        rows[path.relative_to(folder).as_posix()]=hashlib.sha256(path.read_bytes()).hexdigest()
    return rows
def digest(rows):
    return hashlib.sha256(''.join(f'{value}  {path}\n' for path,value in sorted(rows.items())).encode()).hexdigest()
def git_blob(raw):
    return hashlib.sha1(b'blob '+str(len(raw)).encode()+b'\0'+raw).hexdigest()
before=inventory(root)
BASELINE='4d46d2df39ad7386a05d37b69ec37fd49dadf78a361c19100f98ee8bb8c8293b'
if len(before)!=1519 or digest(before)!=BASELINE or sum(p.endswith('.php') for p in before)!=513:
    raise ValueError('The exact installed v3.7.12 ROOT baseline does not match')
modified={
 'app/config/release-manifest.php':'f54cf3c0669c0fc3afc22bd84af25b4e66755960076b4b043b0a08f47c36494e',
 'app/modules/admin/AdminController.php':'135ec6980edd74181d32f88efa67b974794f7cc7186ccd1f8472144944a50825',
}
added={
 'app/services/ProductDetailQuery.php':('engine/patches/r17-read-api/app/services/ProductDetailQuery.php','0d88e48590bd04c8c39d5eea8b5904e769246adb'),
 'api/v1/products/detail.php':('engine/patches/r17-read-api/api/v1/products/detail.php','22cd2241d3c7e8030cf3ed345058993038ea5e1c'),
}
for path,expected in modified.items():
    if before.get(path)!=expected:raise ValueError('Modified source baseline mismatch: '+path)
for path in added:
    if path in before or (root/path).exists() or (root/path).is_symlink():raise ValueError('New API path already exists: '+path)
manifest_path=root/'app/config/release-manifest.php'
manifest=manifest_path.read_text(encoding='utf-8')
old="'version'=>'3.7.12'"
if manifest.count(old)!=1 or "'channel'=>'stable'" not in manifest:raise ValueError('Release manifest anchor mismatch')
manifest_path.write_text(manifest.replace(old,"'version'=>'3.7.13'",1),encoding='utf-8')
admin_path=root/'app/modules/admin/AdminController.php'
admin=admin_path.read_text(encoding='utf-8')
old_gate="$m['version']==='3.7.12'&&$m['channel']==='stable'"
if admin.count(old_gate)!=1:raise ValueError('Admin release gate anchor mismatch')
admin_path.write_text(admin.replace(old_gate,"$m['version']==='3.7.13'&&$m['channel']==='stable'",1),encoding='utf-8')
for dest,(source,expected_blob) in added.items():
    raw=(repo/source).read_bytes()
    if git_blob(raw)!=expected_blob:raise ValueError('Pinned Product Detail source blob mismatch: '+source)
    target=root/dest;target.parent.mkdir(parents=True,exist_ok=True);target.write_bytes(raw)
after=inventory(root)
changed=sorted(p for p in before if before[p]!=after.get(p))
new=sorted(set(after)-set(before))
if changed!=sorted(modified) or new!=sorted(added) or len(after)!=1521 or sum(p.endswith('.php') for p in after)!=515:
    raise ValueError('Unexpected v3.7.13 ROOT delta')
work=root.parent
(work/'v3713-baseline.json').write_text(json.dumps(before,sort_keys=True,indent=2)+'\n',encoding='utf-8')
(work/'v3713-candidate-root.json').write_text(json.dumps(after,sort_keys=True,indent=2)+'\n',encoding='utf-8')
report={'schema':1,'version':'3.7.13','baseline_version':'3.7.12','baseline_sha256':digest(before),'candidate_sha256':digest(after),'baseline_files':len(before),'candidate_files':len(after),'php_files':515,'modified':changed,'added':new,'removed':[],'new_ddl':False,'public_page_templates_changed':False,'public_footer_version_aligned':True,'next_product_detail_lab_public':False,'production_deployed':False}
(work/'v3713-assembly.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report))
