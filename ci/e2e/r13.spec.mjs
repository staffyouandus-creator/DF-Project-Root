import { test, expect } from '@playwright/test';

const appPath = '/__df_next_r13/';

function parseDisplayedPrice(value) {
  const normalized = value.replace(/[^0-9,.-]/g, '').replace(/\./g, '').replace(',', '.');
  return Number(normalized);
}

test('homepage, catalog API, filters, sorting, pagination and stale-snapshot safety', async ({ page }, testInfo) => {
  const pageErrors = [];
  page.on('pageerror', error => pageErrors.push(error.message));
  page.on('console', message => {
    if (message.type() === 'error') pageErrors.push(message.text());
  });

  await page.goto(appPath);
  await expect(page.locator('h1')).toHaveText('Scopri il nuovo catalogo DealFinder');
  await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/i);
  await page.screenshot({ path: testInfo.outputPath('home-desktop.png'), fullPage: true });

  await page.getByRole('link', { name: 'Esplora il catalogo demo' }).click();
  await expect(page).toHaveURL(/\/__df_next_r13\/catalogo\/$/);
  await expect(page.locator('h1')).toHaveText('Catalogo dimostrativo');
  await expect(page.getByLabel('Marketplace')).toHaveValue('IT');
  await expect(page.locator('.catalog-status')).toContainText('4 risultati · Snapshot: fresh');
  await expect(page.locator('article.product')).toHaveCount(4);
  await page.screenshot({ path: testInfo.outputPath('catalog-desktop.png'), fullPage: true });

  await page.locator('article.product').first().getByRole('link', { name: 'Dettagli prodotto' }).click();
  await expect(page).toHaveURL(url => url.pathname === '/__df_next_r13/prodotto/' && url.searchParams.has('id'));
  await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
  await expect(page.locator('h1')).toHaveText('Cuffie wireless demo');
  await expect(page.locator('.detail-price')).toHaveText('39,99 €');
  await expect(page.getByRole('heading', { name: 'Storico prezzi' })).toBeVisible();
  await page.screenshot({ path: testInfo.outputPath('product-detail-desktop.png'), fullPage: true });
  await page.goto('/__df_next_r13/catalogo/');
  await expect(page.locator('.catalog-status')).toContainText('4 risultati · Snapshot: fresh');
  await page.getByLabel('Risultati per pagina').selectOption('2');
  await expect(page.locator('article.product')).toHaveCount(2);

  await page.getByLabel('Categoria').selectOption('tech');
  await expect(page.locator('.catalog-status')).toContainText('3 risultati · Snapshot: fresh');
  await expect(page.locator('article.product')).toHaveCount(2);

  await page.getByLabel('Ordina').selectOption('price_asc');
  await expect(page.locator('.catalog-status')).toContainText('3 risultati · Snapshot: fresh');
  const prices = (await page.locator('article.product .price').allTextContents()).map(parseDisplayedPrice);
  expect(prices).toHaveLength(2);
  expect(prices[0]).toBeLessThanOrEqual(prices[1]);

  await page.getByRole('button', { name: 'Successiva' }).click();
  await expect(page.getByText('Pagina 2')).toBeVisible();
  await expect(page.locator('article.product')).toHaveCount(1);
  await expect(page.getByRole('button', { name: 'Precedente' })).toBeEnabled();

  await page.getByLabel('Marketplace').selectOption('DE');
  await expect(page.locator('.catalog-status')).toContainText('0 risultati · Snapshot: stale');
  await expect(page.locator('article.product')).toHaveCount(0);
  await expect(page.getByRole('button', { name: 'Successiva' })).toBeDisabled();

  await page.goto('/__df_next_r13/collezioni/');
  await expect(page.locator('h1')).toHaveText('Collezioni di offerte');
  await expect(page.locator('.collection-card')).toHaveCount(14);

  await page.goto('/__df_next_r13/categorie/');
  await expect(page.locator('h1')).toHaveText('Offerte per categoria');
  await expect(page.locator('.collection-card')).toHaveCount(6);

  await page.goto('/__df_next_r13/brand/');
  await expect(page.locator('h1')).toHaveText('Brand del catalogo');
  await expect(page.locator('.brand-directory__item')).toHaveCount(3);

  await page.goto('/__df_next_r13/codici-promo/');
  await expect(page.locator('h1')).toHaveText('Codici promo');
  await expect(page.getByText(/Nessun codice nel fixture R12/i)).toBeVisible();

  expect(pageErrors).toEqual([]);
});

test('responsive layout, light/dark themes and basic document semantics', async ({ page }, testInfo) => {
  await page.goto(appPath + 'catalogo/');
  await expect(page.locator('.catalog-status')).toContainText('Snapshot: fresh');
  await expect(page.locator('h1')).toHaveCount(1);
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');

  const screenshots = new Set([375, 1280]);
  for (const colorScheme of ['light', 'dark']) {
    await page.emulateMedia({ colorScheme });
    for (const width of [375, 768, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      const dimensions = await page.evaluate(() => ({
        viewport: window.innerWidth,
        document: document.documentElement.scrollWidth,
      }));
      expect(dimensions.document, `horizontal overflow in ${colorScheme} at ${width}px`)
        .toBeLessThanOrEqual(dimensions.viewport);
      if (screenshots.has(width)) {
        await page.screenshot({
          path: testInfo.outputPath(`catalog-${colorScheme}-${width}.png`),
          fullPage: true,
        });
      }
    }
  }

  await page.emulateMedia({ colorScheme: 'dark' });
  const darkBackground = await page.locator('body').evaluate(element => getComputedStyle(element).backgroundColor);
  await page.emulateMedia({ colorScheme: 'light' });
  const lightBackground = await page.locator('body').evaluate(element => getComputedStyle(element).backgroundColor);
  expect(darkBackground).not.toEqual(lightBackground);
});

test('mobile navigation and explicit theme toggle work', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 844 });
  await page.goto(appPath);
  const navigation = page.getByRole('navigation', { name: 'Navigazione principale' });
  await expect(navigation).toBeHidden();
  await page.getByRole('button', { name: 'Apri navigazione' }).click();
  await expect(navigation).toBeVisible();
  await navigation.getByRole('link', { name: 'Collezioni' }).click();
  await expect(page).toHaveURL(url => url.pathname === '/__df_next_r13/collezioni/');

  const themeToggle = page.getByRole('button', { name: 'Cambia tema' });
  await themeToggle.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await themeToggle.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
});
