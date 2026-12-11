<?php
declare(strict_types=1);
require $argv[1].'/app/services/FilesystemInventory.php';
$root=$argv[2];$state=$root.'/app/modules/search-engine/runtime/state';$creators=$root.'/app/modules/search-engine/cache/creators';$suggestions=$root.'/app/modules/search-engine/cache/suggestions';$portal=$root.'/app/cache';
foreach([$state,$creators,$suggestions,$portal] as $d)mkdir($d,0700,true);
$h=str_repeat('a',64);
$files=[
 "$creators/creators-search-$h.json"=>'test',
 "$creators/creators-token-$h.json"=>'SYNTHETIC NEVER READ',
 "$creators/autocomplete-$h.json"=>'wrong directory',
 "$suggestions/autocomplete-$h.json"=>'test',
 "$portal/portal-writer-barrier.lock"=>'',
 "$portal/portal-refresh-it.lock.fair.json"=>'lock metadata',
 "$portal/portal-recovery-abc.gate"=>'gate',
 "$portal/portal-offers-v4-it.json"=>'snapshot',
 "$state/creators-budget.json"=>'budget',
 "$state/creators-browse-nodes.json"=>'node',
 "$state/creators-capabilities.json"=>'capability',
 "$state/unknown.json"=>'unknown',
 "$suggestions/.cleanup-state"=>'1'
];
foreach($files as $p=>$raw)file_put_contents($p,$raw);
$n=0;function ck($v,$label){global $n;if(!$v)throw new RuntimeException($label);$n++;}
$r=DF_FilesystemInventory::scan($root);
ck($r['complete']&&$r['files']===13,'complete inventory');
ck($r['categories']['ordinary_legacy_cache']['files']===2,'known cache namespace and directory');
ck($r['categories']['legacy_runtime_state']['files']===1,'state');
ck($r['categories']['legacy_discovery_state']['files']===2,'registry');
ck($r['categories']['coordination_protected']['files']===4,'lock, fair JSON, gate, cleanup marker');
ck($r['categories']['token_files_protected']['files']===1,'token');
ck($r['categories']['other_protected']['files']===3,'unknown/snapshot/wrong namespace');
ck($r['deletion_authorized']===false,'never authorizes deletion');
ck($r['bytes']===array_sum(array_map('strlen',$files)),'byte counts');
ck(!str_contains(json_encode($r),'SYNTHETIC')&&!str_contains(json_encode($r),$h),'no payloads or keys');
symlink("$portal/portal-offers-v4-it.json","$creators/creators-items-$h.json");
$r=DF_FilesystemInventory::scan($root);ck(!$r['complete']&&$r['categories']['unsafe_entries']['files']===1,'symlink refused');
unlink("$creators/creators-items-$h.json");
link("$portal/portal-offers-v4-it.json","$creators/creators-items-$h.json");
$r=DF_FilesystemInventory::scan($root);ck(!$r['complete']&&$r['categories']['unsafe_entries']['files']===2,'hardlinks refused');
unlink("$creators/creators-items-$h.json");
foreach($files as $p=>$raw)ck(file_get_contents($p)===$raw,'original unchanged');
echo "PASS $n filesystem inventory assertions\n";
