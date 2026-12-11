<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
/** Explicit, non-HTML editorial syntax. All text and attribute values are escaped. */
final class DF_EditorialMarkup {
    private static function e(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    public static function url(string $url,bool $image=false): bool {
        if(strlen($url)>2048||preg_match('~[\x00-\x20\x7f<>"\x27\\\\]~',$url)||preg_match('/%(?:00|0a|0d|5c)/i',$url))return false;
        if(str_starts_with($url,'/')&&!str_starts_with($url,'//')) {
            $path=(string)parse_url($url,PHP_URL_PATH);
            if($image)return (bool)preg_match('~^/(?:assets|blog/assets|search/assets)/[a-zA-Z0-9_./-]+\.(?:png|jpe?g|webp|gif|avif)$~iD',$path)&&!preg_match('~(?:^|/)\.\.?(/|$)~',$path);
            return true;
        }
        $p=parse_url($url);
        if(!is_array($p)||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass']))return false;
        return filter_var($url,FILTER_VALIDATE_URL)!==false;
    }
    private static function inline(string $s): string {
        $pattern='~\[df:(b|i|u)\]([^\r\n]*?)\[/df:\1\]|\[df:link\|([^\]\r\n|]+)\|([a-z,]*)\]([^\r\n]*?)\[/df:link\]~u';
        $n=preg_match_all($pattern,$s,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL);
        if(!$n)return self::e($s);
        $out='';$at=0;
        foreach($matches as $m){$raw=$m[0][0];$pos=$m[0][1];$out.=self::e(substr($s,$at,$pos-$at));$at=$pos+strlen($raw);
            if($m[1][0]!==null){$tag=['b'=>'strong','i'=>'em','u'=>'u'][$m[1][0]];$out.='<'.$tag.'>'.self::e($m[2][0]).'</'.$tag.'>';continue;}
            $url=$m[3][0];$flags=array_filter(explode(',',$m[4][0]));$label=$m[5][0];
            if(!self::url($url)||trim($label)===''||array_diff($flags,['new','nofollow','sponsored'])){$out.=self::e($raw);continue;}
            $rel=[];if(in_array('new',$flags,true))$rel=['noopener','noreferrer'];foreach(['nofollow','sponsored'] as $flag)if(in_array($flag,$flags,true))$rel[]=$flag;
            $out.='<a href="'.self::e($url).'"'.(in_array('new',$flags,true)?' target="_blank"':'').($rel?' rel="'.implode(' ',$rel).'"':'').'>'.self::e($label).'</a>';
        }
        return $out.self::e(substr($s,$at));
    }
    /** Legacy renderer is called without alteration when markup is absent. */
    public static function render(string $body,callable $legacy,bool $private=false): string {
        if(!str_contains($body,'[df:'))return $legacy($body);
        $blocks=preg_split('/\R{2,}/u',trim($body));if(!is_array($blocks))return $legacy($body);
        $out='';foreach($blocks as $block){$block=trim($block);if($block==='')continue;
            if(preg_match('~^\[df:img\|([^\]\r\n|]+)\|([^\]\r\n|]*)\]([^\r\n]*?)\[/df:img\]$~uD',$block,$m)&&self::url($m[1],true)&&trim($m[2])!==''){
                if($private&&!str_starts_with($m[1],'/')){$out.='<p>Immagine esterna: '.self::e($m[2]).' (visibile nel frontend)</p>';continue;}
                $out.='<figure class="dfg-inline-figure df-editorial-image"><img class="img-fluid" src="'.self::e($m[1]).'" alt="'.self::e($m[2]).'" loading="lazy" decoding="async" referrerpolicy="no-referrer">'.(trim($m[3])!==''?'<figcaption>'.self::e($m[3]).'</figcaption>':'').'</figure>';continue;
            }
            if(preg_match('~^\[df:(ul|ol)\]\R(.+?)\R\[/df:\1\]$~usD',$block,$m)){$items=preg_split('/\R/u',$m[2]);$out.='<'.$m[1].'>';foreach($items?:[] as $item)if(trim($item)!=='')$out.='<li>'.self::inline(trim($item)).'</li>';$out.='</'.$m[1].'>';continue;}
            if(!str_contains($block,'[df:')){$out.=$legacy($block);continue;}
            $out.='<p>'.nl2br(self::inline($block),false).'</p>';
        }return $out;
    }
}
