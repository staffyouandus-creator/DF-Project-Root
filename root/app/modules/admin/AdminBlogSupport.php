<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Pure editorial validation shared by real drafts and the editor. */
final class DF_AdminBlogSupport {
    public const LANGS=['it','en','de','fr','es','nl','pl'];
    public static function allows(array $m,string $action): bool {return in_array($action,['read','edit','publish'],true)&&DF_AdminSecurity::permits($m['role']??null,'blog.'.$action);}
    public static function lang(mixed $v): string {if(!is_string($v)||!in_array($v,self::LANGS,true))throw new InvalidArgumentException();return $v;}
    public static function slug(mixed $v): string {if(!is_string($v)||strlen($v)>80||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$v))throw new InvalidArgumentException();return $v;}
    private static function text(mixed $v,int $max,bool $required=true): string {if(!is_string($v)||strlen($v)>$max*4||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)||($required&&trim($v)===''))throw new InvalidArgumentException();return trim($v);}
    public static function normalize(mixed $raw): array {
        if(!is_array($raw)||array_diff(array_keys($raw),['slug','lang','title','summary','body','seo_title','seo_description']))throw new InvalidArgumentException();
        $slug=self::slug($raw['slug']??null);$lang=self::lang($raw['lang']??null);
        return ['slug'=>$slug,'lang'=>$lang,'title'=>self::text($raw['title']??null,160),'summary'=>self::text($raw['summary']??null,300),'body'=>self::text($raw['body']??null,12000),'seo_title'=>self::text($raw['seo_title']??null,70,false),'seo_description'=>self::text($raw['seo_description']??null,160,false),'status'=>'draft'];
    }
}
