/* DealFinder Compare v4.3.16 — BPF Difference with configurable 12-market catalogue; live API access remains restricted. */
(()=>{
'use strict';
const el=id=>document.getElementById(id);
const boot=JSON.parse(el('compareBootstrap').textContent);
const t=boot.texts||{};
const ASSET_BASE=(boot.assetBase||'/search/assets/').replace(/\/?$/,'/');
const logic=window.DFCompareLogic;
const byCode=new Map((boot.rows||[]).map(x=>[x.code,x]));
const state={cards:new Map(),primeAsins:new Set(),primeMarketAsins:new Map(),phase:'loading',batchResult:null,checkedAt:null,targetMarkets:[],inFlight:false};
const input=el('compareInput'), market=el('sourceMarket'), suggestions=el('compareSuggestions');
const gallery=el('productGallery'), galleryStatus=el('galleryStatus');
if(boot.type==='asin')gallery.classList.add('df-gallery--single');
// Flags are served from the shared PHP marketplace catalogue, not a second JS map.
// Imported from Best Price Finder 2.3.1: original inline SVG paths,
// same stroke geometry, with DealFinder-only DOM wrapper (no Chrome APIs).
const BPF_ICONS=Object.freeze({
  'piggy-bank':'<path d="M19 5c-1.5 0-2.8 1.4-3 2-3.5-1.5-11-.3-11 5 0 1.8 0 3 2 4.5V20h4v-2h3v2h4v-4c1-.5 1.7-1 2-2h2v-4h-2c0-1-.5-1.5-1-2V5z"/><path d="M2 9v1c0 1.1.9 2 2 2h1"/><path d="M16 11h.01"/>',
  'circle-check':'<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
  'trophy':'<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
  'refresh-cw':'<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
  'chevron-down':'<path d="m6 9 6 6 6-6"/>'
});
function bpfIcon(name){
  const span=document.createElement('span');
  span.innerHTML=`<svg class="df-bpf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${BPF_ICONS[name]||''}</svg>`;
  return span.firstElementChild;
}

const msg=(key,fallback)=>typeof t[key]==='string'?t[key]:fallback;
const identifier=value=>/^[A-Z0-9]{10}$/i.test(value)||/^https?:\/\//i.test(value)||/^[A-Z][A-Z\d+.-]*:/i.test(value);
const text=(tag,str,cls)=>{const a=document.createElement(tag);a.textContent=String(str??'');if(cls)a.className=cls;return a};
const fmtEUR=new Intl.NumberFormat(boot.lang||'it',{style:'currency',currency:'EUR'});
function formatEUR(value){return value!==null&&value!==undefined&&value!==''&&Number.isFinite(Number(value))?fmtEUR.format(Number(value)):'—'}
function note(str){galleryStatus.hidden=!str;galleryStatus.textContent=str||''}
function api(path,payload){return fetch((boot.searchApiBase||'/search/api/')+path,{method:'POST',headers:{'Content-Type':'application/json','X-DealFinder-Provider':'1','X-DealFinder-Origin':'compare','Accept':'application/json'},body:JSON.stringify(payload),cache:'no-store',credentials:'same-origin'}).then(async r=>({code:r.status,data:await r.json()}))}
// Prime checks share the same conservative Amazon API throughput budget as
// the comparison. Keep them sequential and spaced apart rather than issuing
// SearchItems probes while the comparison batch is still running.
// This does not manufacture a Prime result: only exact ASIN matches count.
const PRIME_PROBE_INTERVAL_MS=1250;
let lastPrimeProbeTime=0;
const primeInFlight=new Map();
let primeQueue=Promise.resolve();
const primePause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function primeApi(payload){
  const key=JSON.stringify([payload.market,payload.q,payload.page]);
  if(primeInFlight.has(key))return primeInFlight.get(key);
  // Deduplicate simultaneous requests; persistent reuse belongs to the server TTL cache.
  const task=primeQueue.then(async()=>{
    const remaining=PRIME_PROBE_INTERVAL_MS-(Date.now()-lastPrimeProbeTime);
    if(remaining>0)await primePause(remaining);
    lastPrimeProbeTime=Date.now();
    return api('search.php',payload);
  });
  primeInFlight.set(key,task);primeQueue=task.catch(()=>{});
  try{return await task;}finally{primeInFlight.delete(key);}
}
function photo(url){try{const u=new URL(url);return u.protocol==='https:'&&u.hostname==='m.media-amazon.com'?u.toString():''}catch{return ''}}
function trustedReview(item){
  // Allowed only if a licensed API includes its specific review link.
  const r=item.customerReviews||{},rating=Number(r.starRating?.value??r.starRating),count=Number(r.count?.value??r.count);
  const reviewLink=String(r.link||'');
  try{const u=new URL(reviewLink);const m=byCode.get(boot.market);
    if(u.protocol!=='https:'||!m||u.hostname!==m.domain||!u.pathname.includes('/product-reviews/'))return null;
  }catch{return null}
  if(!Number.isFinite(rating)||rating<=0||rating>5)return null;
  return {rating,count:Number.isSafeInteger(count)&&count>=0?count:null};
}
// Affiliate links use per-market partner IDs even when the price API is not authorized.
// Server strips the Italian placeholder ID for all other marketplaces.
// Landing Prime approvate nei programmi affiliazione dei singoli marketplace.
// Il collegamento non prova che la spedizione del prodotto sia gratuita.
const PRIME_LANDING_PATHS=Object.freeze({
  IT:'/provaprime', DE:'/primegratistesten', FR:'/amazonprime',
  ES:'/pruebaprime', UK:'/tryprimefree', NL:'/probeerprime', PL:'/wyprobujprime'
});
// La CTA informativa Prime segue la lingua dell'interfaccia, non il mercato
// di partenza della ricerca. I link Spedizione seguono invece la singola riga.
const PRIME_CTA_MARKET_BY_LANG=Object.freeze({it:'IT',en:'UK',de:'DE',es:'ES',fr:'FR'});
function primeDestination(code){
  const m=byCode.get(code),path=PRIME_LANDING_PATHS[code];
  if(!m||!path||!m.tag||!/^[-a-z0-9]+-2[01]$/.test(m.tag))return '';
  const url=new URL(`https://${m.domain}${path}`);
  if(code==='FR'){
    url.searchParams.set('_encoding','UTF8');
    url.searchParams.set('primeCampaignId','prime_assoc_ft');
  }
  url.searchParams.set('tag',m.tag);
  return url.href;
}
function primeAffiliateLink(code,label,cls){
  const href=primeDestination(code);
  if(!href)return null;
  const link=text('a',label,cls);
  link.href=href;
  link.target='_blank';
  link.rel='sponsored nofollow noopener noreferrer';
  return link;
}
function affiliateDestination(code,asin,direct,review=false){
  const m=byCode.get(code);
  if(!m||!/^[A-Z0-9]{10}$/.test(asin))return '';
  const u=new URL(direct?`https://${m.domain}/${review?'product-reviews':'dp'}/${asin}`:`https://${m.domain}/s`);
  if(!direct)u.searchParams.set('k',asin);
  if(m.tag)u.searchParams.set('tag',m.tag);
  return u.href;
}
function openProduct(code,asin,direct,review=false){
  // Construct affiliate destination ONLY inside an explicit user click.
  const href=affiliateDestination(code,asin,direct,review);
  if(href)window.open(href,'_blank','noopener,noreferrer');
}
function openMarketplaceSearch(code,query){
  // Created only after a user click. This is a manual Amazon search, never
  // presented as an equivalent or as a verified foreign price.
  const m=byCode.get(code);if(!m||!String(query||'').trim())return;
  const url=new URL(`https://${m.domain}/s`);
  url.searchParams.set('k',String(query).trim().slice(0,140));
  if(m.tag)url.searchParams.set('tag',m.tag);
  window.open(url.toString(),'_blank','noopener,noreferrer');
}
function button(label,cls,fn){const b=text('button',label,cls);b.type='button';b.addEventListener('click',fn);return b}
function priceCell(content,className){const td=text('td',content,className);return td}
// Table values are non-interactive so clicking any value opens the marketplace row.
// HTML alt belongs to images, not to tooltips or ordinary text.
function inlineDetail(label,baseClass,details){
  const value=text('span',label,baseClass);
  if(details)value.title=details;
  return value;
}
function addOfferRow(m,asin){
  const tr=document.createElement('tr');tr.dataset.market=m.code;tr.hidden=true;
  const th=document.createElement('th');th.scope='row';th.className='df-country';
  // The two-letter code is visual shorthand: the row-header's accessible name
  // is the full Amazon marketplace, while the adjacent flag is decorative.
  th.setAttribute('aria-label',m.label||m.code);
  // The abbreviated country is a real, crawlable marketplace link.
  // Before price verification, it links to a search: never suggest that an
  // unverified price represents a confirmed offer.
  const go=text('a',m.code,'df-market-link');
  go.href=affiliateDestination(m.code,asin,false);
  go.target='_blank';go.rel='nofollow sponsored noopener noreferrer';
  go.title=m.label||('Amazon.'+m.code.toLowerCase());
  go.setAttribute('aria-label',go.title);
  const flag=document.createElement('img');flag.alt='';flag.setAttribute('aria-hidden','true');flag.loading='lazy';flag.decoding='async';
  flag.width=18;flag.height=13;flag.src=`${ASSET_BASE}img/flags/${m.flag||'it'}.svg`;
  const marketCode=text('span',m.code,'df-market-code');go.replaceChildren(flag,marketCode);th.appendChild(go);
  // A compact competitor-style badge lives in the country cell. It is shown
  // only after two or more authorized, comparable offers have been ranked.
  const bestBadge=text('span','','df-best-badge');bestBadge.hidden=true;th.appendChild(bestBadge);
  tr.appendChild(th);
  // Five visible columns. Verified coupons are preserved in the price cell
  // and calculation, rather than consuming a mostly empty sixth column.
  [[msg('shippingHeader','Spedizione'),'df-shipping'],
    [msg('amazonDiscount','Sconto Amazon'),'df-discount'],
    [msg('price','Prezzo'),'df-price'],
    [msg('totalHeader','Totale'),'df-total'],
    [msg('differenceHeader','Differenza'),'df-difference']].forEach(([label,cls])=>{
      const cell=priceCell('—',cls);cell.dataset.label=label;tr.appendChild(cell);
    });
  // Verified rows open an ASIN-specific offer; unavailable rows open a
  // *search*, not an unverified direct product link. Both are keyboard-friendly.
  tr.classList.add('df-offer-row');tr.tabIndex=0;tr.setAttribute('role','link');
  function activate(){
    if(tr.dataset.priceVerified==='true')openProduct(m.code,tr.dataset.productAsin||asin,true);
    else{
      const card=tr.closest('.df-item');
      const name=card?.dataset.identified==='true'?card.querySelector('.df-title-button')?.textContent:'';
      openMarketplaceSearch(m.code,name||(boot.type==='keyword'?boot.query:asin));
    }
  }
  tr.addEventListener('click',event=>{
    if(tr.hidden||event.target.closest('button,a,input,select'))return;
    if(window.getSelection?.()?.toString().trim())return;
    activate();
  });
  tr.addEventListener('keydown',event=>{
    if(tr.hidden||event.target!==tr)return;
    if(event.key==='Enter'||event.key===' '){event.preventDefault();activate();}
  });
  tr.dataset.priceVerified='false';tr.dataset.shippingVerified='false';tr.dataset.couponVerified='false';tr.dataset.totalVerified='false';
  tr.setAttribute('aria-label',`${m.label||m.code}: ${msg('rowSearchMarketplace','Cerca il prodotto su questo marketplace')}`);
  tr.title=msg('rowSearchMarketplace','Cerca il prodotto su questo marketplace');
  return tr;
}
function hasAmount(x){return x!==null&&x!==undefined&&x!==''&&Number.isFinite(Number(x))&&Number(x)>=0;}
function observedPriceText(offer){
  const raw=offer?.retrievedAt;
  if(typeof raw!=='string'||!/^20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/.test(raw))return msg('priceTimeUnknown','Ora della rilevazione non disponibile');
  const value=new Date(raw);
  if(!Number.isFinite(value.getTime())||value.getTime()>Date.now()+300000)return msg('priceTimeUnknown','Ora della rilevazione non disponibile');
  const stamp=new Intl.DateTimeFormat(boot.lang||'it',{dateStyle:'short',timeStyle:'short',timeZone:'UTC'}).format(value);
  return `${msg('priceObservedAt','Rilevato')} ${stamp} UTC`;
}
// OffersV2 supplies the amount and a marketplace-local displayAmount, not a
// language-neutral unit code. Localize only recognized denominators; for an
// unfamiliar unit, retain the original Amazon text rather than guess.
function localizedUnitPrice(unit){
  const original=unit.display.trim();
  const parts=original.match(/^(.+?)\s*(?:\/|\b(?:per|pro|por|par)\b)\s*(\d[\d.,\s]*\s*)?([\p{L}µμ]+(?:[ .-][\p{L}µμ]+)*)\s*$/iu);
  if(!parts)return original;
  const normalized=parts[3].toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').replace(/\./g,'').replace(/\s+/g,' ').trim();
  const unitTypes={
    kg:'kg',kilogram:'kg',kilograms:'kg',kilogramm:'kg',kilogramme:'kg',kilogrammes:'kg',kilogramo:'kg',kilogramos:'kg',chilogrammo:'kg',chilogrammi:'kg',
    g:'g',gram:'g',grams:'g',gramm:'g',gramme:'g',grammes:'g',gramo:'g',gramos:'g',grammo:'g',grammi:'g',
    l:'l',lt:'l',liter:'l',liters:'l',litre:'l',litres:'l',litro:'l',litros:'l',litri:'l',litern:'l',
    ml:'ml',mililitro:'ml',mililitros:'ml',milliliter:'ml',milliliters:'ml',millilitre:'ml',millilitres:'ml',millilitro:'ml',millilitros:'ml',millilitri:'ml',millilitern:'ml',
    m:'m',meter:'m',meters:'m',metre:'m',metres:'m',metro:'m',metros:'m',metri:'m',
    cm:'cm',centimeter:'cm',centimeters:'cm',centimetre:'cm',centimetres:'cm',centimetro:'cm',centimetros:'cm',centimetri:'cm',
    oz:'oz',ounce:'oz',ounces:'oz',lb:'lb',lbs:'lb',pound:'lb',pounds:'lb',pfund:'lb',libra:'lb',libras:'lb',
    'fl oz':'fl oz',floz:'fl oz',
    piece:'unitPiece',pieces:'unitPiece',pezzo:'unitPiece',pezzi:'unitPiece',pieza:'unitPiece',piezas:'unitPiece',stuck:'unitPiece',stueck:'unitPiece',
    unit:'unitCount',units:'unitCount',unita:'unitCount',unite:'unitCount',unites:'unitCount',unidad:'unitCount',unidades:'unitCount',einheit:'unitCount',einheiten:'unitCount',
    pack:'unitPack',packs:'unitPack',packung:'unitPack',packungen:'unitPack',confezione:'unitPack',confezioni:'unitPack',paquet:'unitPack',paquets:'unitPack',paquete:'unitPack',paquetes:'unitPack',
    pair:'unitPair',pairs:'unitPair',paio:'unitPair',paia:'unitPair',paar:'unitPair',paire:'unitPair',paires:'unitPair',par:'unitPair',pares:'unitPair',
    sheet:'unitSheet',sheets:'unitSheet',foglio:'unitSheet',fogli:'unitSheet',blatt:'unitSheet',blatter:'unitSheet',hoja:'unitSheet',hojas:'unitSheet',feuille:'unitSheet',feuilles:'unitSheet',
    serving:'unitServing',servings:'unitServing',porzione:'unitServing',porzioni:'unitServing',portion:'unitServing',portions:'unitServing',racion:'unitServing',raciones:'unitServing'
  };
  const key=Object.prototype.hasOwnProperty.call(unitTypes,normalized)?unitTypes[normalized]:null;
  if(!key)return original;
  const suffix=key.startsWith('unit')?msg(key,parts[3]):key;
  // Display the verified numeric amount using the page locale. Match the
  // precision of the API's displayed figure so we do not expose extra digits.
  const decimals=[...parts[1].matchAll(/[.,](\d{1,6})(?!\d)/g)];
  const lastDecimals=decimals.length?decimals[decimals.length-1][1]:'';
  const digits=lastDecimals.length===3&&Number.isInteger(Number(unit.amount))?2:Math.max(2,lastDecimals.length);
  try{
    const number=new Intl.NumberFormat(boot.lang||'it',{
      style:'currency',currency:unit.currency,minimumFractionDigits:digits,maximumFractionDigits:digits
    }).format(Number(unit.amount));
    return `${number} / ${parts[2]||''}${suffix}`.trim();
  }catch{return original;}
}
function setPrice(tr,offer,source){
  if(!tr||!offer||!hasAmount(offer.amount)||!hasAmount(offer.amountEur))return false;
  if(source==='search'&&tr.dataset.dataSource==='getitems')return false;
  if(typeof offer.asin==='string'&&/^[A-Z0-9]{10}$/.test(offer.asin))tr.dataset.productAsin=offer.asin;
  const eur=Number(offer.amountEur);tr.dataset.priceVerified='true';tr.dataset.priceEur=String(eur);tr.dataset.dataSource=source;tr.hidden=false;
  const marketAnchor=tr.querySelector('.df-market-link');
  if(marketAnchor){
    const cardAsin=tr.closest('.df-item')?.dataset.asin||'';
    marketAnchor.href=affiliateDestination(tr.dataset.market,tr.dataset.productAsin||cardAsin,true);
  }
  // Keep the last verified offer to refresh only the Prime presentation when
  // a secondary, official SearchItems Prime result arrives asynchronously.
  tr._dfLastOffer=offer;
  tr.tabIndex=0;tr.removeAttribute('title');tr.setAttribute('aria-label',`${byCode.get(tr.dataset.market)?.label||tr.dataset.market}: ${formatEUR(eur)}. ${msg('rowOpenOffer','Apri l’offerta su Amazon')}`);
  const td=tr.querySelector('.df-price');
  // The price is readable text, not a nested button that swallows the row link.
  // Its native title exposes the observation time without a blocking popup.
  const priceLabel=formatEUR(eur);
  // The general price disclaimer already appears in the card price policy.
  // This tooltip contributes only the observation timestamp.
  const priceDetails=observedPriceText(offer);
  const priceValue=inlineDetail(priceLabel,'df-price-detail-trigger',priceDetails);
  const priceLine=text('span','','df-price-mainline');
  priceLine.appendChild(priceValue);
  const discountCell=tr.querySelector('.df-discount');
  discountCell.replaceChildren();
  discountCell.textContent='—';
  td.replaceChildren(priceLine);
  td.title='';
  // Display only the official unit amount for this listing, if supplied.
  // Localized Amazon units/currencies are NOT inferred from the item title.
  const unit=offer.unitPrice;
  if(unit&&unit.source==='amazon_offers_v2'&&typeof unit.display==='string'
    &&unit.display.length>0&&unit.display.length<=90&&Number.isFinite(Number(unit.amount))
    &&Number(unit.amount)>=0&&String(unit.currency||'').toUpperCase()===String(offer.currency||'').toUpperCase()){
    td.appendChild(inlineDetail(localizedUnitPrice(unit),'df-unit-price',
      msg('unitPriceInfo','Prezzo per unità dichiarato da Amazon per questa offerta.')));
  }
  tr.dataset.priceObservedAt=typeof offer.retrievedAt==='string'?offer.retrievedAt:'';
  // The previous native price tooltip is now the accessible combined tooltip above.
  // EUR-only display: conversion and FX validation still run on the server.
  const discount=Number(offer.discountPercent??offer.saving_percent);
  if((offer.discountPercent!==null&&offer.discountPercent!==undefined||offer.saving_percent!==null&&offer.saving_percent!==undefined)
     &&Number.isFinite(discount)&&discount>0&&discount<100){
    // The Amazon discount belongs before the amount, never to the cross-store delta.
    const discountValue=inlineDetail(`(-${discount.toLocaleString(boot.lang||'it',{maximumFractionDigits:1})}%)`,
      'df-amazon-discount',msg('amazonDiscountNote','Sconto rispetto al prezzo di riferimento Amazon; non è il risparmio rispetto agli altri marketplace.'));
    discountCell.replaceChildren(discountValue);
  }
  // Future licensed cost providers may supply explicitly verified amounts.
  // Missing coupons/shipping are NOT assumed to be zero.
  const coupon=offer.coupon,ship=offer.shipping;
  const sameCurrency=money=>money&&String(money.currency||'').toUpperCase()===String(offer.currency||'').toUpperCase();
  const eurAmount=money=>String(offer.currency||'').toUpperCase()==='EUR'?Number(money.amount):Number(money.amountEur);
  const couponValue=offer.couponVerified===true&&sameCurrency(coupon)&&hasAmount(coupon.amount)
       &&(String(offer.currency||'').toUpperCase()==='EUR'||hasAmount(coupon.amountEur))?eurAmount(coupon):null;
  const shipValue=offer.shippingVerified===true&&sameCurrency(ship)&&hasAmount(ship.amount)
       &&(String(offer.currency||'').toUpperCase()==='EUR'||hasAmount(ship.amountEur))?eurAmount(ship):null;
  tr.dataset.couponVerified=String(couponValue!==null);tr.dataset.shippingVerified=String(shipValue!==null);
  tr.dataset.totalVerified='false';delete tr.dataset.totalEur;
  // Never equate unavailable coupons with a zero-value coupon.
  tr.dataset.couponEur=couponValue!==null?String(couponValue):'';
  if(couponValue!==null&&couponValue>0){
    td.appendChild(inlineDetail(`${msg('couponInline','Coupon')} −${formatEUR(couponValue)}`,
      'df-coupon-detail',msg('couponVerifiedTitle','Coupon verificato dalla fonte per questa offerta.')));
  }
  // Distinguish Prime availability from zero-cost delivery. SearchItems
  // Prime filtering is product-level and must never silently make shipValue zero.
  // A licensed, same-offer Prime signal may also be supplied independently
  // of the delivery charge. No shipping total is inferred from Prime.
  const offerPrime=offer.primeEligibleVerified===true;
  // The Prime SearchItems response confirms the *card* ASIN.  SearchItems
  // price objects and normal GetItems offer rows may not repeat that ASIN,
  // therefore the row itself is not a reliable source for Prime matching.
  // Only the SOURCE marketplace may use this product-level signal.
  const cardAsin=String(tr.closest('.df-item')?.dataset.asin||'').toUpperCase();
  const productPrime=offer.primeProductEligibleVerified===true
    || (tr.dataset.market===boot.market && state.primeAsins.has(cardAsin))
    || (state.primeMarketAsins.get(tr.dataset.market)?.has(String(tr.dataset.productAsin||cardAsin).toUpperCase())===true);
  const hasPrimeSignal=offerPrime||productPrime;
  function makePrimeLogo(){
    // Present the evidence first, then the delivery condition. Product-level
    // Prime does not establish zero-cost shipping for the priced offer.
    const primeStatus=offerPrime
      ? msg('tooltipPrimeOffer','Opzione Prime confermata per questa offerta.')
      : msg('tooltipPrimeProduct','Almeno un’offerta Prime disponibile per il prodotto.');
    const shippingStatus=shipValue===0
      ? msg('tooltipPrimeFreeVerified','Spedizione gratuita verificata per questa offerta.')
      : shipValue===null
        ? msg('tooltipPrimeFreeConditional','Costo di spedizione non verificato.')
        : `${msg('tooltipPrimeShippingAmount','Spedizione verificata')}: ${formatEUR(shipValue)}.`;
    // General purchase/disclosure instructions already appear in the card.
    const details=[primeStatus,shippingStatus].join('\n');
    const badge=text('span','','df-prime-logo-trigger');
    badge.title=details.replace(/\n/g,' ');
    const prime=document.createElement('img');
    prime.className='df-prime-logo';prime.src=`${ASSET_BASE}img/prime.svg`;
    prime.alt='';prime.width=48;prime.height=14;prime.decoding='async';
    // Assistive technology gets the full shipping caveat, not just an icon.
    const sr=text('span',`Prime. ${details.replace(/\n/g,' ')}`,'visually-hidden');
    badge.append(prime,sr);
    return badge;
  }
  function makeShippingTruck(){
    const van=document.createElementNS('http://www.w3.org/2000/svg','svg');
    van.setAttribute('class','df-shipping-truck');
    van.setAttribute('viewBox','0 0 24 24');
    van.setAttribute('fill','none');
    van.setAttribute('stroke','currentColor');
    van.setAttribute('stroke-width','1.8');
    van.setAttribute('stroke-linecap','round');
    van.setAttribute('stroke-linejoin','round');
    van.setAttribute('aria-hidden','true');
    for(const data of [
      ['path','d','M3 6h12v10H9'],
      ['path','d','M15 10h4l3 3v3h-2'],
      ['path','d','M3 11v5h2'],
      ['circle','cx','7'],
      ['circle','cx','18']
    ]){
      const svgEl=document.createElementNS('http://www.w3.org/2000/svg',data[0]);
      svgEl.setAttribute(data[1],data[2]);
      if(data[0]==='circle'){
        svgEl.setAttribute('cy','17');svgEl.setAttribute('r','2');
      }
      van.appendChild(svgEl);
    }
    return van;
  }
  const shippingCell=tr.querySelector('.df-shipping');
  shippingCell.replaceChildren();
  if(shipValue===0){
    const display=text('span','','df-shipping-verified-free');
    const van=makeShippingTruck();
    const freeGroup=text('span','','df-shipping-free-group');
    freeGroup.append(van,text('strong',msg('shippingFree','Gratis'),'df-shipping-free'));
    display.appendChild(freeGroup);
    if(hasPrimeSignal)display.appendChild(makePrimeLogo());
    shippingCell.appendChild(display);
  }else{
    // Prime on its own says nothing about shipping cost. In particular, don't
    // advertise a fictitious free delivery or include it in a delivered total.
    if(shipValue!==null)shippingCell.appendChild(text('span',formatEUR(shipValue),'df-shipping-amount'));
    if(hasPrimeSignal){
      const wrap=text('span','',shipValue===null?'df-shipping-prime-option df-shipping-prime-conditional':'df-shipping-prime-option');
      if(shipValue===null){
        // Prime on the exact product establishes availability of a Prime option,
        // NOT the delivery cost for the priced listing. The green headline is a
        // conditional Prime benefit; the mandatory visible note disambiguates it.
        const freeGroup=text('span','','df-shipping-free-group');
        freeGroup.append(makeShippingTruck(),text('strong',msg('shippingFree','Gratis'),'df-shipping-free'));
        wrap.appendChild(freeGroup);
      }
      wrap.appendChild(makePrimeLogo());
      shippingCell.appendChild(wrap);
    }else if(shipValue===null)shippingCell.textContent='—';
  }
  // Link solo quando Prime è stato verificato; non rendere cliccabili
  // costi ordinari o trattini. Conserva gli stessi nodi, tooltip e icone.
  if(hasPrimeSignal){
    const primeLink=primeAffiliateLink(tr.dataset.market,'','df-prime-shipping-link');
    if(primeLink){
      const content=[...shippingCell.childNodes];
      const sr=text('span',msg('primeShippingLinkLabel','Apri il servizio Amazon Prime'),'visually-hidden');
      primeLink.append(...content,sr);
      shippingCell.replaceChildren(primeLink);
    }
  }
  const totalCell=tr.querySelector('.df-total');totalCell.textContent='—';
  const importRequired=['UK','US','TR'].includes(tr.dataset.market);
  const importFees=offer.importFees;
  const importValue=importRequired&&offer.importFeesVerified===true&&sameCurrency(importFees)&&hasAmount(importFees.amount)
    &&(String(offer.currency||'').toUpperCase()==='EUR'||hasAmount(importFees.amountEur))?eurAmount(importFees):null;
  if(couponValue!==null&&shipValue!==null&&(!importRequired||importValue!==null)){
    const total=Math.round((eur-couponValue+shipValue+(importValue||0))*100)/100;
    if(total>=0){tr.dataset.totalEur=String(total);tr.dataset.totalVerified='true';totalCell.textContent=formatEUR(total);}
  }
  const marketAnchorFinal=tr.querySelector('.df-market-link');
  if(marketAnchorFinal)marketAnchorFinal.href=affiliateDestination(tr.dataset.market,tr.dataset.productAsin||tr.closest('.df-item')?.dataset.asin||'',true);
  return true;
}
function updateOfferInsight(card,priced,sorted,source,allComplete){
  const banner=card.querySelector('.df-insight-banner');banner.replaceChildren();banner.hidden=sorted.length<2;
  if(sorted.length<2)return;
  const best=sorted[0],measure=tr=>Number(allComplete?tr.dataset.totalEur:tr.dataset.priceEur);
  const bestPrice=measure(best);
  // A compact two-column grid: the summary starts at the top left, CTA
  // starts at the top right. No empty line above the button on narrow cards.
  const summary=text('div','','df-insight-content');
  const top=text('div','','df-insight-main');
  const line=text('span',`${msg(allComplete?'bestTotalHeading':'bestProductHeading',allComplete?'Totale più conveniente':'Prezzo più basso')}: `,'df-insight-label');
  const value=text('strong',formatEUR(bestPrice),'df-insight-price');
  const marketLabel=text('span','','df-insight-market');
  const flagCode=byCode.get(best.dataset.market)?.flag;
  if(flagCode){const flag=document.createElement('img');flag.src=`${ASSET_BASE}img/flags/${flagCode}.svg`;flag.alt='';flag.width=19;flag.height=14;flag.loading='lazy';marketLabel.appendChild(flag)}
  marketLabel.appendChild(text('span',byCode.get(best.dataset.market)?.label||best.dataset.market));
  top.append(line,value,marketLabel);
  summary.append(top,text('small',allComplete?msg('verifiedTotalNote','Totali consegnati verificati'):msg('productPriceOnlyNote','Confronto sui prezzi degli articoli, spedizione esclusa'),'df-insight-footnote'));
  const cta=button(msg('insightCta','VEDI'),'df-insight-cta',()=>{
    openProduct(best.dataset.market,best.dataset.productAsin||card.dataset.asin,true);
  });
  cta.setAttribute('aria-label',`${msg('insightCtaAria','Apri questa offerta su Amazon')}: ${byCode.get(best.dataset.market)?.label||best.dataset.market}, ${formatEUR(bestPrice)}`);
  banner.append(summary,cta);
  // CTA secondaria: resta all'interno dell'insight, senza sostituire VEDI
  // né aggiungere controlli alle card e alla tabella dei prezzi.
  const primeCtaLabel=msg('primeTrialCta','Prova Prime Gratis');
  const primeLink=primeAffiliateLink(PRIME_CTA_MARKET_BY_LANG[boot.lang],primeCtaLabel,'df-prime-insight-cta');
  if(primeLink){
    const primeRow=text('div','','df-prime-insight-row');
    const primeMessage=msg('primeTrialMessage','Con Prime, spedizione in 1 giorno senza costi aggiuntivi');
    const primeCopy=text('span','','df-prime-insight-copy');
    primeCopy.title=msg('primeTrialMessageTitle','Con Prime ricevi spedizioni illimitate in 1 giorno su milioni di prodotti');
    // Evidenzia solo "Prime" mantenendo letteralmente invariata la frase localizzata.
    const primeIndex=primeMessage.indexOf('Prime');
    if(primeIndex>=0){
      primeCopy.append(document.createTextNode(primeMessage.slice(0,primeIndex)),
        text('strong','Prime','df-prime-insight-word'),
        document.createTextNode(primeMessage.slice(primeIndex+5)));
    }else primeCopy.textContent=primeMessage;
    const primeCtaTitle=msg('primeTrialCtaTitle','Scopri gli altri vantaggi');
    primeLink.title=primeCtaTitle;
    primeLink.setAttribute('aria-label',primeCtaLabel+' — '+primeCtaTitle);
    primeRow.append(primeCopy,primeLink);
    banner.appendChild(primeRow);
  }
}
// Best Price Finder-inspired savings, computed exclusively from the verified
// comparable offers already used by the existing five-column table.
function updateSavingsBanner(card,sorted,source,allComplete){
  const banner=card.querySelector('.df-savings-banner');banner.replaceChildren();
  banner.hidden=true;banner.classList.remove('df-savings-banner--save','df-savings-banner--best');
  if(sorted.length<2||!source)return;
  const best=sorted[0],measure=tr=>Number(allComplete?tr.dataset.totalEur:tr.dataset.priceEur);
  const sourcePrice=measure(source),bestPrice=measure(best);
  if(!Number.isFinite(sourcePrice)||!Number.isFinite(bestPrice)||sourcePrice<=0)return;
  const savings=Math.round((sourcePrice-bestPrice)*100)/100;
  const icon=text('span','','df-savings-icon');icon.appendChild(bpfIcon(savings>0.01?'piggy-bank':'circle-check'));icon.setAttribute('aria-hidden','true');
  const content=text('span','','df-savings-content');
  if(savings>0.01&&savings/sourcePrice>0.01&&best.dataset.market!==boot.market){
    const pct=(savings/sourcePrice)*100;
    // Concise, still clickable marketplace label, and data-derived savings.
    content.appendChild(text('span',msg('savingsOnMarket','Su')+' ','df-savings-intro'));
    const link=button(byCode.get(best.dataset.market)?.label||best.dataset.market,'df-savings-link',()=>{
      openProduct(best.dataset.market,best.dataset.productAsin||card.dataset.asin,true);
    });
    link.setAttribute('aria-label',`${msg('insightCtaAria','Apri l’offerta su Amazon')}: ${byCode.get(best.dataset.market)?.label||best.dataset.market}`);
    content.append(link,document.createTextNode(', '+msg('savingsVerb','risparmi')+' '),
      text('strong',formatEUR(savings),'df-savings-num'),document.createTextNode(' (−'),
      text('strong',`${new Intl.NumberFormat(boot.lang||'it',{maximumFractionDigits:1}).format(pct)}%`,'df-savings-num'),document.createTextNode(')'));
    banner.classList.add('df-savings-banner--save');
  }else if(best.dataset.market===boot.market){
    content.textContent=msg(allComplete?'savingsAlreadyBestTotal':'savingsAlreadyBestItem','Il marketplace selezionato offre già il prezzo più basso');
    banner.classList.add('df-savings-banner--best');
  }else{return;} // Price tie elsewhere: no unsupported savings claim.
  banner.append(icon,content);banner.hidden=false;
}
// The status refers only to markets actually requested from the server; an
// unavailable result must never be represented as a zero-price offer.
function updateComparisonStatus(card,priced){
  const status=card.querySelector('.df-comparison-status');if(!status)return;
  status.replaceChildren();status.classList.toggle('df-comparison-status--loading',state.phase==='loading');
  const lead=text('span','','df-comparison-status-lead');lead.setAttribute('aria-hidden','true');
  if(state.phase==='loading')lead.appendChild(text('span','','df-comparison-status-spinner'));
  else if(state.phase==='done'){if(boot.batchEnabled)lead.appendChild(bpfIcon('circle-check'));else lead.textContent='↗';}
  else if(state.phase==='error'){lead.textContent='!';status.classList.add('df-comparison-status--error');}
  status.classList.toggle('df-comparison-status--error',state.phase==='error');
  status.appendChild(lead);
  const countries=Array.isArray(state.batchResult?.countries)?state.batchResult.countries:[];
  const attempts=countries.filter(c=>['completed','unavailable'].includes(c.state)).length;
  const total=state.targetMarkets.length;
  const title=!boot.batchEnabled?`${total} ${msg('comparisonManualMarkets','negozi consultabili · ricerca manuale')}`:
    state.phase==='loading'?msg('comparisonChecking','Controllo dei marketplace…'):
    state.phase==='error'?msg('comparisonError','Confronto parziale: riprova più tardi'):
    `${attempts}/${total} ${msg('comparisonChecked','paesi verificati')}`;
  status.appendChild(text('span',title,'df-comparison-status-text'));
  if(state.phase==='done'){
    if(state.checkedAt){
      const clock=new Intl.DateTimeFormat(boot.lang||'it',{hour:'2-digit',minute:'2-digit'}).format(state.checkedAt);
      status.appendChild(text('time',`${msg('comparisonAt','richiesta alle')} ${clock}`,'df-comparison-status-time'));
    }
    const statusByCode=new Map(countries.map(c=>[c.market,c.state]));
    const missing=[...card.querySelectorAll('.df-card-table tbody tr')].filter(tr=>
      state.targetMarkets.includes(tr.dataset.market)&&tr.dataset.priceVerified!=='true');
    const unlinked=missing.filter(tr=>!['completed','unavailable'].includes(statusByCode.get(tr.dataset.market)));
    const notOffered=missing.filter(tr=>['completed','unavailable'].includes(statusByCode.get(tr.dataset.market)));
    if(missing.length){
      const toggle=button('','df-comparison-unavailable',()=>{
        const expanded=card.dataset.unpricedExpanded!=='true';
        card.dataset.unpricedExpanded=String(expanded);
        missing.forEach(tr=>{tr.hidden=!expanded;});
        card.querySelector('.df-table-wrap').hidden=!priced.length&&!expanded;
        toggle.setAttribute('aria-expanded',String(expanded));
        toggle.classList.toggle('df-comparison-unavailable--expanded',expanded);
        toggle.title=msg(expanded?'comparisonHideWithoutPrice':'comparisonShowWithoutPrice',expanded?'Nascondi marketplace da verificare':'Mostra marketplace da verificare');
      });
      const bits=[];
      if(unlinked.length)bits.push(`${unlinked.length} ${unlinked.length===1?msg('comparisonToVerifySingle','negozio da verificare'):msg('comparisonToVerifyPlural','negozi da verificare')}`);
      if(notOffered.length)bits.push(`${notOffered.length} ${notOffered.length===1?msg('comparisonNoOfferSingle','negozio senza offerta'):msg('comparisonNoOfferPlural','negozi senza offerta')}`);
      toggle.append(text('span',bits.join(' · ')),bpfIcon('chevron-down'));
      toggle.setAttribute('aria-expanded',String(card.dataset.unpricedExpanded==='true'));
      toggle.classList.toggle('df-comparison-unavailable--expanded',card.dataset.unpricedExpanded==='true');
      toggle.title=msg(card.dataset.unpricedExpanded==='true'?'comparisonHideWithoutPrice':'comparisonShowWithoutPrice','Mostra/nascondi marketplace da verificare');
      status.appendChild(toggle);
    }
  }
  if(boot.batchEnabled&&(state.phase==='done'||state.phase==='error')){
    const retry=button('','df-comparison-retry',()=>{
      // Refresh only the existing cards' batch prices; do not reload the page,
      // re-query the keyword catalogue, or discard product images/reviews.
      if(!state.inFlight){
        const currentAsins=[...state.cards.keys()];
        void batch(currentAsins,true).then(async()=>{
          // The refresh control must also retry missing, *verified* Prime
          // information; previously it refreshed prices only.
          await verifySourcePrimeProducts(currentAsins,boot.type==='asin'?boot.asin:'');
          await verifyComparedMarketplacePrimeProducts();
        });
      }
    });
    retry.append(bpfIcon('refresh-cw'),text('span',msg('comparisonRetry','Aggiorna')));
    retry.setAttribute('aria-label',msg('comparisonRetryAria','Ripeti il confronto'));
    status.appendChild(retry);
  }
}
function renderPricePosition(card,priced){
  const container=card.querySelector('.df-price-position');container.replaceChildren();container.hidden=true;
  if(!logic?.assessPriceWatchRange)return;
  // The normalized rows retain explicit shipping/coupon verification flags.
  // A price-only evaluation is labelled separately from delivered totals.
  const rows=[...card.querySelectorAll('.df-card-table tbody tr')].map(row=>({
    market:row.dataset.market,priceVerified:row.dataset.priceVerified==='true',priceEur:row.dataset.priceEur,
    totalVerified:row.dataset.totalVerified==='true',totalEur:row.dataset.totalEur,
    couponVerified:row.dataset.couponVerified==='true',shippingVerified:row.dataset.shippingVerified==='true'
  }));
  // Assess the marketplace chosen in the search form. Evaluating the cheapest
  // row would make a 'high' result virtually impossible, misleading users.
  // Do not invent a status if the chosen marketplace has no verified price.
  const evaluation=logic.assessPriceWatchRange(rows,boot.market);
  if(!evaluation)return;
  const kind=evaluation.status;
  container.classList.remove('df-watch-price-range--good','df-watch-price-range--average','df-watch-price-range--high');
  container.classList.add('df-watch-price-range',`df-watch-price-range--${kind}`);
  // This is a cross-marketplace snapshot, not a claim about price history.
  const titleKey=kind==='good'?'watchOfferLow':kind==='high'?'watchOfferHigh':'watchOfferMedium';
  const titleFallback=kind==='good'?'Al momento, questa offerta su {market} ha un ottimo prezzo rispetto agli altri {count} marketplace.'
    :kind==='high'?'Al momento, questa offerta su {market} ha un prezzo alto rispetto agli altri {count} marketplace.'
    :'Al momento, questa offerta su {market} ha un prezzo nella media rispetto agli altri {count} marketplace.';
  // The assessed offer belongs to the marketplace selected in the search form.
  // Its official label (e.g. Amazon.it, Amazon.de) comes from the shared PHP catalogue.
  // sampleSize includes that marketplace: count only OTHER verified marketplaces.
  const selectedMarketplace=byCode.get(boot.market)?.label||'Amazon';
  const title=msg(titleKey,titleFallback)
    .replaceAll('{market}',selectedMarketplace)
    .replaceAll('{count}',String(evaluation.sampleSize-1));
  const basis=msg(evaluation.basis==='total'?'priceBasisTotal':'priceBasisItem',evaluation.basis==='total'?'Totale consegnato':'Prezzo prodotto');
  const head=text('div','','df-watch-price-head');
  head.append(text('h4',title,'df-watch-price-title'));
  const track=text('div','','df-watch-price-track');track.style.setProperty('--df-watch-position',`${evaluation.position.toFixed(1)}%`);
  track.setAttribute('role','img');track.setAttribute('aria-label',`${title}: ${formatEUR(evaluation.sourceValueEur)}, ${basis}; ${evaluation.sampleSize} ${msg('priceMarketSample','marketplace')}`);
  const amount=text('span',formatEUR(evaluation.sourceValueEur),'df-watch-price-value');
  const cursor=text('span','','df-watch-price-cursor');
  track.append(text('span','','df-watch-price-zone df-watch-price-zone--good'),
    text('span','','df-watch-price-zone df-watch-price-zone--average'),
    text('span','','df-watch-price-zone df-watch-price-zone--high'),amount,cursor);
  const labels=text('div','','df-watch-price-labels');
  labels.append(text('span',msg('priceGood','Prezzo basso')),
    text('span',msg('priceAverage','Prezzo medio')),
    text('span',msg('priceHigh','Prezzo alto')));
  container.append(head,track,labels);container.hidden=false;
}

function updateCard(card){
  const trs=[...card.querySelectorAll('.df-card-table tbody tr')];
  const priced=trs.filter(x=>x.dataset.priceVerified==='true'&&hasAmount(x.dataset.priceEur));
  const allComplete=priced.length>=2&&priced.every(x=>x.dataset.totalVerified==='true'&&hasAmount(x.dataset.totalEur));
  // Remove the entire Total column when no *visible, verified* offer has a total.
  // Each card makes this decision independently; no value is inferred as zero.
  const showTotal=priced.some(x=>x.dataset.totalVerified==='true'&&hasAmount(x.dataset.totalEur));
  const priceTable=card.querySelector('.df-card-table');
  priceTable.classList.toggle('df-table-has-total',showTotal);
  priceTable.querySelectorAll('.df-total').forEach(cell=>{cell.hidden=!showTotal;});
  const measure=tr=>Number(allComplete?tr.dataset.totalEur:tr.dataset.priceEur);
  const sorted=priced.slice().sort((a,b)=>measure(a)-measure(b));
  const tbody=card.querySelector('.df-card-table tbody');[...sorted,...trs.filter(x=>!priced.includes(x))].forEach(tr=>tbody.appendChild(tr));
  const source=priced.find(x=>x.dataset.market===boot.market);
  // Best Price Finder 2.3.1: signed (candidate - current store) amount with
  // percentage on a second line, green for cheaper and red for dearer offers.
  // Unlike BPF, both operands must share the same *verified* basis: either
  // all item prices or all delivered totals (never total vs item price).
  const diffSummary=logic.summarize(trs.map(row=>({
    market:row.dataset.market,priceVerified:row.dataset.priceVerified==='true',priceEur:row.dataset.priceEur,
    totalVerified:row.dataset.totalVerified==='true',totalEur:row.dataset.totalEur,
    couponVerified:row.dataset.couponVerified==='true',shippingVerified:row.dataset.shippingVerified==='true'
  })),boot.market);
  for(const tr of trs){
    const cell=tr.querySelector('.df-difference');
    cell.replaceChildren();cell.textContent='—';cell.removeAttribute('title');
    if(tr.dataset.priceVerified!=='true'||!source||!Object.hasOwn(diffSummary.differences,tr.dataset.market)){
      if(tr.dataset.market===boot.market&&source)cell.textContent='-';
      continue;
    }
    const detail=logic.differenceDetail(diffSummary,tr.dataset.market);
    if(!detail||detail.valueEur===0){cell.textContent=detail?'-':'—';continue;}
    const sign=detail.valueEur<0?'-':'+';
    const wrap=text('span','','price-difference-container df-difference-detail-trigger '+(detail.valueEur<0?'price-difference--positive':'price-difference--negative'));
    wrap.appendChild(text('span',sign+formatEUR(Math.abs(detail.valueEur)),'price-difference-amount'));
    if(detail.percent!==null)wrap.appendChild(text('span',sign+detail.percent+'%','percentage-text'));
    cell.replaceChildren(wrap);
    // Difference is candidate minus selected source market, not the mean of
    // every store. A native title explains the exact reference; click bubbles.
    const basis=msg(allComplete?'differenceTotalTitle':'differencePriceTitle',
      allComplete?'Differenza sul totale verificato rispetto a {market}.':'Differenza sul prezzo del prodotto rispetto a {market}; spedizione e coupon esclusi.');
    wrap.title=basis.replaceAll('{market}',byCode.get(boot.market)?.label||boot.market);
  }
  const best=sorted.length>1?sorted[0]:null;
  card.dataset.compareMode=allComplete?'total':'product_price';
  updateOfferInsight(card,priced,sorted,source,allComplete);
  updateSavingsBanner(card,sorted,source,allComplete);
  updateComparisonStatus(card,priced);
  renderPricePosition(card,sorted);
  trs.forEach(tr=>{
    const isBest=tr===best;
    tr.classList.toggle('df-lowest-product-price',isBest);
    const badge=tr.querySelector('.df-best-badge');
    if(badge){badge.hidden=!isBest;badge.replaceChildren();if(isBest)badge.append(bpfIcon('trophy'),text('span',msg(allComplete?'bestTotalBadge':'bestPriceBadge',allComplete?'Miglior totale':'Miglior prezzo'),'df-best-badge-label'));}
  });
  const title=card.querySelector('.df-title-button');if(title)title.dataset.targetMarket=best?.dataset.market||priced[0]?.dataset.market||boot.market;
  card.dataset.visibleOffers=String(priced.length);card.dataset.compareMode=allComplete?'total':'product_price';
  const table=card.querySelector('.df-table-wrap');table.hidden=!priced.length&&card.dataset.unpricedExpanded!=='true';
  if(state.phase==='done')trs.forEach(tr=>{
    if(tr.dataset.priceVerified!=='true')tr.hidden=!(card.dataset.unpricedExpanded==='true'&&state.targetMarkets.includes(tr.dataset.market));
  });
  const hint=card.querySelector('.df-card-caption');
  if(hint){hint.hidden=!priced.length;hint.textContent=allComplete?msg('totalComparisonNote','Confronto sul totale verificato in euro.'):showTotal?msg('partialTotalComparisonNote','Il totale è indicato solo per le offerte con costi verificati. Le differenze restano basate sul prezzo del prodotto.'):msg('comparisonNote','Confronto sul prezzo in euro. Il totale richiede coupon e spedizione verificati.');}

  const waiting=card.querySelector('.df-card-waiting');if(waiting)waiting.hidden=!!priced.length;
  // The unavailable marketplace rows now replace redundant search CTAs.
  const others=card.querySelector('.df-manual-searches');
  if(others){others.replaceChildren();others.hidden=true;}
}
function addProductInfo(card,item){
  const title=typeof item.title==='string'?item.title.trim():'';
  if(title){const name=card.querySelector('.df-title-button');if(name)name.textContent=title;card.dataset.identified='true';}
  const url=photo(item.image);if(url){const box=card.querySelector('.df-product-visual');if(box){box.hidden=false;let img=box.querySelector('img');if(!img){img=document.createElement('img');img.loading='lazy';img.decoding='async';img.width=200;img.height=165;box.replaceChildren(img)}
      img.alt=(title||card.querySelector('.df-title-button')?.textContent||'').slice(0,180);img.src=url;}}
  const reviews=trustedReview(item);if(reviews){const node=card.querySelector('.df-rating');node.replaceChildren();
    const stars=text('span','★★★★★','df-stars');stars.setAttribute('aria-label',`${reviews.rating} / 5`);
    const filled=text('span','★★★★★','df-stars-filled');filled.style.width=`${Math.round(reviews.rating/5*100)}%`;stars.appendChild(filled);node.append(stars,text('span',reviews.rating.toFixed(1).replace('.',','),'df-rating-value'));
    if(reviews.count!==null)node.appendChild(text('span',`(${new Intl.NumberFormat(boot.lang||'it').format(reviews.count)})`,'df-review-count'));}
}
function renderCard(item){
  const asin=String(item?.asin||'').toUpperCase();if(!/^[A-Z0-9]{10}$/.test(asin))return null;
  const card=document.createElement('article');card.className='df-item';card.dataset.asin=asin;card.dataset.unpricedExpanded='false';
  const visual=text('div','','df-product-visual');visual.hidden=true;card.appendChild(visual);
  const info=text('div','','df-item-info');const heading=text('h3','','df-item-title');
  const title=button(String(item.title||msg('productGeneric','Visualizza su Amazon')),'df-title-button',()=>{
    const code=title.dataset.targetMarket||boot.market;const tr=card.querySelector(`.df-card-table tbody tr[data-market="${code}"]`);
    openProduct(code,tr?.dataset.productAsin||asin,!!tr && tr.dataset.priceVerified==='true');
  });heading.appendChild(title);info.appendChild(heading);
  info.appendChild(text('div','','df-rating'));card.appendChild(info);
  const tableWrap=text('div','','df-table-wrap');tableWrap.tabIndex=0;tableWrap.setAttribute('role','region');tableWrap.setAttribute('aria-label',msg('tableScrollLabel','Tabella prezzi: scorri orizzontalmente per vedere tutti i marketplace'));const table=text('table','','df-card-table');table.setAttribute('aria-label',msg('tableTitle','Confronto prezzi'));
  const thead=document.createElement('thead'),row=document.createElement('tr');
  [[msg('countryShort','Paese'),msg('store','Marketplace'),'df-country-head'],
   [msg('shippingShort','Sped.'),msg('shippingHeader','Spedizione'),'df-shipping-head'],
   [msg('discountShort','Sconto'),msg('amazonDiscount','Sconto Amazon'),'df-discount-head'],
   [msg('price','Prezzo'),msg('price','Prezzo'),'df-price-head'],
   [msg('totalShort','Tot.'),msg('totalHeader','Totale'),'df-total'],
   [msg('differenceHeader','Differenza'),msg('differenceHeader','Differenza'),'df-difference-head']].forEach(([short,full,cls])=>{
     const th=text('th','',cls);th.scope='col';th.setAttribute('aria-label',full);th.title=full;
     if(cls==='df-difference-head'){
       th.append(text('span',short,'df-diff-long'),text('span',msg('differenceHeaderShort','Diff.'),'df-diff-short'));
     }else th.textContent=short;
     row.appendChild(th);
   });
  thead.appendChild(row);table.appendChild(thead);const tbody=document.createElement('tbody');
  (boot.rows||[]).forEach(m=>tbody.appendChild(addOfferRow(m,asin)));table.appendChild(tbody);tableWrap.appendChild(table);
  const insight=text('div','','df-insight-banner');insight.hidden=true;card.appendChild(insight);
  const savings=text('div','','df-savings-banner');savings.hidden=true;card.appendChild(savings);
  const status=text('div','','df-comparison-status');status.setAttribute('role','status');status.setAttribute('aria-live','polite');card.appendChild(status);
  // Exactly one always-visible comparison table: no duplicate quick view
  // and no disclosure requiring another click to see costs and savings.
  const scrollLabels={it:'Scorri la tabella verso destra per vedere tutte le colonne →',en:'Scroll right to see all columns →',de:'Nach rechts scrollen, um alle Spalten zu sehen →',fr:'Faites défiler vers la droite pour voir toutes les colonnes →',es:'Desplázate a la derecha para ver todas las columnas →'};
  const scrollHint=text('p',scrollLabels[boot.lang]||scrollLabels.it,'df-table-mobile-note');
  card.append(scrollHint,tableWrap);
  const updateTableOverflow=()=>{
    if(!tableWrap.isConnected)return;
    const over=table.scrollWidth>tableWrap.clientWidth+2;
    scrollHint.classList.toggle('is-visible',over);
    tableWrap.tabIndex=over?0:-1;
    tableWrap.setAttribute('aria-label',over?(msg('tableScrollLabel','Tabella prezzi: scorri orizzontalmente per vedere tutti i marketplace')):msg('tableTitle','Confronto prezzi'));
  };
  if(typeof ResizeObserver!=='undefined'){
    const observer=new ResizeObserver(updateTableOverflow);
    observer.observe(tableWrap);observer.observe(table);
  }else window.addEventListener('resize',updateTableOverflow,{passive:true});
  requestAnimationFrame(updateTableOverflow);
  const position=text('section','','df-price-position');position.hidden=true;card.appendChild(position);
  const caption=text('p','','df-card-caption');caption.hidden=true;card.appendChild(caption);
  const manual=text('div','','df-manual-searches');manual.hidden=true;card.appendChild(manual);
  const waiting=text('p','','df-card-waiting');waiting.hidden=true;card.appendChild(waiting);
  gallery.appendChild(card);state.cards.set(asin,card);addProductInfo(card,item);updateCard(card);return card;
}
function renderCards(items){gallery.replaceChildren();state.cards.clear();const seen=new Set(),asins=[];
  for(const item of items){const asin=String(item?.asin||'').toUpperCase();if(!/^[A-Z0-9]{10}$/.test(asin)||seen.has(asin))continue;seen.add(asin);
    if(renderCard(item))asins.push(asin);if(asins.length>=10)break;
  }return asins;
}
function fillPrices(data){
  if(!data?.ok||!Array.isArray(data.countries))return;
  for(const country of data.countries){if(country.state!=='completed'||!country.items)continue;
    for(const [asin,offer] of Object.entries(country.items)){
      const card=state.cards.get(asin);if(!card||!offer||typeof offer!=='object')continue;
      // The server only returns metadata for the exact matching ASIN.
      if(boot.type==='asin' && offer.title && !card.dataset.identified)addProductInfo(card,offer);
      const tr=card.querySelector(`.df-card-table tbody tr[data-market="${country.market}"]`);setPrice(tr,offer,'getitems');
    }
  }
  for(const card of state.cards.values())updateCard(card);
}
function finalize(){
  let shown=0;
  for(const card of state.cards.values()){
    const priced=Number(card.dataset.visibleOffers||'0')>0;
    const identifiable=card.dataset.identified==='true';
    const keep=priced || (boot.type==='asin'&&(identifiable||!boot.batchEnabled));
    card.hidden=!keep;
    if(!keep)continue;shown++;
    const waiting=card.querySelector('.df-card-waiting');if(waiting)waiting.hidden=true;
    if(!priced && boot.type==='asin'){
      const btn=button(msg('viewProduct','Apri su Amazon'),'df-open-original',()=>openProduct(boot.market,card.dataset.asin,false));
      const msgEl=text('p',msg('offerSearchHint','Controlla le offerte direttamente su Amazon.'),'df-no-offer-msg');
      waiting.replaceChildren(msgEl,btn);waiting.hidden=false;
    }
  }
  note(shown?'':msg('noOffersFound','Non abbiamo trovato offerte confrontabili nei marketplace collegati.'));
}
function clearBatchOffers(){
  // Clear *only after a successful new response* so a network failure does not
  // destroy previously visible prices. Never keep stale prices after success.
  for(const card of state.cards.values())for(const tr of card.querySelectorAll('.df-card-table tbody tr')){
    if(!state.targetMarkets.includes(tr.dataset.market))continue;
    for(const prop of ['priceEur','dataSource','productAsin','couponEur','totalEur','priceObservedAt'])delete tr.dataset[prop];
    tr.dataset.priceVerified='false';tr.dataset.shippingVerified='false';
    tr.dataset.couponVerified='false';tr.dataset.totalVerified='false';
    for(const cls of ['df-shipping','df-discount','df-price','df-total','df-difference'])tr.querySelector('.'+cls).textContent='—';
    tr.hidden=true;
    tr.title=msg('rowSearchMarketplace','Cerca il prodotto su questo marketplace');
    const marketAnchor=tr.querySelector('.df-market-link');
    if(marketAnchor)marketAnchor.href=affiliateDestination(tr.dataset.market,card.dataset.asin,false);
    tr.setAttribute('aria-label',`${byCode.get(tr.dataset.market)?.label||tr.dataset.market}: ${tr.title}`);
  }
}
async function batch(asins,refresh=false){
  if(!asins.length||!boot.batchEnabled||state.inFlight)return null;
  state.inFlight=true;
  state.targetMarkets=(boot.rows||[]).map(row=>row.code);
  state.phase='loading';for(const card of state.cards.values())updateCard(card);
  try{
    const {data}=await api('compare-batch.php',{asins,markets:state.targetMarkets,source_market:boot.market,query:boot.type==='keyword'?boot.query.slice(0,120):''});
    if(!data?.ok||!Array.isArray(data.countries)){state.phase='error';return data;}
    if(refresh)clearBatchOffers();
    state.batchResult=data;state.checkedAt=new Date();state.phase='done';
    // Preserve each card's initial collapsed state or the user's disclosure choice on refresh.
    fillPrices(data);return data;
  }catch{state.phase='error';return null;}
  finally{state.inFlight=false;for(const card of state.cards.values())updateCard(card);}
}
// Optional product-level Prime verification against official SearchItems.
// A generic Prime-filtered search can rank results differently from an
// ordinary search; never treat absence from a result page as "not Prime".
// Use exact-ASIN follow-up lookups within a strict per-view API request cap.
// Prime remains an *item-level* signal, not a verified shipping charge.
async function verifySourcePrimeProducts(asins,queryOverride=''){
  if(!asins.length||!boot.catalogEnabled||!(boot.approvedMarkets||[]).includes(boot.market))return;
  const q=String(queryOverride||boot.query||'').trim().slice(0,160);
  if(!q)return;
  const displayed=new Set(asins.map(x=>String(x).toUpperCase()).filter(x=>/^[A-Z0-9]{10}$/.test(x)));
  const unmatched=new Set([...displayed].filter(x=>!state.primeAsins.has(x)));
  if(!unmatched.size)return;
  // 6 additional requests maximum for a keyword search: two generic pages
  // plus four ASIN-targeted follow-ups. This cap protects Amazon API quota.
  // ASIN-only comparisons need only the one exact-ASIN request.
  let requests=0;
  const attempted=new Set();
  const limit=boot.type==='asin'?1:6;
  async function queryPrime(keywords,page=1){
    const key=JSON.stringify([keywords,page]);
    if(requests>=limit||attempted.has(key))return null;
    attempted.add(key);requests++;
    try{
      const {data}=await primeApi({
        market:boot.market,q:keywords,category:'aps',discount:0,page,prime:true
      });
      if(data?.provider!=='creators'||data?.fallback||data?.preview_status!=='ready'
        ||!Array.isArray(data.items))return null;
      return data;
    }catch{return null;}
  }
  function acceptExactMatches(data){
    let changed=false;
    for(const item of data.items){
      const asin=String(item?.asin||'').toUpperCase();
      if(!unmatched.has(asin))continue;
      state.primeAsins.add(asin);
      unmatched.delete(asin);
      const tr=state.cards.get(asin)?.querySelector(`.df-card-table tbody tr[data-market="${boot.market}"]`);
      if(tr?._dfLastOffer&&tr.dataset.priceVerified==='true'){
        changed=setPrice(tr,tr._dfLastOffer,tr.dataset.dataSource||'search')||changed;
      }
    }
    if(changed)for(const card of state.cards.values())updateCard(card);
  }
  if(boot.type==='asin'){
    const data=await queryPrime(q);
    if(data)acceptExactMatches(data);
    return;
  }
  for(let page=1;page<=2&&unmatched.size;page++){
    const data=await queryPrime(q,page);
    if(!data)return; // Unavailable/quota-limited API: no more requests.
    acceptExactMatches(data);
    if(!data.items.length||page*data.items.length>=Number(data.total||Infinity))break;
  }
  // An ASIN can be absent from the top filtered results despite being Prime.
  // Search that precise identifier for up to four remaining cards, never
  // substituting a different ASIN or inferring membership from the title.
  for(const asin of [...unmatched].filter(id=>!attempted.has(JSON.stringify([id,1]))).slice(0,4)){
    const data=await queryPrime(asin);
    if(!data)break;
    acceptExactMatches(data);
  }
}


// v4.2.19: Verify Prime independently in each *approved* foreign marketplace.
// Prime eligibility in IT says nothing about UK, ES, DE or FR. A foreign
// price row is labelled only after a successful official SearchItems request
// for that same marketplace returns the identical ASIN. Price totals remain
// untouched. Capped at 6 extra calls per page (max 3 per foreign market).
async function verifyComparedMarketplacePrimeProducts(){
  if(!boot.batchEnabled||!boot.catalogEnabled)return;
  const approved=new Set(boot.approvedMarkets||[]);
  const codes=(boot.rows||[]).map(m=>m.code)
    .filter(code=>code!==boot.market&&approved.has(code));
  // A limited API quota must be shared fairly. Previously the first two
  // marketplaces could consume all six probes, leaving later approved stores
  // (e.g. UK after DE and ES) unchecked on every ordinary page load.
  const checks=[];
  for(const code of codes){
    const pending=new Map();
    for(const card of state.cards.values()){
      const tr=card.querySelector(`.df-card-table tbody tr[data-market="${code}"]`);
      if(!tr||tr.dataset.priceVerified!=='true'||!tr._dfLastOffer)continue;
      const asin=String(tr.dataset.productAsin||card.dataset.asin||'').toUpperCase();
      if(!/^[A-Z0-9]{10}$/.test(asin))continue;
      if(state.primeMarketAsins.get(code)?.has(asin))continue;
      if(!pending.has(asin))pending.set(asin,[]);
      pending.get(asin).push(tr);
    }
    if(!pending.size)continue;
    const confirmed=state.primeMarketAsins.get(code)||new Set();
    state.primeMarketAsins.set(code,confirmed);
    checks.push({code,pending,confirmed,attempted:new Set(),used:0});
  }
  if(!checks.length)return;
  let remainingRequests=6; // Existing per-view limit; never increase API usage.
  async function probe(check,q){
    if(remainingRequests<=0||check.used>=3||check.unavailable)return false;
    remainingRequests--;check.used++;check.attempted.add(q);
    try{
      const {code:status,data}=await primeApi({
        market:check.code,q,category:'aps',discount:0,page:1,prime:true
      });
      // A quota error affects all marketplaces: do not keep sending probes.
      if(status===429)return null;
      if(data?.provider!=='creators'||data?.fallback||data?.preview_status!=='ready'||!Array.isArray(data.items)){check.unavailable=true;return false;}
      let changed=false;
      for(const item of data.items){
        const asin=String(item?.asin||'').toUpperCase();
        const rows=check.pending.get(asin);
        if(!rows)continue; // Never infer Prime from a different ASIN.
        check.confirmed.add(asin);
        for(const tr of rows){
          if(tr.dataset.priceVerified==='true'&&tr._dfLastOffer)
            changed=setPrice(tr,tr._dfLastOffer,tr.dataset.dataSource||'getitems')||changed;
        }
        check.pending.delete(asin);
      }
      if(changed)for(const card of state.cards.values())updateCard(card);
      return true;
    }catch{check.unavailable=true;return false;}
  }
  // First pass: a chance for EVERY approved marketplace with verified offers.
  // A keyword query may match several displayed ASINs in one SearchItems call.
  for(const check of checks){
    if(!remainingRequests)break;
    const q=boot.type==='keyword'&&boot.query?.trim()
      ? boot.query.trim().slice(0,160) : [...check.pending.keys()][0];
    if(!q)continue;
    if(await probe(check,q)===null)return;
  }
  // Second pass: exact-ASIN follow-ups, distributed round-robin. A marketplace
  // can spend at most three of the six calls, as in the previous release.
  while(remainingRequests>0){
    let attempted=false;
    for(const check of checks){
      if(!remainingRequests)break;
      if(check.unavailable||check.used>=3||!check.pending.size)continue;
      const asin=[...check.pending.keys()].find(id=>!check.attempted.has(id));
      if(!asin)continue;
      attempted=true;
      if(await probe(check,asin)===null)return;
    }
    if(!attempted)break;
  }
}

async function run(){
  if(!gallery||!boot.query?.trim()||boot.type==='invalid')return;
  if(boot.type==='asin'){
    note(msg('catalogChecking','Cerco il prodotto…'));
    if(!boot.batchEnabled){
      // Offline / not-yet-licensed mode: render manual searches across Europe
      // without making any Creators API request or claiming verified offers.
      renderCards([{asin:boot.asin}]);
      state.targetMarkets=(boot.rows||[]).map(row=>row.code);
      state.batchResult={countries:state.targetMarkets.map(code=>({market:code,state:'not_authorized',items:{}}))};
      state.phase='done';
      for(const card of state.cards.values()){
        updateCard(card);
      }
      finalize();note('');return;
    }
    renderCards([{asin:boot.asin}]);
    await batch([boot.asin]);
    // Strict-ASIN SearchItems fallback: one extra call only if GetItems returned
    // no identifiable product in any approved market. Never substitute an ASIN.
    const card=state.cards.get(boot.asin);
    if(card && !card.dataset.identified && Number(card.dataset.visibleOffers||'0')===0
       && boot.catalogEnabled && (boot.approvedMarkets||[]).includes(boot.market)){
      try{
        const {data}=await api('search.php',{market:boot.market,q:boot.asin,category:'aps',discount:0,page:1});
        if(data?.provider==='creators'&&data?.preview_status==='ready'&&Array.isArray(data.items)){
          const exact=data.items.find(item=>String(item?.asin||'').toUpperCase()===boot.asin);
          if(exact){addProductInfo(card,exact);setPrice(card.querySelector(`.df-card-table tbody tr[data-market="${boot.market}"]`),exact.price,'search');updateCard(card);}
        }
      }catch{/* no catalogue match; public response stays clean */}
    }
    // A direct-ASIN comparison can also attempt an exact-identity Prime lookup.
    // If Amazon does not return the same ASIN, no Prime claim is made.
    // Do not race SearchItems against GetItems for the same API budget.
    void verifySourcePrimeProducts([boot.asin],boot.asin)
      .then(()=>verifyComparedMarketplacePrimeProducts());
    finalize();return;
  }
  if(boot.type!=='keyword')return;
  if(!boot.catalogEnabled||!(boot.approvedMarkets||[]).includes(boot.market)){
    note(msg('catalogUnavailable','Ricerca temporaneamente non disponibile.'));return;
  }
  note(msg('catalogChecking','Cerco i prodotti…'));
  try{
    const {data}=await api('search.php',{market:boot.market,q:boot.query.slice(0,160),category:'aps',discount:0,page:1});
    if(data?.provider!=='creators'||data?.preview_status!=='ready'||!Array.isArray(data.items)){
      state.phase='error';finalize();return;
    }
    if(!data.items.length){state.phase='done';note(msg('noOffersFound','Nessun prodotto trovato.'));return;}
    const asins=renderCards(data.items);
    if(boot.batchEnabled)for(const item of data.items){
      const card=state.cards.get(String(item.asin||'').toUpperCase());if(!card)continue;
      const tr=card.querySelector(`.df-card-table tbody tr[data-market="${boot.market}"]`);setPrice(tr,{...item.price,asin:item.asin,saving_percent:item.saving_percent},'search');updateCard(card);
    }
    if(!boot.batchEnabled){state.phase='error';for(const card of state.cards.values())updateCard(card);}
    // Prime availability is optional and must never block prices. In the
    // previous build SearchItems launched concurrently with the comparison
    // GetItems batch, competing for the same rate budget on a cold load.
    await batch(asins);finalize();
    void verifySourcePrimeProducts(asins)
      .then(()=>verifyComparedMarketplacePrimeProducts());
  }catch{state.phase='error';for(const card of state.cards.values())updateCard(card);finalize();}
}
// Marketplace picker — mirrors primary search form.
const picker=el('compareMarketPicker'),menu=el('compareMarketMenu'),pickerText=el('compareMarketLabel'),flag=el('compareMarketFlag');
function closeMarket(){menu.hidden=true;picker.setAttribute('aria-expanded','false')}
function refreshPicker(){const x=market.selectedOptions[0];pickerText.textContent=x?.textContent||market.value;flag.src=`${ASSET_BASE}img/flags/${byCode.get(market.value)?.flag||'it'}.svg`;[...menu.children].forEach(c=>c.setAttribute('aria-selected',String(c.dataset.market===market.value)));
}
for(const option of market.options){const b=button(option.textContent,'',()=>{market.value=option.value;market.dispatchEvent(new Event('change',{bubbles:true}));refreshPicker();closeMarket();picker.focus()});b.dataset.market=option.value;b.role='option';b.setAttribute('aria-selected',String(option.selected));const img=document.createElement('img');img.src=`${ASSET_BASE}img/flags/${byCode.get(option.value)?.flag||'it'}.svg`;img.alt='';b.prepend(img);menu.appendChild(b)}
picker.addEventListener('click',()=>{menu.hidden=!menu.hidden;picker.setAttribute('aria-expanded',String(!menu.hidden))});
picker.addEventListener('keydown',e=>{if(e.key==='Escape'){closeMarket();picker.focus()}else if(e.key==='ArrowDown'){e.preventDefault();menu.hidden=false;picker.setAttribute('aria-expanded','true');menu.querySelector('[aria-selected="true"]')?.focus()}});
menu.addEventListener('keydown',e=>{if(e.key==='Escape'){closeMarket();picker.focus()}});
document.addEventListener('click',e=>{if(!e.target.closest('.df-market-control'))closeMarket()});refreshPicker();
// Autocomplete delegated to the shared Search suggestions service.
let timer=0,seq=0,selected=-1,candidates=[];
function clear(){suggestions.hidden=true;suggestions.replaceChildren();input.setAttribute('aria-expanded','false');selected=-1;candidates=[]}
function pick(i){if(!candidates[i])return;input.value=candidates[i];clear();input.focus()}
async function suggest(){const q=input.value.trim(),n=++seq;if(q.length<2||q.length>160||identifier(q)){clear();return}
 try{const r=await fetch(`${boot.suggestionsUrl||'/search/suggestions.php'}?market=${encodeURIComponent(market.value)}&q=${encodeURIComponent(q)}`,{cache:'no-store'});const j=r.ok?await r.json():{};if(n!==seq||input.value.trim()!==q)return;
 candidates=Array.isArray(j.suggestions)?j.suggestions.filter(v=>typeof v==='string'&&v.trim()).slice(0,8):[];
 suggestions.replaceChildren();candidates.forEach((v,i)=>{const b=button(v,'',()=>pick(i));b.role='option';b.setAttribute('aria-selected','false');b.addEventListener('mousedown',e=>e.preventDefault());suggestions.appendChild(b)});
 if (!candidates.length) {
   const hint=text('div',r.status===429
     ? 'Troppi tentativi di suggerimento. Puoi comunque cercare il prodotto.'
     : 'Nessun suggerimento disponibile. Puoi comunque cercare il prodotto.',
     'df-suggestions-info');
   suggestions.appendChild(hint);
 }
 suggestions.hidden=false;input.setAttribute('aria-expanded',String(!!candidates.length));
 }catch{if(n===seq){clear();suggestions.appendChild(text('div','Suggerimenti temporaneamente non disponibili. Puoi comunque avviare la ricerca.','df-suggestions-info'));suggestions.hidden=false}}
}
if(!input.value.trim()) {
 try {const draft=window.sessionStorage.getItem('dfCompareDraft');if(draft)input.value=draft;}catch(_e){}
} else {
 try {window.sessionStorage.removeItem('dfCompareDraft');}catch(_e){}
}
input.addEventListener('input',()=>{clearTimeout(timer);seq++;clear();timer=setTimeout(suggest,260)});
market.addEventListener('change',()=>{
 clearTimeout(timer);seq++;clear();
 const localeByMarket={IT:'it',DE:'de',FR:'fr',ES:'es',UK:'en',NL:'nl',PL:'pl'};
 const lang=localeByMarket[String(market.value||'').toUpperCase()];
 if(!lang)return;
 const url=new URL(window.location.href);
 url.searchParams.set('market',market.value.toUpperCase());
 url.searchParams.set('lang',lang);
 url.searchParams.set('ui_lang',lang);
 // Changing the interface locale must not launch a search. Save any draft
 // locally for this tab and restore it on the new-language landing page.
 try {window.sessionStorage.setItem('dfCompareDraft',input.value.trim());}catch(_e){}

 url.searchParams.delete('asin');
 if(!url.searchParams.has('q'))url.searchParams.delete('q');
 window.location.assign(url.pathname+url.search+url.hash);
});
input.addEventListener('keydown',e=>{if(e.key==='Escape'){clear();return}if(suggestions.hidden)return;
 if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();selected=(selected+(e.key==='ArrowDown'?1:-1)+candidates.length)%candidates.length;[...suggestions.children].forEach((b,i)=>b.setAttribute('aria-selected',String(i===selected)))}
 if(e.key==='Enter'&&selected>=0){e.preventDefault();pick(selected)}});
document.addEventListener('click',e=>{if(!e.target.closest('#compareForm'))clear()});
run();
})();
