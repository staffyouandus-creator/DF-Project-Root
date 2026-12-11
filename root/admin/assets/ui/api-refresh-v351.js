/* DealFinder local API snapshot refresh; no remote API and no idle renewal. */
(() => {
  'use strict';
  if (!document.querySelector('[data-df-api-auto]')) return;
  const refresh = () => {
    if (document.visibilityState !== 'visible' || document.querySelector('[data-df-state-job]') || document.querySelector('.df-log-maintenance[open]') || document.activeElement?.closest('form')) {
      window.setTimeout(refresh, 60000);
      return;
    }
    const url=new URL(window.location.href);url.searchParams.set('section','api-cache');url.searchParams.set('dataset','real');url.searchParams.set('auto','1');url.searchParams.set('passive','1');window.location.replace(url.href);
  };
  window.setTimeout(refresh, 60000);
})();
