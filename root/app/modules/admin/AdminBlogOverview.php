<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Read-only metadata from the shipped editorial catalog. No bodies, writes, or CMS API. */
final class DF_AdminBlogOverview {
    public static function allows(array $m): bool {return DF_AdminSecurity::permits($m['role']??null,'blog.read');}
    public static function rows(): array {
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $dir=dirname(__DIR__).'/search-engine/content/';
        $published=require $dir.'all-guides.php';$translations=require $dir.'blog-translations.php';
        $rows=[];
        foreach($published as $slug=>$r){$langs=['it'];foreach(['en','de','es','fr'] as $l)if(isset($translations[$l][$slug]))$langs[]=$l;$rows[$slug]=['slug'=>$slug,'title'=>$r['title'],'category'=>(string)($r['category']??'Guide'),'date'=>$r['publishDate']??'','status'=>'published','langs'=>$langs];}
        $full=(static function(string $file): array {$dfEditorialIncludeFuture=true;return require $file;})($dir.'all-guides.php');
        $translations=(static function(string $file): array {$dfEditorialIncludeFuture=true;return require $file;})($dir.'blog-translations.php');
        foreach($full as $slug=>$r){if(isset($rows[$slug])){foreach(['en','de','es','fr'] as $l)if(isset($translations[$l][$slug])&&!in_array($l,$rows[$slug]['langs'],true)){$rows[$slug]['langs'][]=$l;$rows[$slug]['scheduled_langs'][$l]=$translations[$l][$slug]['translationDate']??'';}continue;}$date=$r['publishDate']??'';$langs=['it'];foreach(['en','de','es','fr'] as $l)if(isset($translations[$l][$slug]))$langs[]=$l;$rows[$slug]=['slug'=>$slug,'title'=>$r['title'],'category'=>(string)($r['category']??'Guide'),'date'=>$date,'status'=>($date!==''&&$date>DF_EditorialPublications::today())?'scheduled':'unknown','langs'=>$langs];}
        uasort($rows,static fn($a,$b)=>strcmp($b['date'],$a['date'])?:strcmp($a['slug'],$b['slug']));return array_values($rows);
    }
    /** Only catalog slugs, only still-unpublished articles; never a path or public override. */
    public static function preview(array $member,mixed $slug): array {
        if(!self::allows($member)||!is_string($slug)||!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug))throw new InvalidArgumentException();
        $scheduled=false;foreach(self::rows() as $r)if($r['slug']===$slug&&$r['status']==='scheduled'){$scheduled=true;break;}
        if(!$scheduled)throw new InvalidArgumentException();
        $dir=dirname(__DIR__).'/search-engine/content/';
        $catalog=(static function(string $file): array {$dfEditorialIncludeFuture=true;return require $file;})($dir.'all-guides.php');
        if(isset($catalog[$slug]))return $catalog[$slug];
        throw new InvalidArgumentException();
    }
    public static function options(array $rows): array {
        $categories=[];$months=[];$languages=[];foreach($rows as $r){foreach($r['langs'] as $l)$languages[$l]=strtoupper($l);$c=$r['category']??'';if($c!=='')$categories[$c]=$c;$d=substr($r['date'],0,7);if(preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D',$d))$months[$d]=substr($d,5,2).'/'.substr($d,0,4);}
        natcasesort($categories);krsort($months);return ['category'=>$categories,'month'=>$months,'lang'=>array_intersect_key(array_combine(['it','en','de','fr','es','nl','pl'],['IT','EN','DE','FR','ES','NL','PL']),$languages)];
    }
    public static function filters(array $q): array {
        $status=$q['status']??'';$search=$q['q']??'';$page=$q['page']??'1';$category=$q['category']??'';$lang=$q['lang']??'';$month=$q['month']??'';$sort=$q['sort']??'';
        if(!is_string($status)||!in_array($status,['','published','scheduled','unknown'],true)||!is_string($search)||strlen($search)>400||!preg_match('//u',$search)||!is_string($page)||!preg_match('/^[1-9][0-9]{0,3}$/D',$page)||!is_string($category)||strlen($category)>160||!preg_match('/^[^<>\x00-\x1f\x7f]*$/uD',$category)||!is_string($lang)||!in_array($lang,['','it','en','de','es','fr','nl','pl'],true)||!is_string($month)||($month!==''&&!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D',$month))||!is_string($sort)||!in_array($sort,['','date_asc','title_asc','title_desc'],true))throw new InvalidArgumentException();
        return ['status'=>$status,'q'=>trim($search),'category'=>$category,'lang'=>$lang,'month'=>$month,'sort'=>$sort,'page'=>(int)$page];
    }
    public static function matching(array $rows,array $f): array {
        $match=array_values(array_filter($rows,static fn($r)=>($f['status']===''||$r['status']===$f['status'])&&(($f['category']??'')===''||($r['category']??'')===$f['category'])&&(($f['lang']??'')===''||in_array($f['lang'],$r['langs'],true))&&(($f['month']??'')===''||substr($r['date'],0,7)===$f['month'])&&($f['q']===''||preg_match('~'.preg_quote($f['q'],'~').'~iu',$r['title'].' '.$r['slug'])===1)));
        $sort=$f['sort']??'';usort($match,static fn($x,$y)=>match($sort){'date_asc'=>strcmp($x['date'],$y['date']),'title_asc'=>strcasecmp($x['title'],$y['title']),'title_desc'=>strcasecmp($y['title'],$x['title']),default=>strcmp($y['date'],$x['date'])} ?: strcmp($x['slug'],$y['slug']));return $match;
    }
}
