<?php
declare(strict_types=1);
require_once __DIR__.'/AdminOperationalConfig.php';
/** Metadata catalogue from distributed configuration contracts. Never reads private values. */
final class DF_AdminConfigInventory {
    public static function groups(): array {
        $groups=json_decode((string)file_get_contents(__DIR__.'/config-inventory.json'),true,512,JSON_THROW_ON_ERROR);
        if(!is_array($groups))throw new RuntimeException('Inventario non disponibile');
        foreach($groups as &$group){
            $group['entries']=[];
            foreach($group['fields'] as $key=>$type)$group['entries'][]=['key'=>$key,'type'=>$type,'status'=>self::status($group['file'],$key)];
            unset($group['fields']);
            $group['entries']=array_values(array_filter($group['entries'],static fn($e)=>self::customizable($group['file'],$e['key'])));
        }unset($group);
        $groups=array_values(array_filter($groups,static fn($g)=>$g['entries']!==[]));
        $private=[
            ['Credenziali Creators API','creators.secrets.php',['client_id','client_secret','credential_version','profiles.*.client_id','profiles.*.client_secret','profiles.*.credential_version','marketplace_profiles.*'],'operational'],
            ['Credenziali legacy','creators.marketplace.secrets.php',['profili marketplace (compatibilità legacy)'],'protected'],
            ['Affiliazione e Partner Tag','affiliate-tags.local.php',['owner.*','search.*','compare.*','blog.*'],'operational'],
            ['Override provider','providers.local.php',array_merge(array_map(static fn($v)=>implode('.',$v[0]),array_merge(DF_AdminOperationalConfig::PROVIDER_FIELDS,DF_AdminOperationalConfig::PROVIDER_RATIOS)),array_map(static fn($v)=>implode('.',$v),DF_AdminOperationalConfig::PROVIDER_SWITCHES)),'operational'],
            ['Offerte, categorie e collezioni','portal-offers.local.php',array_merge(['economy_mode','min_market_refresh_interval_seconds'],array_keys(DF_AdminOperationalConfig::OFFER_FIELDS)),'operational'],
            ['Personalizzazione del portale','portal-editorial.local.php',array_merge(['{lingua}.announcement','{lingua}.slides.{slide}.heading','{lingua}.slides.{slide}.description','{lingua}.slides.{slide}.button','{lingua}.slides.{slide}.href'],array_map(static fn($k)=>'{lingua}.sections.'.$k,array_keys(DF_Personalization::SECTIONS+DF_Personalization::SECTION_CTAS+DF_Personalization::SECTION_LINKS)),array_map(static fn($k)=>'{lingua}.banners.'.$k,array_merge(array_keys(DF_Personalization::bannerFields()),['banner_guides_href','banner_tools_href'])),array_map(static fn($k)=>'{lingua}.tiles.'.$k,array_keys(DF_Personalization::tileFields())),array_map(static fn($k)=>'{lingua}.hero04.'.$k,array_keys(DF_Personalization::hero04Fields())),array_map(static fn($k)=>'_visual.'.(str_starts_with($k,'visual_slide_')?'{slide}':'shared').'.'.$k,array_keys(DF_Personalization::visualFields()))),'operational'],
            ['Apertura Amazon','amazon-forward.local.php',array_merge(array_keys(DF_Personalization::FORWARD_NUMS),['enabled','loader_enabled','default_locale']),'operational'],
            ['Newsletter e database','newsletter-db.local.php',['host','database','username','password','port'],'protected'],
            ['Sicurezza amministrativa','admin.local.php',['basic_user','mfa_policy','database.host','database.name','database.user','database.password','operational_config_writes','operational_newsletter','operational_api_read'],'protected'],
        ];
        foreach($private as [$area,$file,$keys,$status]){
            $entries=[];foreach($keys as $key)$entries[]=['key'=>$key,'type'=>'privato','status'=>$status];
            if($file==='portal-offers.local.php')foreach(['enabled','approved_marketplaces'] as $key)$entries[]=['key'=>$key,'type'=>'privato','status'=>'protected'];
            $groups[]=['area'=>$area,'file'=>'app/config/'.$file,'entries'=>$entries];
        }
        $groups[]=['area'=>'Apache, pubblicazione e SEO','file'=>'Regole server e cataloghi editoriali','entries'=>array_map(static fn($key)=>['key'=>$key,'type'=>'tecnico','status'=>'protected'],['Cache HTTP asset (durata autorizzata)','Titoli e descrizioni SEO','Cataloghi Blog e calendario','Tassonomie e collezioni','Rotazione chiavi di sicurezza'])];
        return $groups;
    }
    /** Explicit scope: user-facing content and supported tunables, not generated paths or implementation contracts. */
    public static function customizable(string $file,string $key): bool {
        if(self::status($file,$key)!=='catalogue')return true;
        $rules=[
            'app/config/site.php'=>'~^(default_lang|privacy_url|iubenda_site_id|iubenda_policy_id|language_names\.[a-z]{2})$~D',
            'app/config/search.php'=>'~^(contact_email|brand)$~D',
            'app/config/ui.php'=>'~^[a-z]{2}\.(nav|footer|privacy|privacy_prefs|back)$~D',
            'app/config/providers.php'=>'~^(mode|fallback_on_error|(?:endpoint_rate_limit|comparison_rate_limit)\.(?:max_requests|window_seconds)|comparison_ui\.(?:delivery_country|enabled_marketplaces\.[A-Z]{2})|diagnostics\.(?:enabled|retention_days|expose_reason_codes)|licensed_feed\.(?:enabled|max_age_minutes|redistribution_permitted)|creators\.(?:enabled|features\.[a-z_]+|(?:eligible|approved|blocked|api_attempt)_marketplaces|require_marketplace_profiles|search\.item_count|browse_nodes\.(?:max_verify_ids|verified_ttl_seconds|discovered_ttl_seconds)|capabilities\.(?:marketplaces\.[A-Z]{2}|success_ttl_days|authorization_failure_ttl_days|access_denied_ttl_hours)|comparison\.(?:public_ui_enabled|marketplaces|max_live_marketplaces|max_wait_per_market_ms|max_total_wait_ms|verified_cross_asin_search|max_extra_search_requests)|budget\.(?:enabled|max_tps|max_tpd|daily_cap_disabled|daily_safety_margin|search_reserve_ratio|operation_priority\.[a-z_]+)|cache\.[a-z_]+|timeouts\.[a-z_]+|circuit_breaker\.[a-z_]+))$~D',
            'app/config/amazon-forward.php'=>'~^(enabled|search_percent|compare_percent|portal_percent|fallback_delay_ms|loader_enabled|default_locale|translations\.[a-z]{2}\.[a-z_]+)$~D',
            'app/config/comparison-sources.php'=>'~^(enabled|sources\.[a-z_]+|max_requests_per_batch|max_products_per_batch|max_age_hours|accept_undated_komparzon|zonscope_product_urls|public_page_fallback_enabled)$~D',
            'app/config/admin.php'=>'~^session\.(idle_seconds|absolute_seconds)$~D',
            'app/content/portal/it.php'=>'~^(title|description|announcement|hero_slides|hero_tiles|hero_bottom|products|categories|popular_categories)$~D',
        ];
        return isset($rules[$file])&&preg_match($rules[$file],$key)===1;
    }
    public static function status(string $file,string $key):string {
        if($file==='app/config/providers.php'){
            foreach(array_merge(DF_AdminOperationalConfig::PROVIDER_FIELDS,DF_AdminOperationalConfig::PROVIDER_RATIOS) as $spec)if(implode('.',$spec[0])===$key)return 'operational';
            foreach(DF_AdminOperationalConfig::PROVIDER_SWITCHES as $path)if(implode('.',$path)===$key)return 'operational';
            if(in_array($key,['mode','fallback_on_error','diagnostics.enabled','creators.budget.daily_safety_margin','comparison_ui.delivery_country'],true)||in_array($key,array_map(static fn($m)=>'comparison_ui.enabled_marketplaces.'.$m,DF_AdminOperationalConfig::MARKETS),true))return 'catalogue';
        }
        if($file==='app/config/site.php'&&$key==='default_lang')return 'catalogue';
        if($file==='app/content/portal/it.php'&&in_array($key,['announcement','hero_slides'],true))return 'catalogue';
        return 'catalogue';
    }
}
