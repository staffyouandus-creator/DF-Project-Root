/* DealFinder V2.9.10 — native category select arrow feedback.
 * No changes to the original search controller or its event listeners.
 */
(() => {
  'use strict';
  const select = document.getElementById('categorySelect');
  const shell = select?.closest('.select-shell');
  if (!select || !shell) return;
  let open = false;
  const setOpen = (value) => { open = !!value; shell.classList.toggle('df-select-open', open); };
  select.addEventListener('pointerdown', () => setOpen(!open));
  select.addEventListener('change', () => setOpen(false));
  select.addEventListener('blur', () => setOpen(false));
  select.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' || event.key === 'Tab') setOpen(false);
    else if (event.key === ' ' || event.key === 'Enter' || event.key === 'ArrowDown') setOpen(true);
  });
})();
