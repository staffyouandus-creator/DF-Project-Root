'use strict';
// Small synthetic DOM seam, not a browser or an accessibility conformance test.
const assert = require('node:assert/strict');
class Node {
  constructor(tag='div') { this.tag=tag; this.listeners={}; this.attrs={}; this.children=[]; this.dataset={}; this.hidden=false; this.textContent=''; this.value=''; this.elements={}; }
  addEventListener(type, cb) { (this.listeners[type] ||= []).push(cb); }
  emit(type, extra={}) { let prevented=false; const e={ preventDefault(){prevented=true;},...extra }; for(const cb of this.listeners[type]||[])cb(e); return prevented; }
  setAttribute(k,v) { this.attrs[k]=String(v); if(k==='id')this.id=String(v); }
  getAttribute(k) { return this.attrs[k]??null; }
  removeAttribute(k) { delete this.attrs[k]; }
  append(...nodes) { this.children.push(...nodes); }
  replaceChildren(...nodes) { this.children=nodes; }
  querySelector(k) { return this.elements[k]; }
  querySelectorAll(k) { return this.elements[k]||[]; }
  focus() { this.focused=true; }
  showModal() { this.open=true; }
  close() { this.open=false; this.emit('close'); }
}
global.document={createElement:tag=>new Node(tag)};
const ui=require('./components.js');
const container=(entries)=>{const c=new Node();for(const k of entries)c.elements[k]=new Node();return c;};
let count=0;function ck(v,msg){assert.ok(v,msg);count++;}
const ac=container(['input','[role=listbox]','[role=status]']); const input=ac.elements.input,list=ac.elements['[role=listbox]'];list.id='synthetic';
ui.autocomplete(ac,['Alpha example','Beta example','Gamma']);
input.value='example';input.emit('input');ck(list.children.length===2,'suggestions');
ck(input.getAttribute('aria-expanded')==='true','expanded');input.emit('keydown',{key:'ArrowDown'});ck(input.getAttribute('aria-activedescendant')==='synthetic-option-0','active option');
input.emit('keydown',{key:'ArrowUp'});input.emit('keydown',{key:'Enter'});ck(input.value==='Beta example'&&list.hidden,'selection wraps and closes');
input.emit('focus');input.emit('keydown',{key:'Escape'});ck(list.hidden,'escape');
const gd=container(['button[data-caption]']);const open1=new Node('button'),open2=new Node('button');open1.dataset={caption:'Circle',symbol:'●'};open2.dataset={caption:'Square',symbol:'■'};gd.elements['button[data-caption]']=[open1,open2];
const dialog=container(['[data-caption-text]','[data-frame]','[role=status]','[data-prev]','[data-next]','[data-close]']);
ui.gallery(gd,dialog);open1.emit('click');ck(dialog.open===true,'gallery opens');dialog.emit('keydown',{key:'ArrowRight'});ck(dialog.elements['[data-caption-text]'].textContent==='Square','gallery arrow');dialog.elements['[data-close]'].emit('click');ck(!dialog.open&&open1.focused,'focus restoration');
const consent=container(['[data-accept]','[data-decline]','[role=status]']);ui.consent(consent);consent.elements['[data-accept]'].emit('click');ck(consent.elements['[role=status]'].textContent.includes('no-op'),'consent inert');
const dir=container(['input','ul','[role=status]']);ui.directory(dir,['Demo one','Demo two']);dir.elements.input.value='two';dir.elements.input.emit('input');ck(dir.elements.ul.children.length===1,'directory');dir.elements.ul.children[0].children[0].emit('click');ck(dir.elements['[role=status]'].textContent.includes('Local directory selection'),'directory local navigation');
const carousel=container(['[data-slide]','[role=status]','[data-prev]','[data-next]']);ui.carousel(carousel,['First','Second']);carousel.elements['[data-prev]'].emit('click');ck(carousel.elements['[data-slide]'].textContent==='Second','carousel wrap');
const cards=new Node();ui.cards(cards,[{title:'<plain>',description:'Example',kind:'Demo'}]);ck(cards.children[0].children[0].textContent==='<plain>','card text not markup');const nav=container(['button[data-kind]']);const all=new Node('button'),article=new Node('button');all.dataset.kind='';article.dataset.kind='Article';nav.elements['button[data-kind]']=[all,article];ui.cards(cards,[{title:'One',description:'Example',kind:'Product'},{title:'Two',description:'Example',kind:'Article'}],nav);article.emit('click');ck(cards.children.length===1&&article.getAttribute('aria-pressed')==='true','article navigation');
const form=container(['textarea','button','[role=status]']);ui.feedback(form);form.elements.button.emit('click');ck(form.elements.textarea.getAttribute('aria-invalid')==='true','validation invalid');form.elements.textarea.value='fabricated';form.elements.button.emit('click');ck(form.elements['[role=status]'].textContent.includes('Nothing was sent'),'validation local');
const offline=container(['button','[role=status]']);ui.offlinePlaceholder(offline);offline.elements.button.emit('click');ck(offline.elements['[role=status]'].textContent.includes('No worker'),'offline placeholder inert');
console.log('PASS '+count+' synthetic DOM assertions');
