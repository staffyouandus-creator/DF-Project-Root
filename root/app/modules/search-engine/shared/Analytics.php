<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/**
 * Monitoraggio centralizzato Web App. Configurazione iubenda identificata
 * nel sorgente Hub v9.2.5. Nessun tag Google caricato senza finalità 4.
 * Il Google tag GA4 deve essere aggiunto/configurato nel contenitore GTM.
 */
function df_tracking_head(string $lang = 'it', string $assetPrefix = ''): string {
    if (!in_array($lang, ['it','en','de','es','fr'], true)) $lang = 'it';
    $asset = df_search_asset_path('js/df-consent-gtm.js');
    $hash = is_file($asset) ? substr(hash_file('sha256', $asset), 0, 12) : '437';
    $src = htmlspecialchars(df_search_asset_url('js/df-consent-gtm.js').'?v=4.2.37-'.$hash, ENT_QUOTES, 'UTF-8');
    $language = json_encode($lang, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    return '<script src="'.$src.'"></script>' . "\n" .
    '<script>window._iub=window._iub||[];_iub.csConfiguration={' .
    'cookiePolicyId:92881949,siteId:3771604,localConsentDomain:"dealfinder.altervista.org",' .
    'timeoutLoadConfiguration:30000,lang:'.$language.',' .
    'enableTcf:true,tcfVersion:2,tcfPurposes:{"2":"consent_only","3":"consent_only","4":"consent_only","5":"consent_only","6":"consent_only","7":"consent_only","8":"consent_only","9":"consent_only","10":"consent_only"},' .
    'invalidateConsentWithoutLog:true,googleAdditionalConsentMode:true,gacVersion:2,consentOnContinuedBrowsing:false,floatingPreferencesButtonDisplay:false,' .
    'banner:{position:"top",acceptButtonDisplay:true,customizeButtonDisplay:true,closeButtonDisplay:true,closeButtonRejects:true,fontSizeBody:"14px"},' .
    'callback:{onReady:function(){window.DFConsentGTM.sync();window.DFConsentGTM.openRequestedPreferences();},onPreferenceExpressed:function(){window.DFConsentGTM.sync();},onPreferenceChange:function(){window.DFConsentGTM.sync();}}' .
    '};</script>' . "\n" .
    '<script src="https://cdn.iubenda.com/cs/tcf/stub-v2.js"></script>' . "\n" .
    '<script async src="https://cdn.iubenda.com/cs/iubenda_cs.js"></script>';
}
