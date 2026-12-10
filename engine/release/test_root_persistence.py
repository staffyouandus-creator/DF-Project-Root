#!/usr/bin/env python3
"""Synthetic archive test of local-only persistence inventory."""
import json,pathlib,tempfile,zipfile
from audit_root_persistence import inventory
with tempfile.TemporaryDirectory() as d:
    p=pathlib.Path(d)/'fixture.zip'
    with zipfile.ZipFile(p,'w') as z:
        for path,raw in {
            'app/bootstrap.php':'<?php',
            'app/modules/admin/AdminNewsletterOperational.php':'<?php\n// df_newsletter_subscribers\nfile_put_contents($path,$value);\n',
            'app/services/BrowseNodeRegistry.php':'<?php\nclass DF_BrowseNodeRegistry {}\n',
            'app/config/admin.local.php':'SECRET_PRIVATE_MARKER df_newsletter_audit',
            'app/modules/search-engine/cache/creators/creators-token-secret.json':'SECRET_TOKEN_MARKER',
            'app/services/creators.secrets.php':'SECRET_CONFIG_MARKER',
            'app/services/other.php':'<?php $pdo->beginTransaction();',
        }.items():z.writestr('site/'+path,raw)
    r=inventory(p);s=json.dumps(r)
    assert r['root_file_count']==7 and r['php_scanned']==4
    assert r['domains']['newsletter'][0]['reference_lines']==[2]
    assert r['domains']['newsletter'][0]['writer_indicators']['file_mutation']==[3]
    assert r['domains']['browse_nodes'][0]['reference_lines']==[2]
    assert r['php_with_writer_indicators']==2
    assert r['mutable_directory_counts']['app/modules/search-engine/cache']==1
    assert not any(v in s for v in ['SECRET_PRIVATE_MARKER','SECRET_TOKEN_MARKER','SECRET_CONFIG_MARKER','admin.local.php','creators-token-secret.json','creators.secrets.php','$path','$value'])
    assert not r['release_certified'] and not r['database_authority_verified'] and r['missing_required_sources']
    with zipfile.ZipFile(p,'a') as z:z.writestr('site/../escape.php','bad')
    try:inventory(p)
    except ValueError:pass
    else:raise AssertionError('unsafe path accepted')
    print('PASS local persistence triage, redaction and unsafe path refusal')
