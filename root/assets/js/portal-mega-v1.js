(function () {
  'use strict';
  const header = document.querySelector('.df-header');
  if (!header) return;
  const triggers = Array.from(header.querySelectorAll('[data-mega-toggle]'));
  const panels = Array.from(header.querySelectorAll('[data-mega-panel]'));
  const backdrop = header.querySelector('[data-mega-scrim]');
  let openName = '';

  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const transitions = new Map();
  const collapsed = 'inset(0px -60px 100% -60px)';
  const expanded = 'inset(0px -60px -60px -60px)';
  function stop(panel) {
    const old = transitions.get(panel);
    if (old) { transitions.delete(panel); old.cancel(); }
  }
  function hide(panel) {
    stop(panel); panel.hidden = true; panel.inert = true;
    panel.removeAttribute('data-df-mega-closing');
  }
  function syncBackdrop() {
    if (backdrop) backdrop.hidden = !panels.some(panel => !panel.hidden);
  }
  function animatePanel(panel, opening, immediate) {
    const wasHidden = panel.hidden;
    const old = transitions.get(panel);
    const from = old ? getComputedStyle(panel).clipPath : (opening && wasHidden ? collapsed : expanded);
    stop(panel);
    if (opening) {
      panel.hidden = false; panel.inert = false;
      panel.removeAttribute('data-df-mega-closing');
    } else {
      panel.inert = true; panel.setAttribute('data-df-mega-closing','');
    }
    if (immediate || motion.matches || typeof panel.animate !== 'function') {
      if (!opening) hide(panel);
      syncBackdrop(); return;
    }
    const anim = panel.animate([{clipPath: from === 'none' ? expanded : from}, {clipPath: opening ? expanded : collapsed}],
      {duration: 420, easing: 'cubic-bezier(.25,.65,.35,1)', fill: 'both'});
    transitions.set(panel, anim);
    anim.onfinish = function () {
      if (transitions.get(panel) !== anim) return;
      transitions.delete(panel);
      if (!opening) hide(panel);
      anim.cancel(); // no persistent clipping: rounded corners and shadow remain intact
      syncBackdrop();
    };
    syncBackdrop();
  }
  function toggle(name, focusPanel) {
    openName = name;
    const focusedPanel = panels.find(panel => panel.contains(document.activeElement));
    if (!name && focusedPanel) {
      const trigger = triggers.find(button => button.dataset.megaToggle === focusedPanel.dataset.megaPanel);
      if (trigger) trigger.focus();
    }
    triggers.forEach(function (button) {
      button.setAttribute('aria-expanded', button.dataset.megaToggle === name ? 'true' : 'false');
    });
    panels.forEach(function (panel) {
      const active = panel.dataset.megaPanel === name;
      if (active) {
        if (panel.hidden || panel.hasAttribute('data-df-mega-closing')) animatePanel(panel,true,focusPanel);
      } else if (!panel.hidden) {
        if (name) hide(panel); // never overlap two panels when switching
        else if (!panel.hasAttribute('data-df-mega-closing')) animatePanel(panel,false,false);
      }
    });
    syncBackdrop();
    if (focusPanel && name) {
      const activePanel = panels.find(panel => panel.dataset.megaPanel === name);
      if (activePanel) { const target = activePanel.querySelector('a, input, [role="tab"][aria-selected="true"]'); if (target) target.focus(); }
    }
  }
  motion.addEventListener?.('change', function () {
    if (!motion.matches) return;
    panels.forEach(panel => { if (panel.dataset.megaPanel === openName) stop(panel); else hide(panel); });
    syncBackdrop();
  });
  triggers.forEach(function (button) {
    const name = button.dataset.megaToggle;
    button.addEventListener('click', function (event) {
      // Toggle from the label OR its rotating chevron, on mouse and touch.
      // A second click must close the menu even on hover-capable desktops.
      event.preventDefault();
      toggle(openName === name ? '' : name, event.detail === 0);
    });
    button.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') { event.preventDefault(); toggle(name, true); }
      if (event.key === ' ') { event.preventDefault(); toggle(openName === name ? '' : name, true); }
    });
  });
  // Mega menus open exclusively on click / keyboard, never on hover.
  if (backdrop) backdrop.addEventListener('click', function () { toggle('', false); });
  document.addEventListener('click', function (event) {
    if (openName && !header.contains(event.target)) toggle('', false);
  });
  document.addEventListener('focusin', function (event) {
    if (openName && !header.contains(event.target)) toggle('', false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.defaultPrevented || event.key !== 'Escape' || !openName) return;
    event.preventDefault();
    const current = triggers.find(button => button.dataset.megaToggle === openName);
    toggle('', false);
    if (current) current.focus();
  });
  const tabs = Array.from(header.querySelectorAll('[data-collection-tab]'));
  const panes = Array.from(header.querySelectorAll('[data-collection-pane]'));
  const tablist = header.querySelector('.df-mega-tabs');
  const mobileTabs = window.matchMedia('(max-width:760px)');
  const syncOrientation = () => tablist?.setAttribute('aria-orientation', mobileTabs.matches ? 'horizontal' : 'vertical');
  syncOrientation();
  mobileTabs.addEventListener?.('change', syncOrientation);
  function activateTab(name, focus) {
    tabs.forEach(function (tab) {
      const active = tab.dataset.collectionTab === name;
      tab.classList.toggle('is-current', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
      tab.tabIndex = active ? 0 : -1;
      if (active && focus) tab.focus();
    });
    panes.forEach(function (pane) { pane.hidden = pane.dataset.collectionPane !== name; });
  }
  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () { activateTab(tab.dataset.collectionTab, false); });
    tab.addEventListener('keydown', function (event) {
      if (!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
      event.preventDefault();
      const delta = ['ArrowRight','ArrowDown'].includes(event.key) ? 1 : -1;
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : (index + delta + tabs.length) % tabs.length;
      activateTab(tabs[next].dataset.collectionTab, true);
    });
  });
  const filter = header.querySelector('[data-category-filter]');
  if (filter) {
    const cats = Array.from(header.querySelectorAll('[data-category-name]'));
    const empty = header.querySelector('[data-category-no-results]');
    filter.addEventListener('input', function () {
      const value = filter.value.trim().toLocaleLowerCase('it');
      let count = 0;
      cats.forEach(function (cat) {
        const text = (cat.textContent || '').toLocaleLowerCase('it');
        cat.hidden = !text.includes(value);
        if (!cat.hidden) count++;
      });
      if (empty) empty.hidden = count > 0;
    });
  }
})();
