// Legacy reference; not a supported remaster command. See tools/LEGACY-QA.md.
import { chromium } from 'playwright';

const baseUrl = 'http://127.0.0.1:8000';
const outDir = 'C:/Users/warga/.codex/visualizations/2026/08/31/01a056f4-cada-7cb1-81cc-8b01de77c3d9';
const desktopRoutes = ['/', '/servers', '/servers/minecraft-anarchy-plus', '/monitoring', '/store', '/cart', '/checkout', '/news', '/news/krai-network-site-update-september-2026', '/rules', '/wiki', '/login', '/register', '/forgot-password', '/support', '/privacy', '/terms', '/cookies', '/modes/dayz-stalker-rp', '/modes/minecraft-survival-plus', '/modes/gmod-darkrp'];

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 1080 } });
const page = await context.newPage();
const failures = [];
page.on('pageerror', (error) => failures.push(`pageerror: ${error.message}`));
page.on('console', (message) => { if (message.type() === 'error') failures.push(`console: ${message.text()}`); });

for (const route of desktopRoutes) {
    const response = await page.goto(baseUrl + route, { waitUntil: 'networkidle' });
    if (!response || response.status() >= 400) failures.push(`${route}: HTTP ${response?.status() ?? 'no response'}`);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
    if (overflow) failures.push(`${route}: horizontal overflow`);
}

const roadmapResponse = await page.request.get(baseUrl + '/roadmap');
if (roadmapResponse.status() !== 404 || !(await roadmapResponse.text()).includes('Дорожня карта недоступна')) failures.push('roadmap: private 404 page is missing');

await page.goto(baseUrl + '/', { waitUntil: 'networkidle' });
await page.locator('[data-copy="mc.krai.network"]').click();
if (!(await page.locator('[data-toast]').isVisible())) failures.push('home: copy toast not visible');
await page.screenshot({ path: `${outDir}/krai-home-empty-qa.png`, fullPage: false });

await page.goto(baseUrl + '/store', { waitUntil: 'networkidle' });
if ((await page.locator('[data-product-card]:visible').count()) !== 0) failures.push('store: demo products are visible');
if ((await page.locator('[data-product-empty]').isVisible()) !== true) failures.push('store: empty state is not visible');
if ((await page.locator('[data-add-cart]').count()) !== 0) failures.push('store: add-to-cart controls exist without products');

await page.goto(baseUrl + '/checkout', { waitUntil: 'networkidle' });
if (!(await page.locator('[data-checkout-empty]').isVisible())) failures.push('checkout: empty state is not visible');
if (!(await page.locator('[data-checkout-panel]').isHidden())) failures.push('checkout: empty panel is visible');
if (!(await page.locator('[data-pay-button]').isDisabled())) failures.push('checkout: payment button is enabled without cart');

await page.goto(baseUrl + '/servers', { waitUntil: 'networkidle' });
if ((await page.locator('[data-server-card]:visible').count()) !== 3) failures.push('servers: configured server rows are missing');
await page.locator('[data-server-search]').fill('DayZ');
if ((await page.locator('[data-server-card]:visible').count()) !== 1) failures.push('servers: KRAI ZONE search did not match');
await page.locator('[data-server-search]').fill('Anarchy Plus');
if ((await page.locator('[data-server-card]:visible').count()) !== 1) failures.push('servers: Anarchy Plus search did not match');

const monitoringResponse = await page.request.get(baseUrl + '/api/monitoring');
const monitoring = await monitoringResponse.json();
if (monitoring.source !== 'live') failures.push('monitoring API: source is not live');
if (monitoring.stats?.configured_count !== 3) failures.push('monitoring API: configured count is not 3');
if (monitoring.stats?.server_count !== 2) failures.push('monitoring API: monitored count is not 2');
if (monitoring.status_counts?.pending !== 1) failures.push('monitoring API: pending status is missing');
if (monitoring.status_counts?.beta !== 2) failures.push('monitoring API: beta status count is missing');
if (monitoring.status_counts?.development !== 3) failures.push('monitoring API: development count is missing');
for (const [slug, maximum] of [['gmod-krai-city', 100], ['dayz-krai-zone', 50]]) {
    const server = (monitoring.servers || []).find((item) => item.slug === slug);
    if (!server || server.status !== 'beta' || server.online !== 0 || server.max !== maximum || !Number.isFinite(Number(server.ping)) || server.source !== 'live') failures.push(`monitoring API: ${slug} beta payload is incomplete`);
}

