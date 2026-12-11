/* Lightweight editor. The server renders only its explicit allowlisted syntax. */
(() => {
  'use strict';
  const fields = document.querySelectorAll('textarea#article-intro, textarea[id^="text-"], textarea#draft-body');
  const validPart = v => typeof v === 'string' && !/[\]\r\n|]/.test(v);
  for (const field of fields) {
    const bar = document.createElement('div');
    bar.className = 'd-flex flex-wrap gap-1 mb-2';
    bar.setAttribute('role','group'); bar.setAttribute('aria-label','Formattazione ' + field.id);
    const hint = document.createElement('div'); hint.className='form-hint mb-2';
    hint.textContent='Seleziona il testo e usa i pulsanti. I marcatori [df:…] saranno convertiti nella pagina pubblica. Le immagini esterne possono trasmettere dati al loro host; preferisci immagini locali.';
    const insert = value => {
      const start=field.selectionStart, end=field.selectionEnd;
      if(field.maxLength>0 && field.value.length-(end-start)+value.length>field.maxLength){window.alert('Limite di caratteri superato.');return;}
      field.setRangeText(value,start,end,'end'); field.focus();field.dispatchEvent(new Event('input',{bubbles:true}));
    };
    const selected = () => field.value.slice(field.selectionStart,field.selectionEnd);
    const button = (label,title,action) => {const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-secondary';b.textContent=label;b.title=title;b.setAttribute('aria-label',title);b.addEventListener('click',action);bar.append(b);};
    for(const [tag,label,title] of [['b','B','Grassetto'],['i','I','Corsivo'],['u','U','Sottolineato']])button(label,title,()=>{const v=selected()||window.prompt('Testo da formattare');if(v&&!/[\r\n]/.test(v))insert(`[df:${tag}]${v}[/df:${tag}]`);});
    for(const [tag,label] of [['ul','Elenco puntato'],['ol','Elenco numerato']])button(label,label,()=>{const v=selected()||window.prompt('Voci separate da punto e virgola');if(v){const lines=v.split(/\r?\n|;/).map(x=>x.trim()).filter(Boolean);if(lines.length)insert(`\n\n[df:${tag}]\n${lines.join('\n')}\n[/df:${tag}]\n\n`);}});
    button('Link','Inserisci collegamento',()=>{const label=selected()||window.prompt('Testo del collegamento');if(!label||/[\r\n]/.test(label))return;const url=window.prompt('URL HTTPS o percorso interno /…');if(!validPart(url)||!url)return;const flags=[];if(window.confirm('Aprire in una nuova scheda?'))flags.push('new');if(window.confirm('Collegamento nofollow?'))flags.push('nofollow');if(window.confirm('Collegamento sponsorizzato/affiliato?'))flags.push('sponsored');insert(`[df:link|${url}|${flags.join(',')}]${label}[/df:link]`);});
    button('Immagine','Inserisci immagine nel testo',()=>{const url=window.prompt('URL HTTPS o percorso locale /assets/…');if(!validPart(url)||!url)return;const alt=window.prompt('Testo alternativo (obbligatorio)');if(!validPart(alt)||!alt.trim())return;const caption=window.prompt('Didascalia facoltativa','');if(caption===null||/[\r\n]/.test(caption))return;insert(`\n\n[df:img|${url}|${alt}]${caption}[/df:img]\n\n`);});
    field.before(bar);field.before(hint);
  }
})();
