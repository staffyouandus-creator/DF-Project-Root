/* 9.2.4: accessible collapsible contact and deep-link handling. */
(() => {
 const toggle = document.getElementById('hubContactToggle');
 const panel = document.getElementById('expandedContactForm');
 if (!toggle || !panel) return;
 let closingTimer;
 function openContact(open, focusTrigger=false) {
   clearTimeout(closingTimer);
   const label=toggle.querySelector('[data-contact-toggle-label]');
   toggle.setAttribute('aria-expanded', String(open));
   if (label) label.textContent=toggle.dataset[open?'labelClose':'labelOpen'] || '';
   if (open) {
      panel.hidden=false;
      panel.classList.remove('is-closing');
      void panel.offsetWidth;
      panel.classList.add('is-open');
   } else {
      panel.classList.remove('is-open');
      panel.classList.add('is-closing');
      closingTimer=setTimeout(() => {panel.hidden=true;panel.classList.remove('is-closing');},170);
      if (focusTrigger) toggle.focus();
   }
 }
 // Mostra l'animazione della busta quando entra nell'area visibile, oppure
 // quando l'utente apre/chiude il modulo. Il movimento e rispettoso delle
 // preferenze di accessibilita del dispositivo.
 function rotateEnvelope() {
   if (!toggle.querySelector('.df-contact-envelope') ||
       (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
   toggle.classList.remove('df-envelope-rotate');
   void toggle.offsetWidth;
   toggle.classList.add('df-envelope-rotate');
 }
 const section = toggle.closest('.df-hub-contact');
 if (section && 'IntersectionObserver' in window) {
   const observer = new IntersectionObserver(entries => {
     if (entries.some(entry => entry.isIntersecting)) {
       rotateEnvelope();
       observer.disconnect();
     }
   }, {threshold:.18});
   observer.observe(section);
 } else {
   rotateEnvelope();
 }
 toggle.addEventListener('click',() => {
   rotateEnvelope();
   openContact(toggle.getAttribute('aria-expanded')!=='true');
 });
 document.addEventListener('keydown',e=>{if(e.key==='Escape' && toggle.getAttribute('aria-expanded')==='true')openContact(false,true)});
 // The contact form stays collapsed during ordinary browsing but opens when a user
 // reaches this section from a navigation link (even from another localized page).
 function openFromHash() { if (decodeURIComponent(location.hash)==='#contact' || decodeURIComponent(location.hash)==='#contatti') openContact(true); }
 window.addEventListener('hashchange',openFromHash);
 document.addEventListener('click',event=>{
   const link=event.target.closest('a[href]');
   if (!link) return;
   const destination=new URL(link.href,location.href);
   if (destination.origin===location.origin && destination.pathname===location.pathname && (destination.hash==='#contact' || destination.hash==='#contatti')) openContact(true);
 });
 if (panel.querySelector('.contact-notice') || (location.hash==='#contact' || location.hash==='#contatti')) openContact(true);
})()
