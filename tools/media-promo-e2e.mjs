import { chromium } from 'playwright';
import sharp from 'sharp';
import fs from 'node:fs';

const baseUrl = 'http://127.0.0.1:8080';
const testPng = 'tools/tmp-e2e-upload.png';
await sharp({ create: { width: 80, height: 50, channels: 3, background: { r: 23, g: 109, b: 245 } } }).png().toFile(testPng);

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();
const fails = [];
page.on('dialog', (d) => d.accept());

// login
await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
await page.locator('[data-auth-form] input[type="email"]').fill('dev@krai.network');
await page.locator('[data-auth-form] input[type="password"]').fill('devpass123');
await page.locator('[data-auth-form] button[type="submit"]').click();
await page.waitForLoadState('networkidle');

// ---- MEDIA ----
await page.goto(baseUrl + '/admin/media', { waitUntil: 'networkidle' });
await page.locator('input[type="file"]').setInputFiles(testPng);
await page.locator('form.admin-upload button[type="submit"]').click();
await page.waitForLoadState('networkidle');
const notice = (await page.locator('.notice').first().textContent().catch(() => '')).trim();
console.log('upload notice:', notice);
if (!notice.includes('WebP')) fails.push('upload did not report webp twin');

await page.locator('.admin-media-item').first().waitFor({ timeout: 8000 });
const itemName = (await page.locator('.admin-media-item code').first().textContent()).trim();
console.log('uploaded as:', itemName);
const item = page.locator('.admin-media-item', { hasText: itemName });
const meta = (await item.locator('small').first().textContent()).trim();
console.log('media meta:', meta);
if (!meta.includes('WebP ✓')) fails.push('webp marker missing: ' + meta);
const twinOnDisk = fs.existsSync('public/assets/uploads/admin/' + itemName + '.webp');
console.log('webp twin on disk:', twinOnDisk);
if (!twinOnDisk) fails.push('webp twin file missing');

// alt save
await item.locator('input[name="alt"]').fill('Тестовий alt для скріншота');
await item.locator('button:has-text("Зберегти alt")').click();
await page.waitForLoadState('networkidle');
await page.locator('.admin-media-item').first().waitFor({ timeout: 8000 });
const altAfter = await page.locator('.admin-media-item', { hasText: itemName }).locator('input[name="alt"]').inputValue();
console.log('alt saved:', altAfter);
if (!altAfter.includes('Тестовий alt')) fails.push('alt did not persist: ' + altAfter);

// cleanup
await page.locator('.admin-media-item', { hasText: itemName }).locator('button:has-text("Видалити")').click();
await page.waitForLoadState('networkidle');

// ---- PROMOS ----
await page.goto(baseUrl + '/admin/store/promos', { waitUntil: 'networkidle' });
await page.locator('input[name="promo[code]"]').fill('e2e-code-15');
await page.locator('select[name="promo[discount_type]"]').selectOption('percent');
await page.locator('input[name="promo[discount_value]"]').fill('15');
await page.locator('input[name="promo[max_uses]"]').fill('50');
await page.locator('form[action$="/admin/store/promos"] button[type="submit"]').first().click();
await page.waitForLoadState('networkidle');
const promoRow = page.locator('.admin-table tbody tr', { hasText: 'E2E-CODE-15' });
await promoRow.first().waitFor({ timeout: 8000 }).catch(() => fails.push('promo row missing'));
console.log('promo row found:', (await promoRow.count()) > 0);

const anon = await browser.newContext();
const anonPage = await anon.newPage();
await anonPage.goto(baseUrl + '/', { waitUntil: 'load' });
const apiResp = await anonPage.evaluate(async () => {
    const r = await fetch('http://127.0.0.1:8080/api/promo/validate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ code: 'e2e-code-15', subtotal: 200 }) });
    return r.json();
});
console.log('promo api:', JSON.stringify(apiResp));
if (!apiResp.ok || Number(apiResp.discount) !== 30) fails.push('promo validation wrong: ' + JSON.stringify(apiResp));
await anon.close();

await promoRow.locator('button:has-text("Видалити")').click();
await page.waitForLoadState('networkidle');
if (await page.locator('.admin-table tbody tr', { hasText: 'E2E-CODE-15' }).count()) fails.push('promo delete failed');

fs.rmSync(testPng, { force: true });
console.log(fails.length ? 'FAILS:\n' + fails.join('\n') : 'MEDIA + PROMO E2E PASSED');
await browser.close();
process.exit(fails.length ? 1 : 0);
