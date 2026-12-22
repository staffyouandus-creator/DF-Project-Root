/* Search-only UI translations. Does not read or modify portal ui_lang. */
(() => {
  'use strict';
  const source = document.getElementById('df-search-ui-dict');
  if (!source) return;
  let dict;
  try { dict = JSON.parse(source.textContent || '{}'); } catch { return; }
  const localized = () => dict[document.documentElement.lang] || dict.it;
  function apply() {
    const labels = localized();
    document.querySelectorAll('[data-search-ui]').forEach(node => {
      const key = node.getAttribute('data-search-ui');
      if (typeof labels[key] === 'string') node.textContent = labels[key];
    });
  }
  window.DFSearchLabels = () => localized();
  const observer = new MutationObserver(apply);
  observer.observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
  apply();
})();
