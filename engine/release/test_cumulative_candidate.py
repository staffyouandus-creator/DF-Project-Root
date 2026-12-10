#!/usr/bin/env python3
"""Synthetic test of cumulative candidate packaging; never a live release."""
import hashlib, pathlib, tempfile, zipfile
from build_cumulative_candidate import build, REQUIRED, SERVICES, ROUTES, sha, filehash

with tempfile.TemporaryDirectory() as d:
    root=pathlib.Path(d)
    source={p:b'<?php // synthetic fixture' for p in REQUIRED}
    source.update({'app/services/'+s:b'<?php // synthetic fixture' for s in SERVICES})
    source.update({r+'/index.php':b'<?php // synthetic fixture' for r in ROUTES})
    source['assets/css/site.css']=b'/* synthetic */'
    existing='app/services/PortalRuntimeDiagnostics.php'
    added='app/services/SqlDiagnosticCounter.php'
    target=dict(source);target[existing]=b'<?php // synthetic change';target[added]=b'<?php // synthetic new file'
    def archive(name,files):
        p=root/name
        with zipfile.ZipFile(p,'w',zipfile.ZIP_DEFLATED) as z:
            for k,v in files.items():z.writestr(k,v)
        return p
    old=archive('old.zip',source);new=archive('new.zip',target)
    def review(a,b,rows):
        return {'schema':1,'version':'3.7.11','baseline_sha256':filehash(a),'candidate_sha256':filehash(b),'changes':rows}
    rows=[{'path':existing,'before':sha(source[existing]),'after':sha(target[existing])},{'path':added,'before':None,'after':sha(target[added])}]
    report=build(old,new,review(old,new,rows),root/'out')
    assert report['rollback_exact_hash_roundtrip'] and not report['release_certified'] and not report['deployment_authorized']
    assert report['remove_on_rollback']==[added] and report['changed_files']==2
    for p in (root/'out').glob('*.zip'):
        with zipfile.ZipFile(p) as z:
            assert z.testzip() is None and all(i.create_system==0 and i.compress_type==zipfile.ZIP_DEFLATED for i in z.infolist())
            if 'PATCH-ROOT' in p.name: assert set(z.namelist())=={existing,added} and z.read(existing)==target[existing]
            else: assert z.namelist()==[existing] and z.read(existing)==source[existing]
    n=1
    def reject(a,b,manifest):
        global n
        output=root/f'bad-{n}'
        try:build(a,b,manifest,output)
        except (ValueError,zipfile.BadZipFile):
            assert not output.exists();n+=1
        else:raise AssertionError('Unsafe archive accepted')
    reject(old,new,review(old,new,rows[:1]))
    bad=dict(target);bad['app/config/admin.local.php']=b'<?php // fake secret'
    b=archive('private.zip',bad)
    reject(old,b,review(old,b,rows+[{'path':'app/config/admin.local.php','before':None,'after':sha(bad['app/config/admin.local.php'])}]))
    bad=dict(target);del bad['index.php']
    b=archive('incomplete.zip',bad);reject(old,b,review(old,b,rows))
    bad=dict(target);bad['../escape.php']=b'bad'
    b=archive('traversal.zip',bad);reject(old,b,review(old,b,rows))
    bad=dict(target);bad[existing.upper()]=b'bad'
    b=archive('collision.zip',bad);reject(old,b,review(old,b,rows))
    wrong=review(old,new,rows);wrong['candidate_sha256']='0'*64;reject(old,new,wrong)
    bad=dict(target);del bad['assets/css/site.css'];bad['assets/css/other.css']=b'/* other */'
    b=archive('deletion.zip',bad);reject(old,b,review(old,b,rows))
    bad=dict(target);bad['app/cache/private.json']=b'{}'
    b=archive('unexpected.zip',bad);reject(old,b,review(old,b,rows))
    print('PASS cumulative candidate ZIP and rollback round trip, plus',n-1,'unsafe-input refusals')
