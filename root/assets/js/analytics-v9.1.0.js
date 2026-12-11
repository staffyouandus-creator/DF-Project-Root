/* DealFinder 9.1 analytics: executed only by the Iubenda measurement consent gate (purpose 4).
   If GA4 page_view is configured in GTM, disable its duplicate Page View tag. */
(function(){
  'use strict';
  var GA4='G-VKLNMT9SYD',GTM='GTM-WBRF2G9B';
  window.dataLayer=window.dataLayer||[];
  window.gtag=window.gtag||function(){window.dataLayer.push(arguments)};
  window.gtag('js',new Date());
  window.gtag('config',GA4,{send_page_view:true});
  var ga=document.createElement('script');ga.async=true;
  ga.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(GA4);
  document.head.appendChild(ga);
  window.dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});
  var tag=document.createElement('script');tag.async=true;
  tag.src='https://www.googletagmanager.com/gtm.js?id='+encodeURIComponent(GTM);
  document.head.appendChild(tag);
  document.addEventListener('click',function(e){
    var el=e.target.closest('a[href],button[data-filter],button[data-vertical-filter]');if(!el)return;
    var href=el.getAttribute('href')||'',name='';
    if(el.matches('button[data-filter],button[data-vertical-filter]'))name='filter_catalog';
    else if(/chromewebstore\.google\.com|microsoftedge\.microsoft\.com\/addons|addons\.mozilla\.org/.test(href))name='click_store';
    else if(/\/search\//.test(href))name='launch_webapp';
    else if(/\/(?:estensioni|extensions|erweiterungen|extensiones)\//.test(href))name='select_tool';
    if(name){window.gtag('event',name,{link_url:href||undefined,element_text:(el.textContent||'').trim().slice(0,90)});}
  },{passive:true});
})();
