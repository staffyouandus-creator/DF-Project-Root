'use strict';
const assert = require('node:assert/strict');
const ui = require('./components.js');
assert.deepEqual(ui.filterLabels(['Alpha', 'BETA', 'Gamma'], ' ta '), ['BETA']);
assert.deepEqual(ui.filterLabels(['Alpha', 'beta'], ''), ['Alpha', 'beta']);
assert.deepEqual(ui.filterLabels(['Alpha'], 'unknown'), []);
assert.deepEqual(ui.filterLabels(['<example>'], '<'), ['<example>']);
console.log('PASS 4 local filtering assertions');
