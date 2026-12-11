/* v4.2.35: Match the original homepage contact entrance animation on subpages. */
(()=>{'use strict';
  const form=document.getElementById('contactForm'),button=document.getElementById('contactToggle');
  const panel=document.getElementById('expandedContactForm'),status=document.getElementById('contactStatus');
  if(!form||!panel||!button||document.getElementById('keywordInput'))return;
  const submit=document.getElementById('contactSubmit'),original=submit?.textContent||'';
  // Reproduce homepage initLegacyContact(): rotateIn when the contact box comes into view.
  // Respect operating-system reduced-motion preference and browsers without IntersectionObserver.
  const box=document.querySelector('.legacy-contact-box');
  if(box){
    const reveal=()=>box.classList.add('animated','rotateIn');
    if(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches){
      box.classList.add('animated');
    }else if('IntersectionObserver' in window){
      const observer=new IntersectionObserver(entries=>{
        if(entries.some(entry=>entry.isIntersecting)){reveal();observer.disconnect();}
      },{threshold:.2});
      observer.observe(box);
    }else{reveal();}
  }
  const toggle=(open)=>{
    button.setAttribute('aria-expanded',String(open));const label=button.querySelector('.visually-hidden');
    if(label)label.textContent=open?(form.dataset.contactClose||'Chiudi il modulo'):(form.dataset.contactOpen||'Apri il modulo');
    if(open){panel.hidden=false;panel.classList.remove('is-closing');void panel.offsetWidth;panel.classList.add('is-open');}
    else if(!panel.hidden){panel.classList.remove('is-open');panel.classList.add('is-closing');setTimeout(()=>{if(button.getAttribute('aria-expanded')==='false'){panel.classList.remove('is-closing');panel.hidden=true;}},150);}
  };
  button.addEventListener('click',()=>toggle(button.getAttribute('aria-expanded')!=='true'));
  form.addEventListener('submit',async e=>{
    e.preventDefault();if(!form.reportValidity())return;
    if(submit){submit.disabled=true;submit.textContent=form.dataset.contactSending||original;}
    if(status){status.textContent=form.dataset.contactSending||'';status.className='contact-status contact-form-status';}
    try{const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin'});
      const result=await response.json().catch(()=>({ok:false}));if(!response.ok||result.ok!==true)throw new Error('contact');
      form.reset();if(status){status.textContent=form.dataset.contactSuccess||'';status.classList.add('is-success');}
    }catch(_){if(status){status.textContent=form.dataset.contactError||'';status.classList.add('is-error');}}
    finally{if(submit){submit.disabled=false;submit.textContent=original;}}
  });
})();
