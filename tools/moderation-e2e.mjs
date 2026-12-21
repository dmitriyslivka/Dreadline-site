import { chromium } from 'playwright';

const baseUrl = 'http://127.0.0.1:8080';
const browser = await chromium.launch({ headless: true });
const fails = [];

async function login(page, email, password) {
    await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
    await page.locator('[data-auth-form] input[type="email"]').fill(email);
    await page.locator('[data-auth-form] input[type="password"]').fill(password);
    await page.locator('[data-auth-form] button[type="submit"]').click();
    await page.waitForLoadState('networkidle');
    return page.url();
}

// owner session
const ownerContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const owner = await ownerContext.newPage();
owner.on('dialog', (dialog) => dialog.accept());
const url = await login(owner, 'dev@krai.network', 'devpass123');
if (!url.includes('/profile')) fails.push('owner login failed: ' + url);

// find the second user id via users list
await owner.goto(baseUrl + '/admin/users', { waitUntil: 'networkidle' });
const link = owner.locator('.admin-table tbody tr', { hasText: 'dev-player' }).locator('a[href*="/admin/users/"]').first();
const href = await link.getAttribute('href');
const userId = href ? Number(href.split('/').pop()) : 0;
console.log('dev-player user id:', userId);
if (!userId) { console.error('FAILS:\n' + 'dev-player user not found'); process.exit(1); }

// ban with reason
await owner.goto(baseUrl + '/admin/users/' + userId, { waitUntil: 'networkidle' });
await owner.locator('input[name="reason"]').fill('Тестове блокування (e2e)');
await owner.locator('form[action$="/status"] button[type=submit]').click();
await owner.waitForLoadState('networkidle');
console.log('ban notices:', JSON.stringify(await owner.locator('.notice').allTextContents().catch(() => [])), 'url:', owner.url());
const bannedBadge = await owner.locator('.admin-role:has-text("Заблокований")').count();
console.log('banned badge shown:', bannedBadge > 0);
if (!bannedBadge) fails.push('ban did not reflect in UI');

// banned user login attempt
const bannedContext = await browser.newContext();
const bannedPage = await bannedContext.newPage();
const bannedUrl = await login(bannedPage, 'dev2@krai.network', 'devpass123');
const notice = await bannedPage.locator('.notice').first().textContent().catch(() => '');
console.log('banned login notice:', (notice || '').trim().slice(0, 60));
if (!notice.includes('заблоковано')) fails.push('banned login did not show rejection: ' + bannedUrl);
await bannedContext.close();

// self-ban attempt (owner tries to ban own account)
const ownHref = await owner.locator('.site-header a[href*="/profile"]').first().getAttribute('href');
await owner.goto(baseUrl + '/admin/users', { waitUntil: 'networkidle' });
const selfLink = owner.locator(`.admin-table tbody tr`, { hasText: `dev-owner` }).locator(`a[href*="/admin/users/"]`).first();
if (await selfLink.count()) {
    await selfLink.click();
    await owner.waitForLoadState('networkidle');
    const selfGuard = await owner.locator('.notice:has-text("Свій акаунт заблокувати не можна")').count();
    const banInput = await owner.locator('input[name="reason"]').count();
    console.log('self-ban guarded:', selfGuard > 0 || banInput === 0);
    if (!selfGuard && banInput > 0) fails.push('self-ban guard missing');
} else {
    console.log('self link not on list (dev-owner), skip self-ban check');
}

// unban
await owner.goto(baseUrl + '/admin/users/' + userId, { waitUntil: 'networkidle' });
const unbanFormInfo = await owner.evaluate(() => {
    const f = document.querySelector('form[action$="/status"]');
    return f ? { action: f.action, hidden: [...f.querySelectorAll('input[type=hidden]')].map((i) => i.name + '=' + i.value), buttonText: f.querySelector('button')?.textContent?.trim() } : null;
});
console.log('unban form:', JSON.stringify(unbanFormInfo));
const unbanResponses = [];
owner.on('response', (r) => { if (r.request().method() === 'POST') unbanResponses.push(r.status()); });
await owner.locator('form[action$="/status"] button[type=submit]').click();
await owner.waitForLoadState('networkidle');
console.log('unban POST statuses:', JSON.stringify(unbanResponses), 'notices:', JSON.stringify(await owner.locator('.notice').allTextContents().catch(() => [])));

// banned user can log in again
const againContext = await browser.newContext();
const againPage = await againContext.newPage();
const againUrl = await login(againPage, 'dev2@krai.network', 'devpass123');
console.log('unbanned login url:', againUrl);
if (!againUrl.includes('/profile')) fails.push('unbanned login failed: ' + againUrl);
await againContext.close();

// active session kill check: login as dev2, ban from owner, refresh dev2 page -> logged out
const victimContext = await browser.newContext();
const victim = await victimContext.newPage();
await login(victim, 'dev2@krai.network', 'devpass123');
await owner.goto(baseUrl + '/admin/users/' + userId, { waitUntil: 'networkidle' });
await owner.locator('input[name="reason"]').fill('session kill test');
await owner.locator('form[action$="/status"] button[type=submit]').click();
await owner.waitForLoadState('networkidle');
await victim.goto(baseUrl + '/profile', { waitUntil: 'networkidle' });
const killed = victim.url().includes('/login');
console.log('active session killed on refresh:', killed);
if (!killed) fails.push('active session survived ban: ' + victim.url());
await victimContext.close();

// cleanup: unban
await owner.goto(baseUrl + '/admin/users/' + userId, { waitUntil: 'networkidle' });
await owner.locator('form[action$="/status"] button[type=submit]').click();
await owner.waitForLoadState('networkidle');
await ownerContext.close();

console.log(fails.length ? 'FAILS:\n' + fails.join('\n') : 'MODERATION E2E PASSED');
await browser.close();
process.exit(fails.length ? 1 : 0);
