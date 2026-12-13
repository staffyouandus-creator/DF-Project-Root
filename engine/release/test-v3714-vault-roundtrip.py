#!/usr/bin/env python3
"""Exercise encrypted credentials through the actual v3.7.13 runtime factory.
Only the original disposable Vault isolation test is extended; no live data."""
import os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3714_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
root=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Unexpected fixture')
base=pathlib.Path(__file__).with_name('test-v3713-creators-vault-key-isolation.php').read_text(encoding='utf-8')
anchor="    $passed = true;\n"
addition=r'''    // Existing test deliberately switched an empty fixture to MySQL. Reset
    // only this synthetic singleton, then rehearse the real import/activation.
    $pdo->exec("UPDATE df_creators_vault_schema SET authority='file',authority_revision=0 WHERE singleton_id=1");
    resetCreatorsVaultRuntime();
    $derived=hash_hkdf('sha256',hex2bin($masterHex),32,'DealFinder Creators Vault v1');
    $repo=new DF_CreatorsVaultRepository($pdo,$derived,static fn(string $action,int $actor):bool=>$actor===1);
    $fakeId='SYNTHETIC_SQL_ID_'.bin2hex(random_bytes(8));
    $fakeSecret='SYNTHETIC_SQL_SECRET_'.bin2hex(random_bytes(16));
    $fakeDe='SYNTHETIC_DE_SECRET_'.bin2hex(random_bytes(16));
    $map=array_fill_keys(['IT','DE','FR','ES','UK','NL','PL'],'default');$map['DE']='de';
    $repo->importInitialSet(['default'=>['credential_version'=>'3.2','client_id'=>$fakeId,'client_secret'=>$fakeSecret],'de'=>['credential_version'=>'3.3','client_id'=>$fakeId,'client_secret'=>$fakeDe]],$map,1);
    $state=$repo->authorityStatus();
    check($state['authority']==='file','Import must not activate authority');
    $legacy=DF_CreatorsCredentials::load($searchConfig);
    check(($legacy['source']??'')==='private_file','Imported inactive vault must preserve file authority');
    $activeState=$repo->activateAuthority($state['revision'],1);
    check($activeState['authority']==='mysql','Real repository activation');
    resetCreatorsVaultRuntime();
    $value=DF_CreatorsCredentials::load($searchConfig);
    check(($value['source']??'')==='mysql_vault'&&hash_equals($fakeSecret,(string)$value['client_secret'])&&hash_equals($fakeId,(string)$value['client_id']),'Runtime default profile roundtrip');
    $value=DF_CreatorsCredentials::loadForMarketplace($searchConfig,'DE');
    check(($value['source']??'')==='mysql_vault'&&hash_equals($fakeDe,(string)$value['client_secret'])&&$value['credential_version']==='3.3','Runtime marketplace profile roundtrip');
    $count=$pdo->prepare('SELECT COUNT(*) FROM df_creators_vault_profiles WHERE LOCATE(?,client_secret_cipher)>0 OR LOCATE(?,client_id_cipher)>0');
    $count->execute([$fakeSecret,$fakeId]);check((int)$count->fetchColumn()===0,'No plaintext in live profile ciphertext');$count->closeCursor();
    $profile=$repo->profileStatus('default');
    $newSecret='SYNTHETIC_SQL_ROTATED_'.bin2hex(random_bytes(16));
    $repo->saveProfile('default','3.2',null,$newSecret,$profile['revision'],1);
    resetCreatorsVaultRuntime();
    $value=DF_CreatorsCredentials::load($searchConfig);
    check(hash_equals($newSecret,(string)$value['client_secret']),'Runtime reads latest SQL generation');
    $stale=false;
    try{$repo->saveProfile('default','3.2',null,$fakeSecret,$profile['revision'],1);}catch(Throwable){$stale=true;}
    check($stale,'Stale profile revision denied');
    $rollbackDenied=false;
    try{$repo->restoreFileAuthority($activeState['revision'],1,true);}catch(Throwable){$rollbackDenied=true;}
    check($rollbackDenied,'Rollback after credential change denied');
    unlink($keyPath);writePrivateArray($keyPath,['key_hex'=>bin2hex(random_bytes(32))]);resetCreatorsVaultRuntime();
    $wrong=DF_CreatorsCredentials::load($searchConfig);
    check(($wrong['source']??'')!=='private_file'&&($wrong['client_secret']??'')==='','Wrong dedicated key fails closed');
    writePrivateArray($keyPath,['key_hex'=>$masterHex]);resetCreatorsVaultRuntime();
    check(hash_equals($newSecret,(string)DF_CreatorsCredentials::load($searchConfig)['client_secret']),'Correct dedicated key restores access');
    echo "PASS 11 actual Creators Vault encrypted factory roundtrip assertions\n";
'''
if base.count(anchor)!=1:raise RuntimeError('Vault test anchor mismatch')
# Keep original __DIR__ semantics by using a generated file in engine/release
# in the disposable checkout only; this generated file is never published.
runner=pathlib.Path(__file__).with_name('.generated-v3714-vault-roundtrip.php')
if runner.exists():raise RuntimeError('Unexpected generated fixture')
try:
    runner.write_text(base.replace(anchor,addition+anchor,1),encoding='utf-8')
    subprocess.run(['php','-l',str(runner)],check=True)
    subprocess.run(['php','-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail,exec,shell_exec,system,passthru,popen,proc_open',str(runner),str(root)],check=True)
finally:
    runner.unlink(missing_ok=True)
