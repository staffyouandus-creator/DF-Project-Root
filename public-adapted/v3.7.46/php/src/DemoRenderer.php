<?php declare(strict_types=1);
namespace ExampleKit;
final class DemoRenderer {
    public function __construct(private AssetCatalog $assets,private Locale $locale,private ContentCatalog $content){}
    private static function escape(string $v):string{return AssetCatalog::escape($v);}
    private function copy(array $record):string {
        $html='<h1>'.self::escape($record['title']).'</h1><p>'.self::escape($record['summary']).'</p>';
        foreach($record['sections'] as $p)$html.='<p>'.self::escape($p).'</p>';
        return $html;
    }
    public function document(string $locale,string $view, array $listings=[]):string {
        $l=$this->locale->resolve($locale);$t=fn(string $k)=>self::escape($this->locale->label($l,$k));$body='';
        if($view==='home'||$view==='guide')$body=$this->copy($this->content->page($view,$l));
        elseif($view==='listing'||$view==='comparison'){
            $body='<h1>'.$t($view).'</h1>';
            if(!$listings)$body.='<p>'.$t('empty').'</p>';
            else{$body.='<ul>';foreach($listings as $row){if(!is_string($row['name']??null)||!is_string($row['category']??null))continue;$body.='<li>'.self::escape($row['name']).' <small>'.self::escape($row['category']).'</small></li>';}$body.='</ul>';}
        }else $body='<h1>'.$t('missing').'</h1><p>'.$t('missing_hint').'</p>';
        $title=$t('demo');return '<!doctype html><html lang="'.$l.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.$title.'</title>'.$this->assets->stylesheet('demo-style').'</head><body><main><p class="badge">'.$title.'</p>'.$this->assets->image('card-small',['card-large'],'Geometric sample').$body.'</main>'.$this->assets->script('demo-script').'</body></html>';
    }
}
