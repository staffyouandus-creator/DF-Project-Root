/* DealFinder v4.1.18 — canonical Amazon ASIN routing. No catalog fetch. */
(function (scope) {
  'use strict';
  function asinUrl(asin, marketCode, markets, searchInstead) {
    const value=String(asin||'').toUpperCase();
    const market=markets&&markets[marketCode];
    if(!/^[A-Z0-9]{10}$/.test(value)||!market||!/^amazon\.[a-z.]+$/.test(String(market.domain||''))) return '';
    const target=new URL(searchInstead?`https://www.${market.domain}/s`:`https://www.${market.domain}/dp/${value}`);
    if(searchInstead)target.searchParams.set('k',value);
    // Do not use discount/rating/category/Prime filters for a product identifier.
    if(market.tag)target.searchParams.set('tag',market.tag);
    return target.toString();
  }
  const api=Object.freeze({asinUrl});
  if(typeof module!=='undefined'&&module.exports)module.exports=api;
  if(scope)scope.DealFinderAmazonRouting=api;
})(typeof window!=='undefined'?window:null);
