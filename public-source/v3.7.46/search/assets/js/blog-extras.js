/* DealFinder Blog: progressive enhancement only, no network calls. */
(()=>{'use strict';
  const bar=document.getElementById('dfgReadingProgress');
  const article=document.querySelector('.dfg-article');
  if(bar&&article){
    let scheduled=false;
    const update=()=>{scheduled=false;
      const top=article.getBoundingClientRect().top+window.scrollY;
      const end=article.getBoundingClientRect().bottom+window.scrollY-window.innerHeight*0.55;
      const range=Math.max(1,end-top);
      const pct=Math.min(100,Math.max(0,(window.scrollY-top)/range*100));
      bar.style.width=pct.toFixed(1)+'%';
    };
    window.addEventListener('scroll',()=>{if(!scheduled){scheduled=true;window.requestAnimationFrame(update)}},{passive:true});
    window.addEventListener('resize',update); update();
  }
  document.querySelectorAll('[data-copy-article-link]').forEach(button=>{
    button.addEventListener('click',async()=>{
      const url=button.dataset.url||window.location.href;
      try {
        if(navigator.clipboard?.writeText){await navigator.clipboard.writeText(url);}
        else throw new Error('unavailable');
        button.textContent='Copiato!';
      }catch(_){
        const textarea=document.createElement('textarea');textarea.value=url;
        textarea.setAttribute('readonly','');
        textarea.style.position='fixed';textarea.style.left='-9999px';
        document.body.appendChild(textarea);textarea.select();
        let copied=false;try{copied=document.execCommand('copy');}catch(__){}
        textarea.remove();
        button.textContent=copied?'Copiato!':'Link disponibile nella barra indirizzi';
      }
    });
  });
})();

// Native app sheet when available. Otherwise offer a usable one-click copy action.
// No third-party scripts or visitor tracking; status remains available to screen readers.
document.querySelectorAll('[data-native-share]').forEach((button)=>{
  const status=button.parentElement?.querySelector('.dfg-share-result');
  const label=button.querySelector('span');
  const locale=document.documentElement.lang||'it';
  const copyLabel={it:'Copia link',en:'Copy link',de:'Link kopieren',es:'Copiar enlace',fr:'Copier le lien'};
  const copiedLabel={it:'Link copiato',en:'Link copied',de:'Link kopiert',es:'Enlace copiado',fr:'Lien copié'};
  if(!navigator.share && label)label.textContent=copyLabel[locale]||copyLabel.it;
  button.addEventListener('click',async()=>{
    const url=button.dataset.url||location.href;
    if(navigator.share){
      try {await navigator.share({title:button.dataset.title||document.title,url}); if(status)status.textContent='';}
      catch(error){if(error?.name!=='AbortError' && status) status.textContent=copyLabel[locale]||copyLabel.it;}
      return;
    }
    try {
      if(navigator.clipboard?.writeText)await navigator.clipboard.writeText(url);
      else {
        const input=document.createElement('textarea');input.value=url;input.readOnly=true;
        input.style.position='fixed';input.style.left='-9999px';document.body.append(input);input.select();
        const ok=document.execCommand('copy');input.remove();if(!ok)throw Error('copy failed');
      }
      if(status)status.textContent=copiedLabel[locale]||copiedLabel.it;
    }catch(_){if(status)status.textContent=url;}
  });
});

// v4.1.52: contextual TOC state, with keyboard/click parity and no scroll hijacking.
(() => {
  'use strict';
  const links=[...document.querySelectorAll('.dfg-toc a[href^="#step-"]')];
  if(!links.length)return;
  const sections=links.map(a=>document.getElementById(a.hash.slice(1)));
  if(sections.some(s=>!s))return;
  let current=-1,scheduled=false;
  const select=(index)=>{
    if(index===current)return;current=index;
    links.forEach((a,i)=>{
      a.classList.toggle('is-current',i===index);
      if(i===index)a.setAttribute('aria-current','location');
      else a.removeAttribute('aria-current');
    });
  };
  const update=()=>{
    scheduled=false;
    let chosen=0;
    const limit=Math.min(190,innerHeight*.28);
    sections.forEach((s,i)=>{if(s.getBoundingClientRect().top<=limit)chosen=i;});
    select(chosen);
  };
  const schedule=()=>{if(!scheduled){scheduled=true;requestAnimationFrame(update);}};
  links.forEach((a,i)=>a.addEventListener('click',()=>select(i)));
  addEventListener('scroll',schedule,{passive:true});
  addEventListener('resize',schedule,{passive:true});
  addEventListener('hashchange',schedule);
  update();
})();
