import { chromium } from 'playwright';

const baseUrl = 'http://127.0.0.1:8080';
const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();
const fails = [];
page.on('pageerror', (e) => fails.push('pageerror: ' + e.message));
page.on('console', (m) => { if (m.type() === 'error') fails.push('console: ' + m.text()); });

// 1) login
await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
await page.locator('[data-auth-form] input[type="email"]').fill('dev@krai.network');
await page.locator('[data-auth-form] input[type="password"]').fill('devpass123');
await page.locator('[data-auth-form] button[type="submit"]').click();
await page.waitForLoadState('networkidle');
if (!page.url().includes('/profile')) fails.push('login failed: ' + page.url());

// 2) settings: Ukrainian banner text + overrides
await page.goto(baseUrl + '/admin/settings', { waitUntil: 'networkidle' });
await page.locator('input[name="settings[discord_invite]"]').fill('https://discord.gg/krai-dev');
await page.locator('input[name="settings[support_email]"]').fill('help@krai.network');
await page.locator('input[name="settings[ga4_id]"]').fill('G-TEST12345');
await page.locator('input[name="settings[maintenance_banner][enabled]"]').check();
await page.locator('input[name="settings[maintenance_banner][text_uk]"]').fill('Технічні роботи 25 вересня з 02:00 до 04:00');
await page.locator('input[name="settings[maintenance_banner][text_en]"]').fill('Maintenance on Sep 25, 02:00-04:00');
await page.locator('input[name="settings[maintenance_banner][link]"]').fill('/support');
await page.locator('button[type="submit"]').click();
await page.waitForLoadState('networkidle');
if (!page.url().includes('/admin/settings')) fails.push('settings save failed: ' + page.url());

// 3) public pages reflect settings
await page.goto(baseUrl + '/', { waitUntil: 'networkidle' });
const html = await page.content();
for (const needle of ['Технічні роботи 25 вересня', 'discord.gg/krai-dev', 'help@krai.network', 'G-TEST12345']) {
    if (!html.includes(needle)) fails.push('homepage missing: ' + needle);
}
const bannerVisible = await page.locator('.site-notice-bar').isVisible();
console.log('banner visible:', bannerVisible);

// EN version shows EN banner text
await page.goto(baseUrl + '/en', { waitUntil: 'networkidle' });
const enHtml = await page.content();
if (!enHtml.includes('Maintenance on Sep 25')) fails.push('EN banner text missing');

// 4) redirects e2e
await page.goto(baseUrl + '/admin/seo', { waitUntil: 'networkidle' });
await page.locator('input[name="redirect[from]"]').fill('/old-test-page');
await page.locator('input[name="redirect[to]"]').fill('/servers');
await page.locator('select[name="redirect[code]"]').selectOption('301');
await page.locator('form[action$="/admin/seo/redirects"] button[type="submit"]').click();
await page.waitForLoadState('networkidle');

// logged-out redirect check (fresh context; browser follows redirects)
const anon = await browser.newContext();
const anonPage = await anon.newPage();
await anonPage.goto(baseUrl + '/old-test-page', { waitUntil: 'load' });
const landed = new URL(anonPage.url()).pathname;
console.log('redirect landed on:', landed);
if (landed !== '/servers') fails.push('redirect failed, landed on: ' + landed);
await anon.close();

// 5) delete the redirect
await page.goto(baseUrl + '/admin/seo', { waitUntil: 'networkidle' });
const deleteForms = page.locator('form[action$="/admin/seo/redirects/delete"]');
console.log('redirect rows:', await deleteForms.count());
await deleteForms.first().locator('button[type="submit"]').click();
await page.waitForLoadState('networkidle');
const rowsAfter = await page.locator('form[action$="/admin/seo/redirects/delete"]').count();
console.log('redirect rows after delete:', rowsAfter);
if (rowsAfter !== 0) fails.push('redirect delete failed');

// 6) disable banner again (clean state) with correct text
await page.goto(baseUrl + '/admin/settings', { waitUntil: 'networkidle' });
await page.locator('input[name="settings[maintenance_banner][enabled]"]').uncheck();
await page.locator('button[type="submit"]').click();
await page.waitForLoadState('networkidle');
await page.goto(baseUrl + '/', { waitUntil: 'networkidle' });
const bannerGone = (await page.locator('.site-notice-bar').count()) === 0;
console.log('banner disabled after save:', bannerGone);
if (!bannerGone) fails.push('banner did not turn off');

console.log(fails.length ? 'FAILS:\n' + fails.join('\n') : 'ALL ADMIN E2E PASSED');
await browser.close();
process.exit(fails.length ? 1 : 0);
