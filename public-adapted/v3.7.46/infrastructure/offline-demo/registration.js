 'use strict';
const enable = document.getElementById('enable');
const disable = document.getElementById('disable');
const status = document.getElementById('status');
const local = ['localhost', '127.0.0.1', '[::1]'].includes(location.hostname) && isSecureContext && 'serviceWorker' in navigator;
const scope = new URL('./', location.href).href;
const script = new URL('worker.js', scope).href;
function own(reg) {
  const workers = reg && [reg.active,reg.waiting,reg.installing].filter(Boolean);
  return !!workers && reg.scope === scope && workers.length > 0 && workers.every(w => w.scriptURL === script);
}
if (local) {
  enable.disabled = false;
  disable.disabled = false;
  enable.addEventListener('click', async () => {
    try {
      const existing = await navigator.serviceWorker.getRegistration(scope);
      if (existing && !own(existing)) { status.textContent = 'Another worker covers this directory. Use a separate local origin.'; return; }
      await navigator.serviceWorker.register(script, {scope});
      status.textContent = 'Local demo registered. Wait for activation, then open the sample in a new tab.';
    } catch { status.textContent = 'Local registration unavailable.'; }
  });
  disable.addEventListener('click', async () => {
    try {
      const existing = await navigator.serviceWorker.getRegistration(scope);
      if (!own(existing)) { status.textContent = 'No matching demo worker to unregister.'; return; }
      await existing.unregister();
      status.textContent = 'Demo unregistered. Close or reload this tab.';
    } catch { status.textContent = 'Local unregistration unavailable.'; }
  });
}
