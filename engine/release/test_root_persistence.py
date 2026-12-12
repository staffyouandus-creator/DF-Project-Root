#!/usr/bin/env python3
"""Synthetic archive/directory test of local-only persistence inventory."""
import json,pathlib,tempfile,zipfile
from audit_root_persistence import inventory

fixture={
    'app/bootstrap.php':'<?php',
    'app/modules/admin/AdminNewsletterOperational.php':'<?php\n// df_newsletter_subscribers\nfile_put_contents($path,$value);\n',
    'app/services/BrowseNodeRegistry.php':'<?php\nclass DF_BrowseNodeRegistry {}\n',
    'app/config/admin.local.php':'SECRET_PRIVATE_MARKER df_newsletter_audit',
    'app/modules/search-engine/cache/creators/creators-token-secret.json':'SECRET_TOKEN_MARKER',
    'app/services/creators.secrets.php':'SECRET_CONFIG_MARKER',
    'app/services/other.php':'<?php $pdo->beginTransaction();',
}
def verify(r,source_kind):
    s=json.dumps(r)
    assert r['root_file_count']==7 and r['php_scanned']==4
    assert r['domains']['newsletter'][0]['reference_lines']==[2]
    assert r['domains']['newsletter'][0]['writer_indicators']['file_mutation']==[3]
    assert r['domains']['browse_nodes'][0]['reference_lines']==[2]
    assert r['php_with_writer_indicators']==2
    assert r['writer_indicator_line_counts']['file_mutation']==1
    assert r['writer_indicator_line_counts']['sql_transaction']==1
    assert r['mutable_directory_counts']['app/modules/search-engine/cache']==1
    assert r['source_kind']==source_kind
    assert not r['read_private_config_files']
    assert not any(v in s for v in ['SECRET_PRIVATE_MARKER','SECRET_TOKEN_MARKER','SECRET_CONFIG_MARKER',
                                    'admin.local.php','creators-token-secret.json','creators.secrets.php','$path','$value'])
    assert not r['release_certified'] and not r['database_authority_verified'] and not r['writer_coverage_verified']
    assert r['missing_required_sources']

with tempfile.TemporaryDirectory() as d:
    base=pathlib.Path(d)
    root=base/'root'
    root.mkdir()
    for path,raw in fixture.items():
        p=root/path
        p.parent.mkdir(parents=True,exist_ok=True)
        p.write_text(raw,encoding='utf-8')
    verify(inventory(root),'directory')

    archive=base/'fixture.zip'
    with zipfile.ZipFile(archive,'w') as z:
        for path,raw in fixture.items():
            z.writestr('site/'+path,raw)
    verify(inventory(archive),'zip')
    with zipfile.ZipFile(archive,'a') as z:
        z.writestr('site/../escape.php','bad')
    try:
        inventory(archive)
    except ValueError:
        pass
    else:
        raise AssertionError('unsafe path accepted')
    print('PASS directory/ZIP triage, redaction, writer indicators and unsafe path refusal')
