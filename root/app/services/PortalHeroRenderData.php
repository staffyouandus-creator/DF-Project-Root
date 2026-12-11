<?php
declare(strict_types=1);

// Internal HERO presentation contracts, v1. Unescaped values: escape at rendering.
// These adapters do not select products, shuffle, refresh snapshots or emit HTML.
require_once __DIR__.'/PortalHeroPresentationData.php';

/** @return array{compact:string,wide:string} */
function df_portal_hero_slide_media_data(array $slide): array {
    $compact=(string)($slide['compact']??'');
    $wide=(string)($slide['wide']??$compact);
    $id=(string)$slide['id'];
    if(DF_Personalization::visualValue('slide','image',$id)!=='default'){
        $compact=DF_Personalization::visualImage('slide',$compact,$id);$wide=$compact;
    }
    return ['compact'=>$compact,'wide'=>$wide];
}

/** @return array{id:string,href:string,compact:string,wide:string} */
function df_portal_hero_slide_data(array $slide,string $market,string $lang): array {
    $media=df_portal_hero_slide_media_data($slide);
    $id=(string)$slide['id'];
    $href=str_replace('market=IT','market='.$market,(string)($slide['href']??'/search/'));
    if(($slide['id']??'')==='black-friday')$href='/offerte/?market='.rawurlencode($market);
    elseif(!empty($slide['custom']))$href=DF_HeroCampaigns::href($slide,$market);
    else $href=DF_Personalization::linkOverride($lang,(string)($slide['id']??''),'href',$href,$market);
    return ['id'=>$id,'href'=>$href]+$media;
}

/** @return array{id:string,class_id:string,href:string,tile:array} */
function df_portal_hero_tile_data(array $tile,int $index,string $market,string $lang,string $view): array {
    $class=(string)($tile['id']??'tile-'.$index);$id=(string)($tile['id']??'');
    $targets=DF_Personalization::TILE_ROUTES;
    $href=isset($targets[$id])?$targets[$id].'?market='.rawurlencode($market):str_replace('market=IT','market='.$market,(string)($tile['href']??'#'));
    if($view==='home'){
        foreach(['heading','description','button'] as $k){$v=DF_Personalization::tileOverride($id,$lang,$k);if($v!==null)$tile[$k]=$v;}
        $href=DF_Personalization::linkOverride($lang,'europe',DF_Personalization::tileKey($id,'href'),$href,$market);
    }
    if(!empty($tile['custom']))$href=DF_HeroCampaigns::href($tile,$market);
    return ['id'=>$id,'class_id'=>$class,'href'=>$href,'tile'=>$tile];
}

/** @return array{heading:string,brand:string,cta:string,open_product:string,custom_heading:?string} */
function df_portal_hero_top_data(string $lang,string $id,string $view): array {
    [$heading,$brand,$cta,$open]=df_portal_hero_top_labels($lang);
    $custom=$view==='home'?DF_Personalization::tileOverride($id,$lang,'heading'):null;
    $cta=($view==='home'?DF_Personalization::tileOverride($id,$lang,'button'):null)??$cta;
    return ['heading'=>$heading,'brand'=>$brand,'cta'=>$cta,'open_product'=>$open,'custom_heading'=>$custom];
}

/**
 * Already-selected product only; not a new verification or public API.
 * @return array{rank:int,href:string,image:string,aria_label:string,metric:array{price:string,discount:string,text:string}}
 */
function df_portal_hero_mini_product_data(array $pick,int $rank,string $mode,?string $openProduct=null): array {
    $metric=df_portal_hero04_metric($pick,$mode);
    $title=(string)($pick['title']??'');
    return ['rank'=>$rank+1,'href'=>(string)$pick['url'],'image'=>(string)$pick['image'],
        'aria_label'=>$openProduct===null?$title.' · '.$metric['text']:$openProduct.$title,'metric'=>$metric];
}

/** Resolve known tiles in the input order; caller retains the original two-item gate. */
function df_portal_hero03_pair_data(array $pair): array {
    $selected=[];foreach($pair as $id)foreach(DF_Personalization::hero03Tiles() as $tile)if(($tile['id']??'')===$id){$selected[]=$tile;break;}
    return $selected;
}

/** @return array{id:string,heading:string,cta:string,href:string,image:string} */
function df_portal_hero03_mini_data(array $tile,string $lang,string $market): array {
    $id=$tile['id'];
    $heading=DF_Personalization::tileOverride($id,$lang,'heading')??df_portal_catalog_text(df_portal_editorial_t((string)$tile['heading'],$lang),$lang);
    $cta=DF_Personalization::tileOverride($id,$lang,'button')??df_portal_catalog_text(df_portal_editorial_t((string)$tile['button'],$lang),$lang);
    $href=DF_Personalization::linkOverride($lang,'europe',DF_Personalization::tileKey($id,'href'),str_replace('{market}',rawurlencode($market),DF_Personalization::tileDefaultLink($tile)),$market);
    return ['id'=>$id,'heading'=>$heading,'cta'=>$cta,'href'=>$href,'image'=>DF_Personalization::visualImage('tile_'.($tile['id']??''),(string)$tile['image'])];
}

/** @return array{heading:string,cta:string,href:string,promotion_id:string,image:string} */
function df_portal_hero04_products_data(array $selection,string $lang,string $market): array {
    return ['heading'=>(string)$selection['title'],
        'cta'=>DF_Personalization::hero04Text('hero04_products_cta',$lang,DF_Personalization::hero04ProductsCta($lang)),
        'href'=>(string)($selection['href']??'/categorie/?market='.rawurlencode($market)),
        'promotion_id'=>(string)($selection['id']??'hero04-products'),'image'=>(string)($selection['image']??'')];
}

/** @return array{banner:array,href:string,visual_id:string,kitchen:bool,image:string,alt:string} */
function df_portal_hero_bottom_banner_data(array $banner,string $baseId,string $variant,string $lang,string $market): array {
    $kitchen=$baseId==='guides'&&$variant==='kitchen';
    if($kitchen)$banner=DF_Personalization::hero04Kitchen($lang,$market);
    $href=str_replace('market=IT','market='.$market,(string)($banner['href']??'#'));
    if(!$kitchen)$href=DF_Personalization::bannerLink($banner,$lang,$href,$market);
    $visualId=$kitchen?'hero04-kitchen':$baseId;
    return ['banner'=>$banner,'href'=>$href,'visual_id'=>$visualId,'kitchen'=>$kitchen,
        'image'=>DF_Personalization::visualImage($visualId,(string)$banner['image']),
        'alt'=>DF_Personalization::visualValue($visualId,'image')==='default'?(string)($banner['alt']??''):''];
}
