<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=$argv[1]??throw new RuntimeException('Fixture root required');
$golden=json_decode(file_get_contents(__DIR__.'/r17-collection-golden.json'),true,32,JSON_THROW_ON_ERROR);
require $root.'/app/data/portal-taxonomy.php';
$models=[];$flags=JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR;
foreach($golden as $lang=>$row){
    $groups=[];foreach(df_portal_collection_groups() as $g){$links=[];foreach($g['links'] as $l)$links[]=['href'=>'/collezioni/'.rawurlencode((string)$l['slug']).'/','image'=>df_portal_collection_image((string)$l['slug']),'label'=>$l['label'],'description'=>$l['description']];$groups[]=['label'=>$g['label'],'intro'=>$g['slug']==='promozioni'?$row['promotions_intro']:$g['intro'],'links'=>$links];}
    if(count($groups)!==4||array_sum(array_map(static fn($g)=>count($g['links']),$groups))!==28||hash('sha256',json_encode($groups,$flags))!==$row['input_sha256'])throw new RuntimeException('Changed reference model '.$lang);
    $models[$lang]=['groups'=>$groups,'legacy_html_sha256'=>$row['legacy_html_sha256'],'input_sha256'=>$row['input_sha256']];
}
if(count($models)!==7)throw new RuntimeException('Missing locale');
echo json_encode($models,$flags);