await page.goto(baseUrl + '/monitoring', { waitUntil: 'networkidle' });
if ((await page.locator('.monitor-row:visible').count()) !== 3) failures.push('monitoring: configured rows are missing');
if ((await page.locator('.monitoring-notice').count()) !== 0) failures.push('monitoring: internal integration notice is visible');

await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
if ((await page.locator('[data-auth-form] input[name="_token"]').count()) !== 1) failures.push('auth: login CSRF field is missing');
const discordOAuthLink = page.locator('a[href*="/auth/discord"]');
const steamOAuthLink = page.locator('a[href*="/auth/steam"]');
if (await discordOAuthLink.count() > 1) failures.push('auth: duplicate Discord OAuth links are present');
if (await steamOAuthLink.count() > 1) failures.push('auth: duplicate Steam OAuth links are present');
await page.locator('[data-auth-form] input[type="email"]').fill('qa@example.com');
await page.locator('[data-auth-form] input[type="password"]').fill('not-a-real-password');
await page.locator('[data-auth-form] button[type="submit"]').click();
await page.waitForLoadState('networkidle');
if (!(await page.locator('.notice').filter({ hasText: /Сервіс авторизації|Невірний email|недоступний/ }).isVisible())) failures.push('auth: server-side login feedback is missing');
if (await page.locator('[data-toast]').evaluate((element) => element.classList.contains('is-visible'))) failures.push('auth: login is still intercepted by demo toast');
const loginToken = await page.locator('[data-auth-form] input[name="_token"]').inputValue();
const loginPost = await page.request.post(baseUrl + '/login', { form: { _token: loginToken }, maxRedirects: 0 });
if (loginPost.status() !== 302 || !loginPost.headers().location?.includes('/login')) failures.push('auth: direct login POST fallback is missing');

await page.goto(baseUrl + '/forgot-password', { waitUntil: 'networkidle' });
if ((await page.locator('[data-forgot-form] input[name="_token"]').count()) !== 1) failures.push('auth: reset CSRF field is missing');
await page.locator('[data-forgot-form] input[type="email"]').fill('qa@example.com');
await page.locator('[data-forgot-form] button[type="submit"]').click();
await page.waitForLoadState('networkidle');
if (!(await page.locator('.notice').filter({ hasText: /Сервіс авторизації|Якщо акаунт|недоступний/ }).isVisible())) failures.push('auth: server-side password reset feedback is missing');
if (await page.locator('[data-toast]').evaluate((element) => element.classList.contains('is-visible'))) failures.push('auth: reset is still intercepted by demo toast');

await page.goto(baseUrl + '/reset-password?token=invalid', { waitUntil: 'networkidle' });
if ((await page.locator('form[action*="/reset-password"] input[name="password_confirmation"]').count()) !== 1) failures.push('auth: password confirmation field is missing');

await page.goto(baseUrl + '/support', { waitUntil: 'networkidle' });
if ((await page.locator('[data-support-form]').count()) !== 0) failures.push('support: disabled service still exposes a ticket form');
if (!(await page.locator('.notice.notice-info').filter({ hasText: 'Нові тікети зараз не приймаються' }).isVisible())) failures.push('support: disabled service notice is missing');
const supportPost = await page.request.post(baseUrl + '/support', { form: { subject: 'qa', message: 'qa direct post' }, maxRedirects: 0 });
if (supportPost.status() !== 302 || !supportPost.headers().location?.includes('/support')) failures.push('support: direct POST is not rejected safely');

