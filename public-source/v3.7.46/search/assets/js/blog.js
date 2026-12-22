(() => {
  const grid=document.getElementById('blogGrid');if(!grid)return;
  const buttons=[...document.querySelectorAll('[data-filter]')];
  const search=document.getElementById('blogSearch');
  const cards=[...grid.querySelectorAll('.dfg-card')];
  const count=document.getElementById('blogCount'),empty=document.getElementById('blogEmpty');
  let selected='*';
  const norm=s=>String(s||'').toLocaleLowerCase('it').normalize('NFD').replace(/[\u0300-\u036f]/g,'');
  const update=()=>{
    const q=norm(search?.value.trim());let visible=0;
    for(const card of cards){const match=(selected==='*'||card.dataset.category===selected)&&(!q||norm(card.textContent).includes(q));card.hidden=!match;if(match)visible++;}
    if(count)count.textContent=`${visible} ${visible===1?'articolo':'articoli'}`;
    if(empty)empty.hidden=visible>0;
  };
  for(const button of buttons)button.addEventListener('click',()=>{
    selected=button.dataset.filter||'*';for(const b of buttons){const active=b===button;b.classList.toggle('is-active',active);b.setAttribute('aria-pressed',String(active));}update();
  });
  search?.addEventListener('input',update);
})();
