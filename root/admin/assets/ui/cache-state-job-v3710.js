/* Explicit, bounded, session-bound shadow job. No background worker or password. */
(() => {
  'use strict';
  const box=document.querySelector('[data-df-state-job]'); if(!box)return;
  const progress=box.querySelector('[data-job-progress]'), bar=box.querySelector('[data-job-bar]'), parity=box.querySelector('[data-job-parity]');
  const buttons=Array.from(box.querySelectorAll('[data-job-op]'));
  let status=box.dataset.status, pending=false, timer=null, wanted=null, failed=false;
  const active=()=>status==='running'||status==='scanned';
  function controls(){buttons.forEach(b=>{const op=b.dataset.jobOp;b.disabled=failed||status==='cancelled'||(op==='pause'&&!active())||(op==='resume'&&status!=='paused')||(op==='cancel'&&pending&&wanted==='cancel');});}
  function schedule(){clearTimeout(timer);if(!failed&&active()&&!pending&&!wanted&&document.visibilityState==='visible')timer=setTimeout(()=>send('step'),650);}
  function render(j){status=j.status;progress.textContent=j.notice+' · Lotti: '+(j.batches??0)+' · Esaminati cumulativi: '+(j.examined??0)+' · Copiati: '+(j.copied??0)+' · Identici: '+(j.identical??0)+' · Non copiabili: '+(j.skipped??0)+(Number.isInteger(j.total)?' · Inventario ultimo lotto: '+j.total+' · Restanti dopo cursore: '+j.remaining:'');
    if(Number.isInteger(j.total)&&j.total>0&&Number.isInteger(j.remaining)){bar.max=j.total;bar.value=Math.max(0,j.total-j.remaining);}else{bar.removeAttribute('value');}
    if(j.parity){const p=j.parity;parity.textContent='Confronto live: '+p.state+' · Esaminati: '+p.examined+' · Identici: '+p.identical+' · Mancanti: '+p.missing+' · Differenti: '+p.different+' · Non copiabili: '+p.skipped+' · Solo SQL: '+p.sql_only+'. Nessun cutover autorizzato.';}
  }
  async function send(op){clearTimeout(timer);if(failed)return;if(pending){if(op!=='step')wanted=op;return;}pending=true;controls();
    try{const r=await fetch('/admin/index.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',body:new URLSearchParams({action:'cache_state_job',csrf:box.dataset.csrf,job_token:box.dataset.token,job_op:op})});if(!r.ok||!r.headers.get('content-type')?.includes('application/json'))throw Error();const j=await r.json();if(!j.status)throw Error();render(j);}
    catch(e){failed=true;progress.textContent='Risposta non confermata o autorizzazione scaduta. Automazione sospesa. Ricarica il pannello prima di riprendere.';}
    finally{pending=false;controls();if(wanted&&!failed){const next=wanted;wanted=null;send(next);}else schedule();}
  }
  buttons.forEach(b=>b.addEventListener('click',()=>send(b.dataset.jobOp)));
  document.addEventListener('visibilitychange',schedule);controls();schedule();
})();
