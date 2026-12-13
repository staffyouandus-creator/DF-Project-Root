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
    assert {row['path'] for row in r['writer_files']}=={
        'app/modules/admin/AdminNewsletterOperational.php','app/services/other.php'}
    assert r['writer_files_without_domain']==['app/services/other.php']
    assert len(r['writer_files'])==r['php_with_writer_indicators']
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

# Previously omitted public entrypoints and known immutable configuration classes.
extended={
    'app/bootstrap.php':'<?php',
    'app/config/HeroCampaigns.php':'<?php\nclass DF_HeroCampaigns { /* code */ }\nfile_put_contents($target,$payload);',
    'app/config/Personalization.php':'<?php\nclass DF_Personalization {}\nfopen($target,"r");',
    'tools/newsletter.php':'<?php\nDF_Newsletter::subscribe($pdo,$email);',
    'forward/index.php':'<?php\nfopen($target,"r");',
    'hero-media.php':'<?php\nfopen($target,"r");',
    'app/services/CreatorsVaultRepository.php':'<?php\nclass DF_CreatorsVaultRepository {}\n$pdo->beginTransaction();',
    'app/config/hero.local.php':'SECRET_PRIVATE_MARKER file_put_contents($target,$payload);',
    'app/config/unreviewed.php':'SECRET_UNREVIEWED_MARKER file_put_contents($target,$payload);',
}
def verify_extended(r):
    assert r['root_file_count']==9 and r['php_scanned']==7
    paths={x['path']:x for x in r['writer_files']}
    assert set(paths)=={'app/config/HeroCampaigns.php','app/config/Personalization.php',
        'forward/index.php','hero-media.php','app/services/CreatorsVaultRepository.php'}
    assert 'hero_campaigns' in paths['app/config/HeroCampaigns.php']['domains']
    assert 'cms_settings' in paths['app/config/Personalization.php']['domains']
    assert 'creators_vault' in paths['app/services/CreatorsVaultRepository.php']['domains']
    assert r['writer_files_without_domain']==['forward/index.php','hero-media.php']
    assert r['domain_file_counts']['newsletter']==1
    assert r['php_with_writer_indicators']==len(paths)==5
    assert r['writer_indicator_line_counts']=={'file_mutation':1,'file_open':3,'sql_transaction':1}
    encoded=json.dumps(r)
    assert not any(v in encoded for v in ['SECRET_PRIVATE_MARKER','SECRET_UNREVIEWED_MARKER',
        'hero.local.php','unreviewed.php','$payload','$target'])
    assert not r['database_authority_verified'] and not r['writer_coverage_verified']

with tempfile.TemporaryDirectory() as d:
    base=pathlib.Path(d)
    root=base/'root'
    for path,raw in extended.items():
        p=root/path
        p.parent.mkdir(parents=True,exist_ok=True)
        p.write_text(raw,encoding='utf-8')
    verify_extended(inventory(root))
    with zipfile.ZipFile(base/'extended.zip','w') as z:
        for path,raw in extended.items():
            z.writestr(path,raw)
    verify_extended(inventory(base/'extended.zip'))
print('PASS complete per-file writer inventory, orphan visibility, public entrypoints, reviewed config classes and redaction')
