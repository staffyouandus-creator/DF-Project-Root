/* DealFinder MFA recovery countdown; presentation only. No secrets, storage or network. */
(() => {
  'use strict';
  const label = document.querySelector('[data-df-mfa-seconds]');
  if (!label) return;
  const initial = Number(label.dataset.dfMfaSeconds);
  if (!Number.isFinite(initial) || initial <= 0 || initial > 300) return;
  const end = performance.now() + initial * 1000;
  let timer;
  function tick() {
    const left = Math.max(0, Math.floor((end - performance.now()) / 1000));
    label.textContent = left ? 'Tempo residuo stimato: ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') : 'Autorizzazione scaduta. Controlla lo stato prima di effettuare un nuovo accesso.';
    if (left <= 30) label.classList.add('text-warning');
    if (!left) {
      document.querySelectorAll('form').forEach(form => {
        const action = form.querySelector('input[name="action"]');
        if (action && ['security_mfa_prepare','security_mfa_confirm'].includes(action.value)) {
          const button = form.querySelector('button[type="submit"]');
          if (button) button.disabled = true;
        }
      });
      clearInterval(timer);
    }
  }
  timer = setInterval(tick, 500);
  tick();
})();
