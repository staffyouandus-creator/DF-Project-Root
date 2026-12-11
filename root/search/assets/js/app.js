(() => {
  'use strict';

  const BOOT=window.DF_BOOTSTRAP||{};
  const VERSION=BOOT.version||'4.3.16';
  const SERVER_LANG=BOOT.lang||'it';
  const STORAGE={prefs:'df-amz-prefs-v25',recent:'df-amz-recent-v23',theme:'df-theme',lang:'df-language'};
  const LEGACY_STORAGE={prefs:'df-amz-prefs-v24'};
  const markets=BOOT.markets||{};
  const countryNames=BOOT.countryNames||{};
  const categories=BOOT.categories||{};
  const specialCategoryParams=BOOT.specialCategoryParams||{};
  const extraCategories=BOOT.extraCategories||{};
  const fallbackCategories=BOOT.fallbackCategories||{};
  const rating4Ids=BOOT.rating4Ids||{};
  const primeFilterIds=BOOT.primeFilterIds||{};
  const advancedFilterCapabilities=BOOT.advancedFilterCapabilities||{};
  const validConditions=new Set(['New','Used','Refurbished']);
  const texts={[SERVER_LANG]:BOOT.texts||{}};
  const languageMeta=BOOT.languageMeta||{};
  const deviceAllCategories=BOOT.deviceAllCategories||{};
  const fallbackSuggestions=Array.isArray(BOOT.fallbackSuggestions)?BOOT.fallbackSuggestions:[];

  const $=id=>document.getElementById(id);
  const els={languagePicker:$('languagePicker'),languageLabel:$('languagePickerLabel'),languageFlag:$('languageFlag'),languageMenu:$('languageMenu'),theme:$('themeToggle'),marketPicker:$('marketPicker'),marketFlag:$('marketFlag'),marketPickerLabel:$('marketPickerLabel'),marketMenu:$('marketMenu'),category:$('categorySelect'),keyword:$('keywordInput'),keywordTooltip:$('keywordTooltip'),suggestionsPanel:$('suggestionsPanel'),suggestionsList:$('suggestionsList'),suggestionsEmpty:$('suggestionsEmpty'),suggestionSpinner:$('suggestionSpinner'),discount:$('discountRange'),discountOut:$('discountOutput'),presets:$('discountPresets'),rating:$('ratingSelect'),prime:$('primeOnly'),primeHint:$('primeHint'),sort:$('sortSelect'),shipping:$('shippingFree'),condition:$('conditionSelect'),deal:$('dealSelect'),globalStore:$('globalStoreOnly'),filterSupportNote:$('filterSupportNote'),validation:$('validationMessage'),summary:$('summaryText'),search:$('searchLink'),affiliate:$('affiliateStatement'),affiliateNote:document.querySelector('.affiliate-note'),share:$('shareBtn'),reset:$('resetBtn'),otherMarkets:$('otherMarkets'),marketSearchTooltip:$('marketSearchTooltip'),footerAffiliate:$('footerAffiliateStatement'),toast:$('toast'),deviceMarketFlag:$('deviceMarketFlag'),deviceMarketLabel:$('deviceMarketLabel'),deviceKeywordPreview:$('deviceKeywordPreview'),deviceCategoryLabel:$('deviceCategoryLabel'),deviceDiscountProgress:$('deviceDiscountProgress'),deviceDiscountThumb:$('deviceDiscountThumb'),deviceDiscountBadge:$('deviceDiscountBadge'),deviceSortLabel:$('deviceSortLabel'),devicePrimeToggle:$('devicePrimeToggle'),devicePrimeCard:$('devicePrimeCard'),deviceRatingLabel:$('deviceRatingLabel'),deviceSavedQuery:$('deviceSavedQuery'),deviceSavedMeta:$('deviceSavedMeta'),deviceUtilityMarketFlag:$('deviceUtilityMarketFlag'),deviceUtilityMarketLabel:$('deviceUtilityMarketLabel'),deviceUtilityDiscount:$('deviceUtilityDiscount'),deviceUtilityRating:$('deviceUtilityRating'),contactForm:$('contactForm'),contactSubmit:$('contactSubmit'),contactStatus:$('contactStatus'),contactToggle:$('contactToggle'),expandedContactForm:$('expandedContactForm'),legacyContactBox:document.querySelector('.legacy-contact-box'),shippingHint:$('shippingHint'),globalStoreHint:$('globalStoreHint')};
  let state={lang:'it',market:'IT',category:'aps',q:'',discount:20,rating:'',prime:false,sort:'relevanceblender',shipping:'',condition:'',deal:'',globalStore:false};
  let toastTimer=null,suggestionTimer=null,suggestionRequest=0,activeSuggestion=-1,currentSuggestions=[];
  let inlineSearchStarted=false;
  const suggestionCache=new Map();

  const clamp=(n,a,b)=>Math.max(a,Math.min(b,n));
  const safeJson=(s,fallback)=>{try{return JSON.parse(s)}catch{return fallback}};
  const getStored=(k,f)=>safeJson(localStorage.getItem(k)||'',f);
  const setStored=(k,v)=>localStorage.setItem(k,JSON.stringify(v));
  const getPlain=(k,f='')=>localStorage.getItem(k)||f;
  const setPlain=(k,v)=>localStorage.setItem(k,v);
  const escapeHtml=s=>String(s).replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));

  function migrateStorage(){
    if(!localStorage.getItem(STORAGE.prefs)&&localStorage.getItem(LEGACY_STORAGE.prefs)){
      const p=getStored(LEGACY_STORAGE.prefs,{});setStored(STORAGE.prefs,{market:p.market,category:p.category,discount:p.discount,sort:p.sort,rating:'',prime:false});
    }
  }

  function allCategories(code){const base=categories[code]||(fallbackCategories[state.lang]||fallbackCategories.en);return [...base,...(extraCategories[code]||[])]}
  function hasCategory(code,val){return allCategories(code).some(([v])=>v===val)}

  function detectLang(){return SERVER_LANG}
  function writeLanguageCookie(lang){const name=BOOT.languageCookieName||'df_language',path=BOOT.languageCookiePath||'/';document.cookie=`${encodeURIComponent(name)}=${encodeURIComponent(lang)};path=${path};max-age=31536000;SameSite=Lax${location.protocol==='https:'?';Secure':''}`}
  async function loadLocale(lang){const r=await fetch(`locale.php?lang=${encodeURIComponent(lang)}`,{headers:{Accept:'application/json'},cache:'no-store'});if(!r.ok)throw new Error('locale');const data=await r.json();if(!data||data.lang!==lang||!data.texts)throw new Error('locale');texts[lang]=data.texts;countryNames[lang]=data.countryNames||{};fallbackCategories[lang]=data.fallbackCategories||[];deviceAllCategories[lang]=data.deviceAllCategories||'';return data}
  function detectMarket(lang){const stored=getStored(STORAGE.prefs,{}).market;if(markets[stored])return stored;const map={it:'IT',de:'DE',fr:'FR',es:'ES',en:'UK',nl:'NL',pl:'PL'};return map[lang]||'IT'}
  function initTheme(){if(document.body.classList.contains('df-search-portal')){document.documentElement.dataset.theme='light';return}const saved=getPlain(STORAGE.theme);const dark=saved?saved==='dark':matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.dataset.theme=dark?'dark':'light';syncThemeIcon()}
  function syncThemeIcon(){const i=els.theme?.querySelector('[data-theme-icon]');if(i)i.dataset.mode=document.documentElement.dataset.theme==='dark'?'dark':'light'}
  function toggleTheme(){const next=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=next;setPlain(STORAGE.theme,next);syncThemeIcon()}

  function syncPortalSearchCta(){
    if(!document.body.classList.contains('df-search-portal'))return;
    const label=els.search?.querySelector('.df-search-main-label');
    const byLang={it:'Mostra risultati',en:'Show results',de:'Ergebnisse anzeigen',es:'Mostrar resultados',fr:'Afficher les résultats',nl:'Resultaten tonen',pl:'Pokaż wyniki'};
    if(label)label.textContent=byLang[state.lang]||byLang.it;
  }
  function applyI18n(meta={}){
    const t=texts[state.lang]||texts[SERVER_LANG];
    document.documentElement.lang=state.lang;
    document.querySelectorAll('[data-compare-link]').forEach(a=>{a.href=`${BOOT.compareUrl||'/compare/'}?lang=${encodeURIComponent(state.lang)}`;});
    document.querySelectorAll('.df-shared-header a[href*="?lang="],.df-shared-footer a[href*="?lang="]').forEach(a=>{
      const u=new URL(a.href,location.href);u.searchParams.set('lang',state.lang);a.href=u.toString();
    });
    updateCompareInput();syncPortalSearchCta();
    document.title=t.title||document.title;
    const metaDescription=document.querySelector('meta[name="description"]');if(metaDescription&&t.description)metaDescription.content=t.description;
    const ogTitle=document.querySelector('meta[property="og:title"]');if(ogTitle&&t.title)ogTitle.content=t.title;
    const ogDescription=document.querySelector('meta[property="og:description"]');if(ogDescription&&t.description)ogDescription.content=t.description;
    const ogLocale=document.querySelector('meta[property="og:locale"]');if(ogLocale&&meta.ogLocale)ogLocale.content=meta.ogLocale;
    const twitterTitle=document.querySelector('meta[name="twitter:title"]');if(twitterTitle&&t.title)twitterTitle.content=t.title;
    const twitterDescription=document.querySelector('meta[name="twitter:description"]');if(twitterDescription&&t.description)twitterDescription.content=t.description;
    document.querySelectorAll('[data-i18n]').forEach(el=>{const v=t[el.dataset.i18n];if(v!=null)el.innerHTML=v});
    document.querySelectorAll('[data-i18n-placeholder]').forEach(el=>{const v=t[el.dataset.i18nPlaceholder];if(v!=null)el.placeholder=v});
    document.querySelectorAll('[data-i18n-aria-label]').forEach(el=>{const v=t[el.dataset.i18nAriaLabel];if(v!=null)el.setAttribute('aria-label',v)});
    document.querySelectorAll('[data-i18n-title]').forEach(el=>{const v=t[el.dataset.i18nTitle];if(v!=null)el.setAttribute('title',v)});
    if(els.affiliate)els.affiliate.textContent=t.affiliate||els.affiliate.textContent;
    /* The shared footer disclosure is localized server-side; do not overwrite it with legacy translations. */
    renderLanguageMenu();renderCategories()
    if(els.contactSubmit&&t.contactSend)els.contactSubmit.textContent=t.contactSend;
    updateAll();
  }

  function renderLanguageMenu(){
    if(!els.languageMenu)return;
    els.languageMenu.querySelectorAll('[data-lang]').forEach(btn=>btn.setAttribute('aria-current',btn.dataset.lang===state.lang?'true':'false'));
    const meta=languageMeta[state.lang]||languageMeta.it;
    if(els.languageLabel)els.languageLabel.textContent=state.lang.toUpperCase();
    if(els.languageFlag){els.languageFlag.src=`assets/img/flags/${meta.flag}.svg`;els.languageFlag.alt=meta.label;}
  }
  function setLanguageMenu(open){if(!els.languageMenu)return;els.languageMenu.hidden=!open;els.languagePicker?.setAttribute('aria-expanded',String(open));if(open){setMarketMenu(false);hideSuggestions()}}
  async function changeLanguage(lang){
    if(!languageMeta[lang]||lang===state.lang){setLanguageMenu(false);return}
    setLanguageMenu(false);
    try{
      const data=await loadLocale(lang);
      state.lang=lang;
      setPlain(STORAGE.lang,lang);
      writeLanguageCookie(lang);
      // Keep browser URL and rendered canonical in sync after AJAX translation.
      const u=new URL(location.href);
      if(lang==='it')u.searchParams.delete('lang');else u.searchParams.set('lang',lang);
      history.replaceState(history.state,'',u.pathname+u.search+u.hash);
      const canonical=new URL(location.pathname,location.origin);
      if(lang!=='it')canonical.searchParams.set('lang',lang);
      const canonicalEl=document.querySelector('link[rel="canonical"]');
      if(canonicalEl)canonicalEl.href=canonical.href;
      const ogUrl=document.querySelector('meta[property="og:url"]');if(ogUrl)ogUrl.content=canonical.href;
      applyI18n({ogLocale:data.ogLocale||''});
    }catch(_){
      setPlain(STORAGE.lang,lang);
      writeLanguageCookie(lang);
      const u=new URL(location.href);u.searchParams.delete('lang');location.assign(`${u.pathname}${u.search}${u.hash}`);
    }
  }


  function renderMarketMenu(){
    els.marketMenu.innerHTML=Object.entries(markets).map(([code,m])=>`<button type="button" role="option" data-market="${code}" aria-selected="${code===state.market}"><img src="assets/img/flags/${m.flag}.svg" alt=""><span>${m.label}</span><small>${m.currency}</small></button>`).join('');
    const m=markets[state.market];els.marketFlag.src=`assets/img/flags/${m.flag}.svg`;els.marketFlag.alt=codeToCountry(state.market);els.marketPickerLabel.textContent=m.label;
  }
  function codeToCountry(c){return (countryNames[state.lang]||countryNames.it)[c]||c}
  function setMarketMenu(open){els.marketMenu.hidden=!open;els.marketPicker.setAttribute('aria-expanded',String(open));if(open){setLanguageMenu(false);hideSuggestions()}}
  function renderCategories(){const base=categories[state.market]||(fallbackCategories[state.lang]||fallbackCategories.en),extra=extraCategories[state.market]||[];const t=texts[state.lang]||texts.it;els.category.innerHTML=base.map(([v,l])=>`<option value="${escapeHtml(v)}">${escapeHtml(l)}</option>`).join('')+(extra.length?`<optgroup label="${escapeHtml(t.moreCategories||'More Amazon categories')}">${extra.map(([v,l])=>`<option value="${escapeHtml(v)}">${escapeHtml(l)}</option>`).join('')}</optgroup>`:'');if(!hasCategory(state.market,state.category))state.category='aps';els.category.value=state.category}

  function readState(){state.category=els.category.value;state.q=els.keyword.value.trim().slice(0,160);state.discount=clamp(parseInt(els.discount.value,10)||0,0,80);state.rating=els.rating.value==='4'?'4':'';state.prime=Boolean(els.prime?.checked);state.sort=els.sort.value;state.shipping=els.shipping?.checked?'free':'';state.condition=validConditions.has(els.condition?.value)?els.condition.value:'';state.deal=['daily','savings'].includes(els.deal?.value)?els.deal.value:'';state.globalStore=Boolean(els.globalStore?.checked)}
  function writeState(){renderMarketMenu();renderCategories();els.keyword.value=state.q||'';els.discount.value=String(state.discount);els.discountOut.textContent=state.discount>0?`≥ ${state.discount}%`:'0%';els.rating.value=state.rating==='4'?'4':'';if(els.prime)els.prime.checked=Boolean(state.prime);els.sort.value=[...els.sort.options].some(o=>o.value===state.sort)?state.sort:'relevanceblender';if(els.shipping)els.shipping.checked=state.shipping==='free';if(els.condition)els.condition.value=validConditions.has(state.condition)?state.condition:'';if(els.deal)els.deal.value=['daily','savings'].includes(state.deal)?state.deal:'';if(els.globalStore)els.globalStore.checked=Boolean(state.globalStore);syncAdvancedFilterAvailability();syncPreset()}
  function persist(){setStored(STORAGE.prefs,{market:state.market,category:state.category,discount:state.discount,rating:state.rating,prime:Boolean(state.prime),sort:state.sort,shipping:state.shipping,condition:state.condition,deal:state.deal,globalStore:Boolean(state.globalStore)})}
  function loadPrefs(){const p=getStored(STORAGE.prefs,{});state={...state,...p};if(!markets[state.market])state.market=detectMarket(state.lang);if(!validConditions.has(state.condition))state.condition='';if(!['daily','savings'].includes(state.deal))state.deal='';if(state.shipping!=='free')state.shipping='';state.discount=clamp(Number(state.discount)||0,0,80);state.globalStore=Boolean(state.globalStore)}
  function loadFromUrl(){const p=new URLSearchParams(location.search);if(texts[p.get('lang')])state.lang=p.get('lang');if(markets[p.get('market')])state.market=p.get('market');if(p.has('q'))state.q=p.get('q').slice(0,160);if(p.has('cat'))state.category=p.get('cat');if(p.has('disc'))state.discount=clamp(Number(p.get('disc'))||0,0,80);if(p.get('rating')==='4')state.rating='4';if(p.get('prime')==='1')state.prime=true;if(p.has('sort'))state.sort=p.get('sort');if(p.get('shipping')==='free')state.shipping='free';if(validConditions.has(p.get('condition')))state.condition=p.get('condition');if(['daily','savings'].includes(p.get('deal')))state.deal=p.get('deal');if(p.get('global')==='1')state.globalStore=true}

  function validate(s=state){const t=texts[state.lang];if(!s.q&&s.category==='aps')return{ok:false,msg:t.needSearch,soft:true};return{ok:true,msg:''}}
  function buildAmazonUrl(s=state,marketCode=s.market){const m=markets[marketCode];const u=new URL(`https://www.${m.domain}/s`);const cat=hasCategory(marketCode,s.category)?s.category:'aps',cap=advancedFilterCapabilities[marketCode]||{};if(s.q)u.searchParams.set('k',s.q);const special=specialCategoryParams[marketCode]?.[cat];if(s.globalStore&&cap.globalStore?.searchAlias)u.searchParams.set('i',cap.globalStore.searchAlias);else if(special)Object.entries(special).forEach(([k,v])=>u.searchParams.set(k,v));else if(cat!=='aps')u.searchParams.set('i',cat);if(Number(s.discount)>0)u.searchParams.set('pct-off',`${Number(s.discount)||0}-100`);if(validConditions.has(s.condition))u.searchParams.set('p_n_condition-type',s.condition);const rh=[];if(s.rating==='4'&&rating4Ids[marketCode])rh.push(`p_72:${rating4Ids[marketCode]}`);if(s.prime&&primeFilterIds[marketCode])rh.push(`p_85:${primeFilterIds[marketCode]}`);if(s.shipping==='free'&&cap.freeShipping)rh.push(cap.freeShipping);if(s.deal&&cap.deals?.[s.deal])rh.push(cap.deals[s.deal]);if(s.globalStore&&cap.globalStore?.rh)rh.push(cap.globalStore.rh);if(rh.length)u.searchParams.set('rh',rh.join(','));if(s.sort&&s.sort!=='relevanceblender')u.searchParams.set('s',s.sort);return u.toString()}
  function marketplaceUrl(path,marketCode=state.market){const m=markets[marketCode];return new URL(`https://www.${m.domain}${path}`).toString()}
  function asinDestination(classified,marketCode=state.market,manualSearch=false){
    if(classified?.type!=='asin')return '';
    return window.DealFinderAmazonRouting?.asinUrl(classified.asin,marketCode,markets,manualSearch)||'';
  }
  function handleInvalidProductInput(){
    const t=texts[state.lang]||texts.it;
    const out=$('compareDetection');if(out)out.textContent=t.invalidProductLink;
    els.keyword.focus();
  }
  function applyAffiliateTag(rawUrl,marketCode=state.market){const m=markets[marketCode],u=new URL(rawUrl);u.searchParams.delete('tag');if(m?.tag)u.searchParams.set('tag',m.tag);return u.toString()}
  function openAffiliateUrl(rawUrl,marketCode=state.market){window.open(applyAffiliateTag(rawUrl,marketCode),'_blank','noopener,noreferrer')}
  function makeShareUrl(){const u=new URL(location.origin+location.pathname);const vals={lang:state.lang,market:state.market,q:state.q,cat:state.category,disc:state.discount,rating:state.rating,prime:state.prime?'1':'',sort:state.sort,shipping:state.shipping,condition:state.condition,deal:state.deal,global:state.globalStore?'1':''};Object.entries(vals).forEach(([k,v])=>{if(v!==''&&v!=null)u.searchParams.set(k,String(v))});return u.toString()}
  function categoryLabel(code=state.market,val=state.category){return allCategories(code).find(([v])=>v===val)?.[1]||val}
  function sortLabel(){return[...els.sort.options].find(o=>o.value===state.sort)?.textContent.trim()||state.sort}
  function summaryText(){const t=texts[state.lang],recognized=classifyCompareInput(state.q);if(recognized.type==='asin')return `ASIN: ${recognized.asin} · ${markets[recognized.market||state.market]?.label||state.market} · ${t.asinDetected}`;const parts=[`${t.summary.market}: ${markets[state.market].label}`];if(state.category!=='aps')parts.push(`${t.summary.category}: ${categoryLabel()}`);if(state.q)parts.push(`“${state.q}”`);if(state.discount>0)parts.push(`${t.summary.discount}: ${state.discount}%+`);if(state.rating==='4')parts.push(`${t.summary.rating}: 4★+`);if(state.prime)parts.push(t.summary.prime||'Prime');if(state.shipping==='free')parts.push(t.shippingFree);if(state.condition)parts.push({New:t.conditionNew,Used:t.conditionUsed,Refurbished:t.conditionRefurbished}[state.condition]||state.condition);if(state.deal)parts.push(state.deal==='daily'?t.dealDaily:t.dealSavings);if(state.globalStore)parts.push(t.globalStore);if(state.sort!=='relevanceblender')parts.push(`${t.summary.sort}: ${sortLabel()}`);return parts.join(' · ')}
  function syncPreset(){
    if(els.presets)els.presets.querySelectorAll('button').forEach(b=>b.classList.toggle('is-active',Number(b.dataset.value)===Number(state.discount)));
    if(els.discountOut)els.discountOut.textContent=state.discount>0?`≥ ${state.discount}%`:'0%';
    const min=Number(els.discount.min)||0,max=Number(els.discount.max)||80,val=Number(state.discount)||0,pct=max>min?((val-min)/(max-min))*100:0;
    const progress=Math.max(0,Math.min(100,pct));
    els.discount.style.setProperty('--discount-progress',`${progress.toFixed(2)}%`);
    els.discount.style.setProperty('--discount-badge-left',`${progress.toFixed(2)}%`);
  }
  function syncDevicePreview(){
    const t=texts[state.lang]||texts.it,m=markets[state.market];
    if(els.deviceMarketFlag){els.deviceMarketFlag.src=`assets/img/flags/${m.flag}.svg`;els.deviceMarketFlag.alt=''}
    if(els.deviceMarketLabel)els.deviceMarketLabel.textContent=m.label;
    if(els.deviceKeywordPreview)els.deviceKeywordPreview.textContent=state.q||t.keywordPlaceholder||'';
    if(els.deviceCategoryLabel)els.deviceCategoryLabel.textContent=state.category==='aps'?(deviceAllCategories[state.lang]||deviceAllCategories.it):categoryLabel();
    const min=Number(els.discount.min)||0,max=Number(els.discount.max)||80,val=Number(state.discount)||0,pct=max>min?Math.max(0,Math.min(100,((val-min)/(max-min))*100)):0;
    if(els.deviceDiscountProgress)els.deviceDiscountProgress.style.width=`${pct}%`;
    if(els.deviceDiscountThumb)els.deviceDiscountThumb.style.left=`${pct}%`;
    if(els.deviceDiscountBadge)els.deviceDiscountBadge.textContent=state.discount>0?`≥ ${state.discount}%`:'0%';
    if(els.deviceSortLabel)els.deviceSortLabel.textContent=sortLabel();
    if(els.devicePrimeToggle){els.devicePrimeToggle.classList.toggle('is-on',Boolean(state.prime));els.devicePrimeToggle.classList.toggle('is-disabled',!primeFilterIds[state.market])}
    if(els.devicePrimeCard)els.devicePrimeCard.classList.toggle('is-disabled',!primeFilterIds[state.market]);
    if(els.deviceRatingLabel)els.deviceRatingLabel.textContent=state.rating==='4'?(t.rating4||'4★+'):(t.ratingAny||'—');
    if(els.deviceSavedQuery)els.deviceSavedQuery.textContent=state.q||categoryLabel();
    if(els.deviceSavedMeta)els.deviceSavedMeta.textContent=`${m.label} · ${state.discount}%+${state.prime?' · Prime':''}`;
    if(els.deviceUtilityMarketFlag){els.deviceUtilityMarketFlag.src=`assets/img/flags/${m.flag}.svg`;els.deviceUtilityMarketFlag.alt=''}
    if(els.deviceUtilityMarketLabel)els.deviceUtilityMarketLabel.textContent=m.label;
    if(els.deviceUtilityDiscount)els.deviceUtilityDiscount.textContent=`${state.discount}%`;
    if(els.deviceUtilityRating)els.deviceUtilityRating.textContent=state.rating==='4'?'4★+':'—';
  }
  function syncRatingAvailability(){
    const supported=Boolean(rating4Ids[state.market]);
    const option=els.rating?.querySelector('option[value="4"]');
    if(option)option.disabled=!supported;
    if(!supported&&state.rating==='4'){state.rating='';if(els.rating)els.rating.value=''}
  }
  function syncPrimeAvailability(){
    const supported=Boolean(primeFilterIds[state.market]);
    if(els.prime){els.prime.disabled=!supported;if(!supported){state.prime=false;els.prime.checked=false}}
    if(els.primeHint){const t=texts[state.lang]||texts.it;els.primeHint.textContent=supported?t.primeHint:t.primeUnsupported;els.primeHint.classList.toggle('is-disabled',!supported)}
  }
  function syncAdvancedFilterAvailability(){
    const cap=advancedFilterCapabilities[state.market]||{},t=texts[state.lang]||texts.it;
    if(els.shipping){const supported=Boolean(cap.freeShipping);els.shipping.disabled=!supported;if(!supported){state.shipping='';els.shipping.checked=false}if(els.shippingHint){els.shippingHint.textContent=supported?t.shippingHint:t.shippingUnsupported;els.shippingHint.classList.toggle('is-disabled',!supported)}}
    if(els.deal){const supported=Boolean(cap.deals);els.deal.disabled=!supported;if(!supported){state.deal='';els.deal.value=''}}
    if(els.globalStore){const supported=Boolean(cap.globalStore);els.globalStore.disabled=!supported;if(!supported){state.globalStore=false;els.globalStore.checked=false}else if(state.globalStore&&cap.globalStore?.searchAlias&&state.category!=='aps'){state.category='aps';if(els.category)els.category.value='aps'}if(els.globalStoreHint){els.globalStoreHint.textContent=supported?t.globalStoreHint:t.globalStoreUnsupported;els.globalStoreHint.classList.toggle('is-disabled',!supported)}}
    if(els.condition)els.condition.disabled=false;
    if(els.filterSupportNote){els.filterSupportNote.textContent=t.filterSupportNote;els.filterSupportNote.dataset.market=state.market}
  }

  function renderOtherMarkets(){if(!els.otherMarkets)return;els.otherMarkets.innerHTML=Object.entries(markets).filter(([code])=>code!==state.market).map(([code,m])=>`<button class="market-link" type="button" data-market-open="${code}"><img src="assets/img/flags/${m.flag}.svg" alt=""><span>${m.label}</span><small>${m.currency}</small></button>`).join('')}

  function recent(){return getStored(STORAGE.recent,[]).filter(x=>typeof x==='string')}
  function addRecent(q){if(!q)return;setStored(STORAGE.recent,[q,...recent().filter(x=>x.toLowerCase()!==q.toLowerCase())].slice(0,8))}
  function localFallback(q){const needle=q.toLowerCase();return[...recent(),...fallbackSuggestions].filter((v,i,a)=>a.indexOf(v)===i&&String(v).toLowerCase().includes(needle)).slice(0,8)}
  function highlighted(value,q){const safe=escapeHtml(value),idx=value.toLowerCase().indexOf(q.toLowerCase());if(idx<0||!q)return safe;return `${escapeHtml(value.slice(0,idx))}<strong>${escapeHtml(value.slice(idx,idx+q.length))}</strong>${escapeHtml(value.slice(idx+q.length))}`}
  function renderSuggestions(values,q){currentSuggestions=values;activeSuggestion=-1;els.suggestionsList.innerHTML=values.map((v,i)=>`<button type="button" role="option" id="suggestion-${i}" data-index="${i}" aria-selected="false"><svg class="df-suggestion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg><span>${highlighted(v,q)}</span></button>`).join('');els.suggestionsEmpty.hidden=values.length>0;els.suggestionsPanel.hidden=false;els.keyword.setAttribute('aria-expanded','true')}
  function hideSuggestions(){els.suggestionsPanel.hidden=true;els.keyword.setAttribute('aria-expanded','false');els.keyword.removeAttribute('aria-activedescendant');currentSuggestions=[];activeSuggestion=-1}
  function setSuggestionsLoading(on){els.suggestionSpinner.hidden=!on}
  function updateActiveSuggestion(){els.suggestionsList.querySelectorAll('button').forEach((b,i)=>{const a=i===activeSuggestion;b.classList.toggle('active',a);b.setAttribute('aria-selected',String(a))});if(activeSuggestion>=0){els.keyword.setAttribute('aria-activedescendant',`suggestion-${activeSuggestion}`);els.suggestionsList.querySelector(`#suggestion-${activeSuggestion}`)?.scrollIntoView({block:'nearest'})}else els.keyword.removeAttribute('aria-activedescendant')}
  async function fetchSuggestions(query){const clean=query.trim();clearTimeout(suggestionTimer);if(clean.length<2){hideSuggestions();return}const run=async()=>{const request=++suggestionRequest,cacheKey=`${state.market}:${clean.toLowerCase()}`;if(suggestionCache.has(cacheKey)){renderSuggestions(suggestionCache.get(cacheKey),clean);return}setSuggestionsLoading(true);try{const r=await fetch(`suggestions.php?market=${encodeURIComponent(state.market)}&q=${encodeURIComponent(clean)}`,{headers:{Accept:'application/json'},cache:'no-store'});const data=r.ok?await r.json():{};if(request!==suggestionRequest)return;let vals=Array.isArray(data.suggestions)?data.suggestions.filter(v=>typeof v==='string'&&v.trim()).slice(0,8):[];if(!vals.length)vals=localFallback(clean);suggestionCache.set(cacheKey,vals);if(suggestionCache.size>50)suggestionCache.delete(suggestionCache.keys().next().value);renderSuggestions(vals,clean)}catch{if(request===suggestionRequest)renderSuggestions(localFallback(clean),clean)}finally{if(request===suggestionRequest)setSuggestionsLoading(false)}};suggestionTimer=setTimeout(run,220)}

  async function copyShare(){readState();const url=makeShareUrl();try{await navigator.clipboard.writeText(url);toast(texts[state.lang].copied)}catch{const ta=document.createElement('textarea');ta.value=url;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();try{document.execCommand('copy');toast(texts[state.lang].copied)}catch{toast(texts[state.lang].copyFail)}ta.remove()}}
  function toast(msg){clearTimeout(toastTimer);els.toast.textContent=msg;els.toast.classList.add('show');toastTimer=setTimeout(()=>els.toast.classList.remove('show'),2200)}

  function hideKeywordTooltip(){if(!els.keywordTooltip)return;els.keywordTooltip.hidden=true;els.keywordTooltip.classList.remove('show');els.keyword.setAttribute('aria-invalid','false')}
  function showKeywordTooltip(){if(!els.keywordTooltip)return;els.keywordTooltip.hidden=false;els.keywordTooltip.classList.add('show');els.keyword.setAttribute('aria-invalid','true')}
  let marketTooltipTimer=null;
  function hideMarketSearchTooltip(){if(!els.marketSearchTooltip)return;els.marketSearchTooltip.hidden=true;els.marketSearchTooltip.classList.remove('show');clearTimeout(marketTooltipTimer)}
  function showMarketSearchTooltip(){if(!els.marketSearchTooltip)return;els.marketSearchTooltip.hidden=false;requestAnimationFrame(()=>els.marketSearchTooltip.classList.add('show'));clearTimeout(marketTooltipTimer);marketTooltipTimer=setTimeout(hideMarketSearchTooltip,3400)}
  function changeMarket(code){if(!markets[code])return;state.market=code;if(!hasCategory(code,state.category))state.category='aps';setMarketMenu(false);hideSuggestions();renderMarketMenu();renderCategories();updateAll(false);const locale=({IT:'it',DE:'de',FR:'fr',ES:'es',UK:'en',NL:'en',PL:'en'})[code];if(locale&&locale!==state.lang)void changeLanguage(locale)}
  function syncFilterCardStates(){const states=[['.sort-filter-card',state.sort&&state.sort!=='relevanceblender'],['.prime-filter-card',Boolean(state.prime)],['.rating-filter-card',state.rating==='4'],['.shipping-filter-card',state.shipping==='free'],['.condition-filter-card',Boolean(state.condition)],['.deals-filter-card',Boolean(state.deal)],['.global-filter-card',Boolean(state.globalStore)]];for(const [selector,active] of states){const card=document.querySelector(selector);if(card){card.classList.toggle('is-active-filter',Boolean(active));card.setAttribute('data-filter-active',active?'true':'false')}}}
  function syncDiscountScale(){const t=texts[state.lang]||texts.it,group=document.querySelector('.discount-scale');if(group)group.setAttribute('aria-label',t.discountScaleAria||'Discount shortcuts');document.querySelectorAll('.discount-scale-mark[data-value]').forEach(mark=>{mark.setAttribute('aria-pressed',String(Number(mark.dataset.value)===Number(state.discount)));mark.setAttribute('aria-label',(t.discountPresetAria||'Minimum discount')+' '+mark.dataset.value+'%')})}
  function inlineCriteria(){return {
    q:state.q || (state.category!=='aps' ? categoryLabel(state.market,state.category).slice(0,160) : ''),
    market:state.market,category:state.category,discount:state.discount,
    sort:state.sort,rating:state.rating,prime:state.prime,
    shipping:state.shipping,condition:state.condition,deal:state.deal,
    globalStore:state.globalStore,searchUrl:buildAmazonUrl()
  }}
  function updateAll(notifyResults=true){readState();syncRatingAvailability();syncPrimeAvailability();syncAdvancedFilterAvailability();renderMarketMenu();syncPreset();syncDiscountScale();syncDevicePreview();syncFilterCardStates();const v=validate();els.validation.textContent=v.ok||v.soft?'':v.msg;els.search.setAttribute('aria-disabled',v.ok?'false':'true');if(els.affiliateNote)els.affiliateNote.hidden=false;if(v.ok)hideKeywordTooltip();if(els.summary)els.summary.textContent=summaryText();renderOtherMarkets();persist();if(notifyResults&&inlineSearchStarted&&document.body.classList.contains('df-search-portal'))document.dispatchEvent(new CustomEvent('df:search:criteria-change',{detail:inlineCriteria()}))}
  function resetState(){state={...state,market:detectMarket(state.lang),category:'aps',q:'',discount:20,rating:'',prime:false,sort:'relevanceblender',shipping:'',condition:'',deal:'',globalStore:false};writeState();updateAll();hideSuggestions()}

  function setContactOpen(open){
    const panel=els.expandedContactForm,button=els.contactToggle,t=texts[state.lang]||texts.it;
    if(!panel||!button)return;
    const label=button.querySelector('.visually-hidden');
    button.setAttribute('aria-expanded',open?'true':'false');
    if(label){label.dataset.i18n=open?'contactClose':'contactOpen';label.textContent=open?t.contactClose:t.contactOpen}
    if(open){
      panel.hidden=false;panel.classList.remove('is-closing');void panel.offsetWidth;panel.classList.add('is-open');
    }else if(!panel.hidden){
      panel.classList.remove('is-open');panel.classList.add('is-closing');
      setTimeout(()=>{if(button.getAttribute('aria-expanded')==='false'){panel.classList.remove('is-closing');panel.hidden=true}},150);
    }
  }
  function initLegacyContact(){
    if (document.body.classList.contains('df-search-portal')) return; // Shared portal contact script owns the animation.
    if(els.contactToggle)els.contactToggle.addEventListener('click',()=>setContactOpen(els.contactToggle.getAttribute('aria-expanded')!=='true'));
    const box=els.legacyContactBox;if(!box)return;
    if(matchMedia('(prefers-reduced-motion: reduce)').matches){box.style.opacity='1';return}
    if('IntersectionObserver'in window){const observer=new IntersectionObserver(entries=>{if(entries.some(entry=>entry.isIntersecting)){box.classList.add('animated','rotateIn');observer.disconnect()}},{threshold:.2});observer.observe(box)}else box.classList.add('animated','rotateIn');
  }

  // v4.1.18: the SAME keyword input supports name, ASIN and direct Amazon product URLs.
  // This is syntax recognition only; catalog identification happens in /compare/ when authorized.
  function classifyCompareInput(raw){
    const value=String(raw||'').trim();
    if(!value)return {type:'empty'};
    if(/^[a-z0-9]{10}$/i.test(value))return {type:'asin',asin:value.toUpperCase()};
    if(/^B0[a-z0-9]{9,}$/i.test(value))return {type:'invalid'};
    if(/^https?:\/\//i.test(value)){
      try{
        const u=new URL(value);
        if(u.username||u.password||u.port)return {type:'invalid'};
        const market=Object.entries(markets).find(([code,m])=>[m.domain,'www.'+m.domain,'m.'+m.domain,'smile.'+m.domain].includes(u.hostname.toLowerCase()));
        if(!market)return {type:'invalid'};
        const match=u.pathname.match(/\/(?:dp|gp\/product|gp\/aw\/d|gp\/offer-listing)\/([a-z0-9]{10})(?:\/|$)/i);
        return match?{type:'asin',asin:match[1].toUpperCase(),market:market[0]}:{type:'invalid'};
      }catch(_){return {type:'invalid'}}
    }
    if(/^[a-z][a-z0-9+.-]*:/i.test(value))return {type:'invalid'};
    return {type:'keyword'};
  }
  function updateCompareInput(){
    const b=$('compareLaunch'),out=$('compareDetection');if(!b||!out)return;
    const t=texts[state.lang]||texts.it,c=classifyCompareInput(els.keyword.value);
    out.textContent=c.type==='asin'?t.asinDetected:c.type==='invalid'?t.invalidProductLink:t.keywordDetected;
    b.disabled=c.type==='empty'||c.type==='invalid';
  }
  function launchCompare(){
    const raw=els.keyword.value.trim();const c=classifyCompareInput(raw);
    if(c.type==='empty'||c.type==='invalid'){updateCompareInput();els.keyword.focus();return}
    const u=new URL(BOOT.compareUrl||'/compare/',location.origin);
    u.searchParams.set('lang',state.lang);
    u.searchParams.set('market',c.market||state.market);
    if(c.type==='asin')u.searchParams.set('asin',c.asin);
    else u.searchParams.set('q',raw.slice(0,160));
    location.assign(u.toString());
  }
  function bind(){
    $('compareLaunch')?.addEventListener('click',launchCompare);
    initLegacyContact();
    els.theme?.addEventListener('click',toggleTheme);
    els.languagePicker?.addEventListener('click',()=>setLanguageMenu(els.languagePicker.getAttribute('aria-expanded')!=='true'));
    els.languageMenu?.addEventListener('click',e=>{const b=e.target.closest('[data-lang]');if(b)changeLanguage(b.dataset.lang)});
    els.marketPicker.addEventListener('click',()=>setMarketMenu(els.marketPicker.getAttribute('aria-expanded')!=='true'));
    els.marketMenu.addEventListener('click',e=>{const b=e.target.closest('[data-market]');if(b)changeMarket(b.dataset.market)});
    document.addEventListener('click',e=>{if(!e.target.closest('.market-picker-wrap'))setMarketMenu(false);if(!e.target.closest('.language-picker-wrap'))setLanguageMenu(false);if(!e.target.closest('.keyword-wrap'))hideSuggestions()});
    els.category.addEventListener('change',()=>{hideKeywordTooltip();updateAll(false)});els.discount.addEventListener('input',()=>{updateAll(false)});
    document.querySelector('.discount-scale')?.addEventListener('click',e=>{const mark=e.target.closest('button.discount-scale-mark[data-value]');if(!mark)return;const value=Number(mark.dataset.value);if(!Number.isFinite(value)||value<0||value>80)return;els.discount.value=String(value);els.discount.dispatchEvent(new Event('input',{bubbles:true}))});els.rating.addEventListener('change',()=>{updateAll()});els.prime?.addEventListener('change',()=>{updateAll()});els.sort.addEventListener('change',()=>{updateAll()});els.shipping?.addEventListener('change',()=>{updateAll()});els.condition?.addEventListener('change',()=>{updateAll()});els.deal?.addEventListener('change',()=>{updateAll()});els.globalStore?.addEventListener('change',()=>{updateAll()});
    els.keyword.addEventListener('input',()=>{hideKeywordTooltip();updateAll(false);updateCompareInput();if(classifyCompareInput(els.keyword.value).type!=='keyword'){hideSuggestions();return}fetchSuggestions(els.keyword.value)});
    els.keyword.addEventListener('focus',()=>{if(els.keyword.value.trim().length>=2)fetchSuggestions(els.keyword.value)});
    els.keyword.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.defaultPrevented&&els.suggestionsPanel.hidden&&document.body.classList.contains('df-search-portal')){e.preventDefault();els.search.click()}});
    els.keyword.addEventListener('keydown',e=>{if(els.suggestionsPanel.hidden||!currentSuggestions.length)return;if(e.key==='ArrowDown'){e.preventDefault();activeSuggestion=(activeSuggestion+1)%currentSuggestions.length;updateActiveSuggestion()}else if(e.key==='ArrowUp'){e.preventDefault();activeSuggestion=activeSuggestion<=0?currentSuggestions.length-1:activeSuggestion-1;updateActiveSuggestion()}else if(e.key==='Enter'&&activeSuggestion>=0){e.preventDefault();els.keyword.value=currentSuggestions[activeSuggestion];hideSuggestions();updateAll(false)}else if(e.key==='Escape')hideSuggestions()});
    els.suggestionsList.addEventListener('mousedown',e=>{const b=e.target.closest('[data-index]');if(!b)return;e.preventDefault();els.keyword.value=currentSuggestions[Number(b.dataset.index)]||'';hideSuggestions();updateAll(false)});
    els.presets?.addEventListener('click',e=>{const b=e.target.closest('[data-value]');if(!b)return;state.discount=clamp(Number(b.dataset.value)||0,0,80);els.discount.value=String(state.discount);updateAll(false)});
    const releaseSearchPress=()=>setTimeout(()=>els.search?.classList.remove('is-pressed'),120);
    els.search.addEventListener('pointerdown',()=>els.search.classList.add('is-pressed'));
    els.search.addEventListener('pointerup',releaseSearchPress);
    els.search.addEventListener('pointercancel',releaseSearchPress);
    els.search.addEventListener('mouseleave',()=>els.search.classList.remove('is-pressed'));
    els.search.addEventListener('keydown',e=>{if(e.key===' '||e.key==='Enter')els.search.classList.add('is-pressed')});
    els.search.addEventListener('keyup',e=>{if(e.key===' '||e.key==='Enter')releaseSearchPress()});
    const handleMainSearch=e=>{
      if(e.type==='auxclick'&&e.button!==1)return;
      e.preventDefault();readState();
      const identified=classifyCompareInput(state.q);
      if(identified.type==='invalid'){handleInvalidProductInput();els.search.classList.remove('is-pressed');return}
      const v=validate();
      if(!v.ok){els.search.classList.remove('is-pressed');showKeywordTooltip();els.keyword.focus();return}
      addRecent(state.q);
      if(document.body.classList.contains('df-search-portal')){
        // The same validated original Search state now powers the inline results.
        // No secondary click handler and no duplicate request are installed.
        inlineSearchStarted=true;
        document.dispatchEvent(new CustomEvent('df:search:submit', {detail:inlineCriteria()}));
        els.search.classList.remove('is-pressed');
        return;
      }
      if(identified.type==='asin'){
        // A pasted Amazon URL keeps its actual source marketplace; a bare ASIN uses the selected one.
        // /dp/ is a product detail candidate, not a guarantee that Amazon offers that ASIN there.
        const code=identified.market||state.market;
        const url=asinDestination(identified,code);
        if(url)window.open(url,'_blank','noopener,noreferrer');
      }else{
        // Ordinary keyword searches continue to honor every user-selected filter.
        openAffiliateUrl(buildAmazonUrl(),state.market);
      }
      setTimeout(()=>els.search.classList.remove('is-pressed'),180);
    };
    els.search.addEventListener('click',handleMainSearch);
    els.search.addEventListener('auxclick',handleMainSearch);
    els.share?.addEventListener('click',copyShare);els.reset.addEventListener('click',()=>{inlineSearchStarted=false;resetState()});
    els.otherMarkets?.addEventListener('click',e=>{const b=e.target.closest('[data-market-open]');if(!b)return;e.preventDefault();e.stopPropagation();readState();const v=validate();if(!v.ok){showMarketSearchTooltip();return}hideMarketSearchTooltip();const code=b.dataset.marketOpen;if(!markets[code])return;const identified=classifyCompareInput(state.q);
      if(identified.type==='invalid'){handleInvalidProductInput();return}
      if(identified.type==='asin'){
        const url=asinDestination(identified,code,true);
        if(url)window.open(url,'_blank','noopener,noreferrer');
        return;
      }
      const cap=advancedFilterCapabilities[code]||{},target={...state,market:code,category:hasCategory(code,state.category)?state.category:'aps',rating:rating4Ids[code]?state.rating:'',prime:primeFilterIds[code]?state.prime:false,shipping:cap.freeShipping?state.shipping:'',deal:cap.deals?state.deal:'',globalStore:cap.globalStore?state.globalStore:false};openAffiliateUrl(buildAmazonUrl(target,code),code)});

    els.contactForm?.addEventListener('submit',async e=>{
      e.preventDefault();
      const t=texts[state.lang]||texts.it,form=els.contactForm,data=new FormData(form);
      if(!form.reportValidity())return;
      if(els.contactSubmit){els.contactSubmit.disabled=true;els.contactSubmit.textContent=t.contactSending}
      if(els.contactStatus){els.contactStatus.textContent=t.contactSending;els.contactStatus.className='contact-status contact-form-status'}
      try{
        const r=await fetch(form.action,{method:'POST',body:data,headers:{Accept:'application/json'}}),out=await r.json().catch(()=>({ok:false}));
        if(!r.ok||!out.ok)throw new Error('send');
        form.reset();if(els.contactStatus){els.contactStatus.textContent=t.contactSuccess;els.contactStatus.className='contact-status contact-form-status is-success'}
      }catch(_){if(els.contactStatus){els.contactStatus.textContent=t.contactError;els.contactStatus.className='contact-status contact-form-status is-error'}}
      finally{if(els.contactSubmit){els.contactSubmit.disabled=false;els.contactSubmit.textContent=t.contactSend}}
    });
  }

  function init(){
    migrateStorage();initTheme();state.lang=detectLang();state.market=detectMarket(state.lang);loadPrefs();loadFromUrl();state.lang=SERVER_LANG;writeState();renderLanguageMenu();bind();updateAll();updateCompareInput();syncPortalSearchCta();
    const queryLang=new URLSearchParams(location.search).get('lang'),stored=getPlain(STORAGE.lang);
    if(queryLang===SERVER_LANG){setPlain(STORAGE.lang,SERVER_LANG);writeLanguageCookie(SERVER_LANG)}
    else if(!new URLSearchParams(location.search).has('market')&&stored&&languageMeta[stored]&&stored!==SERVER_LANG){changeLanguage(stored)}
    else if(stored!==SERVER_LANG)setPlain(STORAGE.lang,SERVER_LANG);
    console.info(`DealFinder Tool v${VERSION}`)
  }
  init();
})();
