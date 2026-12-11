<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
require_once dirname(__DIR__,2).'/seo/SeoMetadataOverrides.php';
/** Release audit, not a crawler. No runtime state, credentials or public writes. */
final class DF_AdminSeoInventory {
    public const GROUPS=['portal'=>'Portale','search'=>'Search','compare'=>'Compare','blog'=>'Blog','hub'=>'Hub'];
    public const LANGS=['it','en','de','fr','es','nl','pl'];
    public static function allows(array $m,string $action='read'): bool {return in_array($action,['read','edit'],true)&&DF_AdminSecurity::permits($m['role']??null,'seo.'.$action);}
    public static function group(string $url): string {
        $path=(string)parse_url($url,PHP_URL_PATH);
        foreach(['search','compare','blog','hub','lang'] as $g)if(str_starts_with($path,'/'.$g.'/'))return $g==='lang'?'hub':$g;
        return 'portal';
    }
    public static function snapshot(): array {
        $s=json_decode((string)file_get_contents(__DIR__.'/seo-release-snapshot.json'),true,512,JSON_THROW_ON_ERROR);
        if(($s['source']??null)!=='local-release-http'||!is_array($s['rows']??null))throw new RuntimeException('Snapshot non valido');
        return $s;
    }
    /** Combine release audit with the current published catalog. New rows are not HTTP-tested. */
    public static function current(): array {
        $s=self::snapshot();$dir=dirname(__DIR__).'/search-engine/content/';if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $guides=require $dir.'all-guides.php';$translated=require $dir.'blog-translations.php';
        $s=self::withBlog($s,$guides,$translated);
        try{$s['metadata_authority']=DF_SeoMetadataOverrides::authority();$overrides=DF_SeoMetadataOverrides::read(DF_SeoMetadataOverrides::directory());$s['metadata_available']=true;}
        catch(Throwable $e){$overrides=[];$s['metadata_available']=false;$s['metadata_authority']='unavailable';}
        foreach($s['rows'] as &$r){$entry=$overrides[$r['url']]??null;if($entry!==null){$r['title']=$entry['values']['title'];$r['description']=$entry['values']['description'];$r['override_revision']=$entry['revision'];$r['override_at']=$entry['at'];}}unset($r);
        return $s;
    }
    public static function withBlog(array $s,array $guides,array $translated): array {
        $base='https://dealfinder.altervista.org/blog/';$catalog=[];
        foreach($guides as $slug=>$article){$primary=$base.'?article='.rawurlencode($slug);$alts=['it'=>$primary];foreach(['en','de','es','fr'] as $l)if(isset($translated[$l][$slug]))$alts[$l]=$primary.'&lang='.$l;
            foreach($alts as $l=>$url){$edition=$l==='it'?$article:$translated[$l][$slug];$title=(!empty($edition['seo_title'])?$edition['seo_title']:$edition['title']).($l==='it'?' · DealFinder Tool':' · DealFinder');$desc=!empty($edition['seo_description'])?$edition['seo_description']:$edition['summary'];$catalog[$url]=['title'=>$title,'description'=>$desc,'lang'=>$l,'alternates'=>$alts+['x-default'=>$primary]];}
        }
        foreach(['it','en','de','es','fr'] as $l){$count=$l==='it'?count($guides):count(array_intersect_key($translated[$l]??[],$guides));for($i=2;$i<=(int)ceil($count/9);$i++){$url=$base.($l==='it'?'?page='.$i:'?lang='.$l.'&page='.$i);$catalog[$url]=['title'=>'Blog · Pagina '.$i,'description'=>'','lang'=>$l,'alternates'=>[]];}}
        $seen=[];foreach($s['rows'] as $id=>&$r){$url=$r['url'];$seen[$url]=true;if(str_starts_with($url,$base.'?article=')||preg_match('~^'.preg_quote($base,'~').'\?(?:lang=[a-z]{2}&)?page=~',$url)){if(!isset($catalog[$url])){$r['not_in_catalog']=true;continue;}if(str_contains($url,'article=')){$v=$catalog[$url];if($r['title']!==$v['title']||$r['description']!==$v['description']){$r['title']=$v['title'];$r['description']=$v['description'];$r['metadata_changed']=true;}}}}unset($r);
        foreach($catalog as $url=>$v){if(isset($seen[$url]))continue;$s['rows']['b'.substr(hash('sha256',$url),0,24)]=$v+['url'=>$url,'status'=>null,'canonical'=>[$url],'robots'=>[],'errors'=>[],'pending_audit'=>true];}
        return $s;
    }
    public static function state(array $r): string {return !empty($r['pending_audit'])||!empty($r['not_in_catalog'])?'pending':($r['errors']?'issue':'ok');}
    public static function editable(array $r): bool {return empty($r['not_in_catalog'])&&DF_SeoMetadataOverrides::validUrl($r['url'])&&($r['status']===200||!empty($r['pending_audit']))&&!array_filter($r['robots'],static fn($v)=>stripos($v,'noindex')!==false);}
    public static function mayWrite(array $m,array $proof,array $config,int $now,bool $editorial=false): bool {
        return DF_AdminSecurity::operationalMode($config['mode']??null)&&(($config['mode']??null)!=='permanent'||DF_AdminSecurity::permanentReady($config))&&DF_AdminSecurity::mfaPolicy($config)==='required'&&self::allows($m,'read')&&self::allows($m,'edit')&&($proof['factor']??null)==='totp'&&DF_AdminSecurity::accessDeadline($config)>$now&&DF_AdminSecurity::fresh($proof,$now,(int)($m['id']??0));
    }
    public static function articleUrl(string $url): bool {return self::group($url)==='blog'&&preg_match('~^https://dealfinder\.altervista\.org/blog/\?article=[a-z0-9-]+(?:&lang=(?:en|de|es|fr))?$~D',$url)===1;}
    public static function filters(array $raw): array {
        $f=[];foreach(['group'=>array_keys(self::GROUPS),'lang'=>self::LANGS,'status'=>['ok','issue','pending'],'sort'=>['clicks','impressions','ctr','position']] as $k=>$values){$v=$raw[$k]??'';if(!is_string($v)||($v!==''&&!in_array($v,$values,true)))throw new InvalidArgumentException();$f[$k]=$v;}
        $q=$raw['q']??'';if(!is_string($q)||strlen($q)>400||!preg_match('//u',$q))throw new InvalidArgumentException();$f['q']=trim($q);
        $p=$raw['page']??'1';if(!is_string($p)||!preg_match('/^[1-9][0-9]{0,3}$/D',$p))throw new InvalidArgumentException();$f['page']=(int)$p;
        return $f;
    }
    public static function matching(array $rows,array $f): array {
        return array_filter($rows,static function(array $r)use($f):bool {
            if($f['group']!==''&&self::group($r['url'])!==$f['group'])return false;
            if($f['lang']!==''&&$r['lang']!==$f['lang'])return false;
            if($f['status']!==''&&self::state($r)!==$f['status'])return false;
            return $f['q']===''||preg_match('~'.preg_quote($f['q'],'~').'~iu',$r['title'].' '.$r['description'].' '.$r['url'])===1;
        });
    }
    public static function detail(array $rows,mixed $id): array {
        if(!is_string($id)||!preg_match('/^(?:0|[1-9][0-9]{0,4}|b[a-f0-9]{24})$/D',$id)||!isset($rows[$id]))throw new InvalidArgumentException();return $rows[$id];
    }
    public static function preview(array $rows,array $raw): array {
        $r=self::detail($rows,$raw['id']??null);$out=[];
        foreach(['title'=>120,'description'=>320] as $k=>$max){$v=$raw[$k]??null;if(!is_string($v)||strlen($v)>$max*4||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max||trim($v)===''||preg_match('/[<>\x00-\x1f\x7f]/u',$v))throw new InvalidArgumentException();$out[$k]=trim($v);}
        return ['row'=>$r,'values'=>$out];
    }
}
