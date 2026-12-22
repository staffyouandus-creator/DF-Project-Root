/* Standalone educational UI components; fabricated content, no services or persistence. */
(function (root) {
  'use strict';
  function make(tag, text, attrs) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    Object.entries(attrs || {}).forEach(([name, value]) => node.setAttribute(name, String(value)));
    return node;
  }
  function filterLabels(items, text) {
    const q = String(text).trim().toLocaleLowerCase();
    return items.filter(item => String(item).toLocaleLowerCase().includes(q));
  }
  function autocomplete(container, items) {
    const input = container.querySelector('input'), list = container.querySelector('[role=listbox]');
    const status = container.querySelector('[role=status]');
    let matches = [], selected = -1;
    function close() {
      list.hidden = true; input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant'); selected = -1;
    }
    function select(index) {
      selected = index;
      [...list.children].forEach((el, i) => el.setAttribute('aria-selected', String(i === index)));
      if (index >= 0) input.setAttribute('aria-activedescendant', list.children[index].id);
      else input.removeAttribute('aria-activedescendant');
    }
    function choose(index) {
      if (index < 0 || !matches[index]) return;
      input.value = matches[index]; status.textContent = 'Selected: ' + matches[index];
      close(); input.focus();
    }
    function render() {
      matches = filterLabels(items, input.value); list.replaceChildren(); selected = -1;
      matches.forEach((text, i) => {
        const option = make('li', text, { role: 'option', id: list.id + '-option-' + i, 'aria-selected': 'false' });
        option.addEventListener('pointerdown', e => e.preventDefault());
        option.addEventListener('click', () => choose(i)); list.append(option);
      });
      list.hidden = matches.length === 0;
      input.setAttribute('aria-expanded', String(!list.hidden));
      input.removeAttribute('aria-activedescendant');
      status.textContent = matches.length + (matches.length === 1 ? ' suggestion' : ' suggestions');
    }
    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    input.addEventListener('blur', close);
    input.addEventListener('keydown', e => {
      if (e.key === 'Escape') { e.preventDefault(); close(); return; }
      if (e.key === 'Tab') { close(); return; }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (list.hidden) render(); if (!matches.length) return;
        select(e.key === 'ArrowDown' ? (selected + 1) % matches.length : (selected <= 0 ? matches.length - 1 : selected - 1));
      } else if (e.key === 'Enter' && !list.hidden && selected >= 0) {
        e.preventDefault(); choose(selected);
      }
    });
    close();
  }
  function consent(container) {
    const result = container.querySelector('[role=status]');
    // Purely local display choice; no events are collected, serialized or transmitted.
    function set(value) { result.textContent = value ? 'Demo consent: allowed (analytics remains a no-op).' : 'Demo consent: declined (analytics remains a no-op).'; }
    container.querySelector('[data-accept]').addEventListener('click', () => set(true));
    container.querySelector('[data-decline]').addEventListener('click', () => set(false));
    set(false);
  }
  function gallery(container, dialog) {
    const records = [...container.querySelectorAll('button[data-caption]')];
    const caption = dialog.querySelector('[data-caption-text]'), frame = dialog.querySelector('[data-frame]');
    let index = 0, opener = null;
    function render() {
      const current = records[index]; caption.textContent = current.dataset.caption;
      frame.textContent = current.dataset.symbol;
      frame.setAttribute('aria-label', current.dataset.caption);
      dialog.querySelector('[role=status]').textContent = (index + 1) + ' of ' + records.length;
    }
    function step(delta) { index = (index + delta + records.length) % records.length; render(); }
    records.forEach((button, i) => button.addEventListener('click', () => {
      opener = button; index = i; render(); dialog.showModal(); dialog.querySelector('[data-close]').focus();
    }));
    dialog.querySelector('[data-prev]').addEventListener('click', () => step(-1));
    dialog.querySelector('[data-next]').addEventListener('click', () => step(1));
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('keydown', event => {
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); step(event.key === 'ArrowLeft' ? -1 : 1); }
    });
    dialog.addEventListener('close', () => { if (opener) opener.focus(); });
  }
  function directory(container, names) {
    const input = container.querySelector('input'), list = container.querySelector('ul'), status = container.querySelector('[role=status]');
    function render() {
      const filtered = filterLabels(names, input.value); list.replaceChildren();
      filtered.forEach(name => {
        const row = make('li'), button = make('button', name, { type: 'button' });
        button.addEventListener('click', () => { status.textContent = 'Local directory selection: ' + name; });
        row.append(button); list.append(row);
      });
      status.textContent = filtered.length + ' matching labels';
    }
    input.addEventListener('input', render); render();
  }
  function cards(container, records, navigation) {
    function render(kind) {
      container.replaceChildren();
      records.filter(item => !kind || item.kind === kind).forEach(item => {
        const article = make('article'), title = make('h3', item.title);
        article.append(title, make('p', item.description), make('p', item.kind, { class: 'badge' }));
        container.append(article);
      });
    }
    const buttons = navigation ? [...navigation.querySelectorAll('button[data-kind]')] : [];
    buttons.forEach(button => button.addEventListener('click', () => {
      buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
      render(button.dataset.kind);
    }));
    render('');
  }
  function carousel(container, records) {
    let index = 0;
    const label = container.querySelector('[data-slide]'), status = container.querySelector('[role=status]');
    function render() { label.textContent = records[index]; status.textContent = (index + 1) + ' of ' + records.length; }
    function step(delta) { index = (index + delta + records.length) % records.length; render(); }
    container.querySelector('[data-prev]').addEventListener('click', () => step(-1));
    container.querySelector('[data-next]').addEventListener('click', () => step(1));
    render();
  }
  function feedback(container) {
    const input = container.querySelector('textarea'), status = container.querySelector('[role=status]');
    const button = container.querySelector('button');
    function preview() {
      const valid = input.value.trim().length >= 3;
      input.setAttribute('aria-invalid', String(!valid));
      status.textContent = valid ? 'Example validated locally. Nothing was sent.' : 'Enter a short, fabricated example (at least three characters).';
      if (!valid) input.focus();
    }
    button.addEventListener('click', preview);
  }
  function offlinePlaceholder(container) {
    container.querySelector('button').addEventListener('click', () => {
      container.querySelector('[role=status]').textContent = 'Simulation only. No worker was registered.';
    });
  }
  const api = Object.freeze({ filterLabels, autocomplete, consent, gallery, directory, cards, carousel, feedback, offlinePlaceholder });
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else root.DemoUI = api;
})(typeof globalThis === 'object' ? globalThis : this);
