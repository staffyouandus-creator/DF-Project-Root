/* All records are invented and used only to illustrate generic presentation. */
'use strict';
const byId = id => document.getElementById(id);
DemoUI.consent(byId('consent'));
DemoUI.autocomplete(byId('suggestions'), ['Amber notebook', 'Blue compass', 'Copper lantern', 'Paper model', 'Wooden frame']);
DemoUI.gallery(byId('gallery'), document.querySelector('dialog'));
DemoUI.directory(byId('directory'), ['Example Atlas', 'Example Beacon', 'Example Cedar']);
DemoUI.carousel(byId('carousel'), ['First illustrative panel', 'Second illustrative panel', 'Third illustrative panel']);
DemoUI.cards(byId('cards'), [
  { title: 'Paper model', description: 'Fabricated product illustration, no price or offer.', kind: 'Product' },
  { title: 'Design shapes', description: 'Fabricated discovery content.', kind: 'Discovery' },
  { title: 'Making a sketch', description: 'A fabricated article excerpt.', kind: 'Article' },
  { title: 'Wooden frame', description: 'Fabricated search result, no account action.', kind: 'Result' }
], byId('card-nav'));
DemoUI.feedback(byId('contact'));
DemoUI.offlinePlaceholder(byId('worker'));
