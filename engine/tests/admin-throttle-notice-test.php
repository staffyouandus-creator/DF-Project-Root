<?php
declare(strict_types=1);
require $argv[1].'/app/modules/admin/AdminThrottleNotice.php';
$n=0;function ck($v,$label){global $n;if(!$v)throw new RuntimeException($label);$n++;}
$now=1800000000;
$r=DF_AdminThrottleNotice::describe('mfa',436,$now-30,$now,true);
ck($r['retry_after']===436,'Retry unchanged');
ck(str_contains($r['message'],'verifiche riuscite'),'Successful MFA may count');
ck(str_contains($r['message'],'scadrà durante'),'Pending expiry explained');
$r=DF_AdminThrottleNotice::describe('mfa',15,$now-30,$now,false);
ck(str_contains($r['message'],'270 secondi'),'Remaining pending lifetime');
$r=DF_AdminThrottleNotice::describe('mfa',270,$now-30,$now,false);
ck(str_contains($r['message'],'scadrà durante'),'Exact expiry boundary');
$r=DF_AdminThrottleNotice::describe('mfa',15,$now+1,$now,false);
ck(!str_contains($r['message'],'secondi. Dopo'),'Invalid future pending');
$r=DF_AdminThrottleNotice::describe('mfa',15,$now-300,$now,false);
ck(!str_contains($r['message'],'scade entro'),'Expired pending');
$r=DF_AdminThrottleNotice::describe('mfa_stepup',9,null,$now,false);
ck(str_contains($r['message'],'se è ancora valida'),'Conditional step-up session notice');
$r=DF_AdminThrottleNotice::describe('runtime_authority_transition',10,null,$now,true);
ck(str_contains($r['message'],'stato autorevole')&&str_contains($r['message'],'Mantieni la pausa'),'No blind retry');
ck($r['return']==='/admin/index.php?section=api-cache&dataset=real&runtime_maintenance=1','Fixed maintenance destination');
$r=DF_AdminThrottleNotice::describe('authority_transition',10,null,$now,false);
ck(!str_contains($r['message'],'Mantieni la pausa'),'No false pause claim');
$r=DF_AdminThrottleNotice::describe(['private-value'],null,null,$now,false);
ck(!str_contains(json_encode($r),'private-value')&&$r['return']==='/admin/index.php','Unknown action not echoed');
foreach([0,-1,86401] as $v)ck(DF_AdminThrottleNotice::describe('login',$v,null,$now,false)['retry_after']===null,'Invalid retry not emitted');
ck(DF_AdminThrottleNotice::describe('login',86400,null,$now,false)['retry_after']===86400,'Valid maximum retained');
echo "PASS $n throttle notice assertions\n";
