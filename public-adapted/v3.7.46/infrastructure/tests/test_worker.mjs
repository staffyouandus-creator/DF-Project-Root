import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';
const code = readFileSync(new URL('../offline-demo/worker.js', import.meta.url), 'utf8');
function load(url, scope) {
  const handlers = new Map();
  const self = {location: new URL(url), registration: {scope}, addEventListener(name, fn) {handlers.set(name, fn);}};
  vm.runInNewContext(code, {self, URL, Response});
  return handlers;
}
const base = 'http://127.0.0.1:8765/demo/';
const h = load(base+'worker.js', base);
test('only one exact local GET returns synthetic text', async () => {
  assert.deepEqual([...h.keys()], ['fetch']);
  let response;
  h.get('fetch')({request:{method:'GET',url:base+'offline-sample.txt'},respondWith(v){response=v;}});
  assert.equal(response.status, 200);
  assert.equal(await response.text(), 'Offline sample response.\n');
  assert.equal(response.headers.get('Cache-Control'), 'no-store');
});
test('all other methods, paths, origins, and query variants are untouched', () => {
  for (const [method,url] of [['POST',base+'offline-sample.txt'],['GET',base+'another.txt'],['GET',base+'offline-sample.txt?x=1'],['GET','https://example.invalid/demo/offline-sample.txt']]) {
    h.get('fetch')({request:{method,url},respondWith(){assert.fail('unexpected intercept');}});
  }
});
test('public origin or broader scope cannot activate response handler', () => {
  assert.equal(load('https://example.invalid/demo/worker.js','https://example.invalid/demo/').size,0);
  assert.equal(load(base+'worker.js','http://127.0.0.1:8765/').size,0);
});
