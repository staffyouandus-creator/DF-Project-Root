'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { pathToFileURL } = require('node:url');
const path = require('node:path');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || '/usr/bin/chromium', args: ['--no-sandbox', '--disable-background-networking'] });
  const page = await browser.newPage({ viewport: { width: 375, height: 760 } });
  let n = 0; const check = (v, message) => { assert.ok(v, message); n++; };
  const external = [], errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.route(/https?:\/\//, route => { external.push(route.request().url()); return route.abort(); });
  try {
    await page.goto(pathToFileURL(path.join(__dirname, 'demo.html')).href);
    const input = page.getByRole('combobox');
    await input.fill('co'); await input.press('ArrowDown');
    check(await input.getAttribute('aria-activedescendant') !== null, 'keyboard active option');
    await input.press('Enter'); check((await input.inputValue()) === 'Blue compass', 'keyboard selected first');
    check((await input.getAttribute('aria-expanded')) === 'false', 'list closed on selection');
    await input.fill('paper'); await input.press('Escape');
    check((await input.getAttribute('aria-expanded')) === 'false', 'escape closes');
    const opener = page.getByRole('button', { name: 'Square', exact: true }); await opener.click();
    const modal = page.getByRole('dialog'); check(await modal.isVisible(), 'gallery modal visible');
    await page.keyboard.press('ArrowRight'); check((await modal.locator('[data-caption-text]').textContent()) === 'Example triangle', 'gallery arrow moves');
    await page.keyboard.press('Escape'); check(!await modal.isVisible(), 'escape dismisses gallery');
    check(await opener.evaluate(el => document.activeElement === el), 'gallery restores focus');
    await page.locator('#directory input').fill('Cedar'); check((await page.locator('#directory li').count()) === 1, 'directory local filter'); await page.getByRole('button',{name:'Example Cedar'}).click(); check((await page.locator('#directory [role=status]').textContent()).includes('Local directory selection'), 'directory local navigation');
    await page.locator('#carousel [data-next]').click(); check((await page.locator('#carousel [data-slide]').textContent()) === 'Second illustrative panel', 'carousel next');
    check((await page.locator('#cards article').count()) === 4, 'four synthetic cards'); await page.getByRole('button',{name:'Articles',exact:true}).click(); check((await page.locator('#cards article').count())===1,'local article navigation');
    await page.locator('#consent [data-accept]').click(); check((await page.locator('#consent [role=status]').textContent()).includes('no-op'), 'consent remains no-op');
    await page.locator('#contact button').click(); check((await page.locator('#contact textarea').getAttribute('aria-invalid')) === 'true', 'invalid demo example');
    await page.locator('#contact textarea').fill('Fabricated example'); await page.locator('#contact button').click();
    check((await page.locator('#contact [role=status]').textContent()).includes('Nothing was sent'), 'local validation only');
    await page.locator('#worker button').click(); check((await page.locator('#worker [role=status]').textContent()).includes('No worker'), 'no registration');
    check((await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)), '375px no horizontal overflow');
    check(external.length === 0, 'no outward requests'); check(errors.length === 0, 'no page exceptions');
    console.log('PASS ' + n + ' browser assertions');
  } finally { await browser.close(); }
})().catch(err => { console.error(err.message); process.exitCode = 1; });
