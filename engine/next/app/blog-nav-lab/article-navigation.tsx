export type NavigationInput={slug:string;catalogue:Record<string,{publishDate?:string}>;editions:Record<string,{title:string}>;lang:string};
const labels:Record<string,string[]>={it:['Navigazione articoli','Articolo precedente','Articolo successivo','Tutti gli articoli'],en:['Article navigation','Previous article','Next article','All articles'],de:['Artikelnavigation','Vorheriger Artikel','Nächster Artikel','Alle Artikel'],es:['Navegación de artículos','Artículo anterior','Artículo siguiente','Todos los artículos'],fr:['Navigation des articles','Article précédent','Article suivant','Tous les articles']};
const encode=(value:string)=>encodeURIComponent(value).replace(/[!'()*]/g,c=>'%'+c.charCodeAt(0).toString(16).toUpperCase());
export function ArticleNavigation({slug,catalogue,editions,lang}:NavigationInput){
 // Dates are ISO calendar strings; stable sort preserves catalogue order on ties.
 const keys=Object.keys(catalogue).filter(k=>Object.hasOwn(editions,k)).sort((a,b)=>{const x=catalogue[a].publishDate??'',y=catalogue[b].publishDate??'';return x<y?-1:x>y?1:0;});
 const pos=keys.indexOf(slug);if(pos===-1)return null;
 const l=labels[lang]??labels.en;
 const href=(key?:string)=>{const args:string[]=[];if(key!==undefined)args.push('article='+encode(key));if(lang!=='it')args.push('lang='+encode(lang));return '/blog/'+(args.length?'?'+args.join('&'):'');};
 return <nav className="dfg-post-nav" aria-label={l[0]}><div className="dfg-post-nav-grid">{([{offset:-1,rel:'prev',label:1,arrow:'←'},{offset:1,rel:'next',label:2,arrow:'→'}] as const).map(({offset,rel,label,arrow})=>{const key=keys[pos+offset];return key===undefined?null:<a key={rel} className={'dfg-post-nav-card dfg-post-nav-'+rel} rel={rel} href={href(key)}><span className="dfg-post-nav-label">{l[label]}</span><strong>{editions[key].title}</strong><span className="dfg-post-nav-arrow" aria-hidden="true">{arrow}</span></a>;})}</div><a className="dfg-post-nav-all" href={href()}>{l[3]}</a></nav>;
}