await page.goto(baseUrl + '/servers', { waitUntil: 'networkidle' });
if ((await page.locator('meta[name="robots"]').getAttribute('content')) !== 'index,follow') failures.push('seo: public server page is not indexable');
if (!(await page.locator('link[rel="alternate"][hreflang="en"]').getAttribute('href'))?.includes('/en/servers')) failures.push('seo: English alternate is missing');
await page.goto(baseUrl + '/store', { waitUntil: 'networkidle' });
if ((await page.locator('meta[name="robots"]').getAttribute('content')) !== 'noindex,nofollow') failures.push('seo: empty store page is indexable');
const sitemapResponse = await page.request.get(baseUrl + '/sitemap.xml');
const sitemap = await sitemapResponse.text();
if (sitemap.includes('krai.network/store') || sitemap.includes('krai.network/roadmap')) failures.push('seo: empty/private sections are present in sitemap');
if (!sitemap.includes('/news')) failures.push('seo: published news is missing from sitemap');
const robotsResponse = await page.request.get(baseUrl + '/robots.txt');
if (!/^Sitemap:\s+\S+\/sitemap\.xml/m.test(await robotsResponse.text())) failures.push('seo: robots sitemap URL is incorrect');

const mobileContext = await browser.newContext({ viewport: { width: 390, height: 844 } });
const mobile = await mobileContext.newPage();
mobile.on('pageerror', (error) => failures.push(`mobile pageerror: ${error.message}`));
await mobile.goto(baseUrl + '/', { waitUntil: 'networkidle' });
await mobile.locator('[data-menu-toggle]').click();
if ((await mobile.locator('[data-menu-toggle]').getAttribute('aria-expanded')) !== 'true') failures.push('mobile: menu did not open');
if ((await mobile.locator('[data-menu]').evaluate((element) => getComputedStyle(element).display)) === 'none') failures.push('mobile: navigation remains hidden after opening');
for (const route of ['/store', '/monitoring', '/servers', '/checkout', '/news', '/modes/dayz-stalker-rp']) {
    await mobile.goto(baseUrl + route, { waitUntil: 'networkidle' });
    if (await mobile.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1)) failures.push(`mobile ${route}: horizontal overflow`);
}

await page.goto(baseUrl + '/modes/dayz-stalker-rp', { waitUntil: 'networkidle' });
await page.locator('[data-zone-pda]').scrollIntoViewIfNeeded();
await page.waitForTimeout(700);
for (const selector of ['#pdaCapture', '.faction-rail', '.event-inspector', '.demo-controls', '.event-journal']) {
    if ((await page.locator(selector).count()) !== 1) failures.push(`A-life: prototype block is missing ${selector}`);
}
await page.locator('#jumpConvoy').click();
const convoyPositions = [];
for (let index = 0; index < 5; index += 1) {
    convoyPositions.push(await page.locator('#convoyUnits .vehicle').first().getAttribute('transform'));
    await page.waitForTimeout(180);
}
if (new Set(convoyPositions).size < 2) failures.push('A-life: convoy motion is static');
const beforePause = await page.locator('#scenarioClock').textContent();
await page.locator('#togglePlayback').click();
await page.waitForTimeout(400);
const afterPause = await page.locator('#scenarioClock').textContent();
if (beforePause !== afterPause || !(await page.locator('#playLabel').textContent()).includes('Продовжити')) failures.push('A-life: pause control failed');
await page.locator('#togglePlayback').click();
await page.locator('#jumpEmission').click();
if (!['warning', 'emission', 'recovery'].includes(await page.locator('#pdaCapture').getAttribute('data-phase'))) failures.push('A-life: emission jump failed');

await mobileContext.close();
await context.close();
await browser.close();

if (failures.length) {
    console.error(failures.join('\n'));
    process.exit(1);
}
console.log(`Browser QA passed: ${desktopRoutes.length} routes, live beta monitoring, news, A-life motion, empty store/checkout, and mobile overflow/menu checks.`);
