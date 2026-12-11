<?php
declare(strict_types=1);
/** Request-local public presentation model, never a cache or commercial read.
 * No model is emitted from Admin previews, APIs, or non-portal pages. */
final class DF_PortalProductRuntime {
    private static bool $collecting=false;
    private static bool $invalid=false;
    private static array $models=[];
    private static string $lang='it';
    private static string $market='IT';
    public static function begin(string $lang,string $market):void {
        self::$models=[];self::$collecting=true;self::$invalid=false;self::$lang=$lang;self::$market=$market;
    }
    public static function collect(array $model,bool $demo):void {
        if(!self::$collecting||self::$invalid)return;
        if($demo||count(self::$models)>=150){self::$invalid=true;self::$models=[];return;}
        try{
            $defaults=DF_Personalization::cardPlacementDefaults();$placements=[];
            foreach($defaults as $key=>$default)$placements[$key]=DF_Personalization::cardPlacement($key,false);
            $labels=[];foreach(['rank'=>'Scheda','favorite'=>'Salva nei preferiti DealFinder','favoriteTitle'=>'Salva su questo dispositivo (non su Amazon)','share'=>'Condividi prodotto','review'=>'recensioni Amazon, valutazione','outOf'=>'su 5','preview'=>'ANTEPRIMA','seller'=>'Venditore:','updated'=>'Prezzo aggiornato:','unknown'=>'Prezzo e sconto da verificare'] as $k=>$label)$labels[$k]=df_portal_catalog_text($label);
            $safe=array_intersect_key($model,array_fill_keys(['verified','href','rank','image_badge','review','updated_text','compare_href','identity','media','commercial','actions'],true));
            // Apply the same existing navigation localization as the public PHP body.
            if(!$safe['verified']){
                $a=df_portal_localize_navigation('<a href="'.df_portal_h($safe['href']).'"></a>',self::$lang,self::$market);
                if(!preg_match('/^<a href="([^"]*)"><\\/a>$/D',$a,$m))throw new RuntimeException('Navigation model unavailable');
                $safe['href']=html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
            }
            if(is_array($safe['review'])){
                $safe['review']['rating_text']=number_format($safe['review']['rating'],1,',','');unset($safe['review']['rating']);
                if(!$safe['review']['valid_link'])$safe['review']['url']='';
            }
            $safe['layout']=['defaults'=>$defaults,'placements'=>$placements,'offset'=>array_map('intval',explode(',',DF_Personalization::visualValue('card','discount_offset')))];$safe['labels']=$labels;
            self::$models[]=$safe;
        }catch(Throwable $e){self::$invalid=true;self::$models=[];}
    }
    public static function finish():?string {
        $models=self::$models;$ok=self::$collecting&&!self::$invalid&&$models;self::$collecting=false;self::$models=[];
        if(!$ok)return null;
        try{$raw=json_encode(['schema'=>1,'models'=>$models],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);return strlen($raw)<=524288?$raw:null;}catch(Throwable $e){return null;}
    }
}
