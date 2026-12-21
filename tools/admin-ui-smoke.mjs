// Legacy reference; not a supported remaster command. See tools/LEGACY-QA.md.
import { chromium } from 'playwright';
import fs from 'node:fs';

const css = fs.readFileSync(new URL('../public/assets/css/app.min.css', import.meta.url), 'utf8') + fs.readFileSync(new URL('../public/assets/css/admin.min.css', import.meta.url), 'utf8');
const js = fs.readFileSync(new URL('../public/assets/js/admin.js', import.meta.url), 'utf8');
const permissions = [
    'dashboard.view', 'games.view', 'games.manage', 'servers.view', 'servers.create', 'servers.edit', 'servers.maintenance', 'servers.archive', 'monitoring.view',
    'partners.view', 'partners.create', 'partners.edit', 'partners.archive', 'partners.manage_tier', 'partners.applications', 'news.view', 'news.create', 'news.edit',
    'news.publish', 'news.archive', 'pages.view', 'pages.manage', 'media.manage', 'media.upload', 'media.delete', 'products.view', 'products.manage', 'orders.view',
    'orders.manage', 'orders.refund', 'users.view', 'users.manage', 'users.notes', 'roles.manage', 'audit.view', 'system.logs.view', 'settings.manage',
];
const games = [{ id: 1, name: 'Minecraft', slug: 'minecraft', server_count: 1, enabled: 1, sort_order: 1, updated_at: '2026-09-28 10:00:00' }];
const servers = [{ id: 7, game_id: 1, game_name: 'Minecraft', name: 'KRAI MC', slug: 'krai-mc', release_status: 'online', online: 1, maintenance_mode: 0, current_players: 34, max_players: 100, ping: 41, game_mode: 'Анархія Плюс', visible: 1, featured: 1, updated_at: '2026-09-28 10:00:00' }];
const tiers = [{ id: 1, name: 'Bronze', slug: 'bronze', display_name_uk: 'Бронза', display_name_en: 'Bronze', enabled: 1, priority: 1, partner_count: 1 }];
const categories = [{ id: 2, name: 'Новини', slug: 'news', enabled: 1, sort_order: 1 }];
const articles = [{ id: 4, title_uk: 'Оновлення KRAI', slug: 'update-krai', status: 'draft', category_name: 'Новини', author_name: 'Editor', has_en_translation: 0, updated_at: '2026-09-28 09:00:00', featured: 0, pinned: 0 }];
const apiCalls = [];
const pageHtml = () => `<!doctype html><html lang="uk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>KRAI Admin QA</title><style>${css}</style></head><body data-page="admin"><div class="site-underlay">
<div class="admin-shell" data-admin-shell data-admin-base="/admin" data-api-base="/admin/api"><div class="admin-scrim" data-admin-scrim hidden></div>
<aside class="admin-sidebar" id="admin-sidebar"><div class="admin-brand-row"><a class="admin-brand" href="/admin"><span class="admin-brand__mark">K</span><span class="admin-brand__text"><strong>KRAI</strong><small>NETWORK <i>CONTROL</i></small></span></a><button data-admin-collapse>‹</button></div>
<nav class="admin-nav" data-admin-navigation><a class="admin-nav__link" data-admin-link data-view="dashboard" data-permission="dashboard.view" href="/admin?view=dashboard">Головна</a>
<section class="admin-nav__group" data-nav-group><h2><button type="button" data-nav-group-toggle>Ігрова мережа</button></h2><a class="admin-nav__link" data-admin-link data-view="games" data-permission="games.view" href="/admin?view=games">Ігри</a><a class="admin-nav__link" data-admin-link data-view="servers" data-permission="servers.view" href="/admin?view=servers">Сервери</a><a class="admin-nav__link" data-admin-link data-view="monitoring" data-permission="monitoring.view" href="/admin?view=monitoring">Моніторинг</a></section>
<section class="admin-nav__group" data-nav-group><h2><button type="button" data-nav-group-toggle>Партнери</button></h2><a class="admin-nav__link" data-admin-link data-view="partners" data-permission="partners.view" href="/admin?view=partners">Партнери</a><a class="admin-nav__link" data-admin-link data-view="tiers" data-permission="partners.manage_tier" href="/admin?view=tiers">Рівні</a><a class="admin-nav__link" data-admin-link data-view="applications" data-permission="partners.applications" href="/admin?view=applications">Заявки</a></section>
<section class="admin-nav__group" data-nav-group><h2><button type="button" data-nav-group-toggle>Контент</button></h2><a class="admin-nav__link" data-admin-link data-view="news" data-permission="news.view" href="/admin?view=news">Новини</a><a class="admin-nav__link" data-admin-link data-view="pages" data-permission="pages.view" href="/admin?view=pages">Сторінки</a><a class="admin-nav__link" data-admin-link data-view="media" data-permission="media.manage" href="/admin?view=media">Медіа</a></section></nav>
<footer class="admin-sidebar__footer">Панель захищена</footer></aside><div class="admin-workspace"><header class="admin-topbar"><button data-admin-menu-toggle aria-expanded="false">☰</button><div class="admin-breadcrumbs"><a href="/admin">Адмін-панель</a><span>/</span><strong data-admin-breadcrumb></strong></div><form data-admin-search-form><input data-admin-search name="q" placeholder="Пошук у розділі"></form><button data-admin-notifications title="Немає API"></button><span data-admin-role></span></header><main class="admin-content" data-admin-root></main></div>
<div class="admin-toast" role="status" aria-live="polite" data-admin-toast></div></div></div><script>${js}</script></body></html>`;

function responseFor(path, method) {
    if (method !== 'GET') {
        if (method === 'POST' && path === 'news') return { data: { id: 55, slug: 'qa-news', status: 'draft', updated_at: '2026-09-29 12:10:00' } };
        if (method === 'PATCH' && path === 'news/55/autosave') return { data: { last_autosaved_at: '2026-09-29 12:11:00', warnings: [] } };
        if (method === 'POST' && path === 'games') return { data: { id: 2, name: 'QA Game', slug: 'qa-game' } };
        if (method === 'POST' && path === 'partners') return { data: { id: 9, name: 'QA Partner' } };
        return { data: { ok: true } };
    }
    if (!path) return { data: { role: 'owner', role_label: 'Власник', csrf_token: 'qa-token', permissions } };
    if (path === 'dashboard') return { data: { stats: { total_users: 384, new_users: 12, banned_users: 2, total_servers: 3, online_servers: 2, current_players: 34, draft_news: 4, scheduled_news: 1, open_tickets: 5, pending_partner_applications: 2, visible_partners: 1, orders_pending: 3, orders_paid_total: 12800.5 }, server_states: [{ name: 'KRAI MC', online: 1, maintenance_mode: 0, current_players: 34, max_players: 100, ping: 41 }], latest_orders: [], open_ticket_list: [{ public_code: 'TK-004', subject: 'Проблема з входом', status: 'pending', username: 'Player' }], recent_admin_actions: [], system_warnings: [], generated_at: '2026-09-29 12:00:00' } };
    if (path === 'games') return { data: { rows: games, meta: { page: 1, pages: 1, total: 1, limit: 20 } } };
    if (path === 'games/options') return { data: games };
    if (path === 'partners/tiers') return { data: tiers };
    if (path === 'partners') return { data: { rows: [], meta: { page: 1, pages: 1, total: 0, limit: 20 } } };
    if (path === 'news/categories' || path === 'store/categories') return { data: categories };
    if (path === 'news/55') return { data: { id: 55, slug: 'qa-news', title_uk: 'Тестова новина', status: 'draft', content_json: { schema: 'krai/doc/v1', blocks: [{ type: 'paragraph', text: 'Початковий текст новини.' }] }, content_json_en: { schema: 'krai/doc/v1', blocks: [] }, category_id: 1, updated_at: '2026-09-29 12:10:00' } };
    if (path === 'news') return { data: { rows: articles, meta: { page: 1, pages: 1, total: 1, limit: 20 } } };
    if (path === 'servers') return { data: { rows: servers, meta: { page: 1, pages: 1, total: servers.length, limit: 20 } } };
    if (path === 'servers/7') return { data: servers[0] };
    if (path === 'news/55/revisions') return { data: [{ revision_number: 1, locale: 'uk', editor_name: 'QA Admin', created_at: '2026-09-29 12:00:00' }] };
    if (path === 'system/logs') return { data: { lines: [{ level: 'warning', service: 'qa', message: 'Sample warning', timestamp: '2026-09-29 11:00:00' }, { level: 'error', service: 'qa', message: 'Sample error', timestamp: '2026-09-29 11:05:00' }] } };
    if (path === 'roles') return { data: { roles: [{ slug: 'owner', label: 'Власник', permissions: ['dashboard.view'] }], permissions: { 'dashboard.view': { label: 'Огляд мережі', group: 'Система' } } } };
    return { data: { rows: [], meta: { page: 1, pages: 1, total: 0, limit: 20 } } };
}

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

async function waitForCall(method, path, count = 1) {
    for (let attempt = 0; attempt < 50; attempt += 1) {
        if (apiCalls.filter((call) => call.method === method && call.path === path).length >= count) return;
        await new Promise((resolve) => setTimeout(resolve, 50));
    }
    throw new Error(`Timed out waiting for mocked ${method} /${path}.`);
}

const browser = await chromium.launch({ headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
const pageErrors = [];
page.on('pageerror', (error) => pageErrors.push(error.message));
await page.route('**/*', async (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/admin') {
        await route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: pageHtml() });
        return;
    }
    if (url.pathname.startsWith('/admin/api')) {
        const path = url.pathname.replace('/admin/api', '').replace(/^\//, '');
        const method = route.request().method();
        apiCalls.push({ method, path });
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(responseFor(path, method)) });
        return;
    }
    if (url.pathname.endsWith('.svg')) {
        await route.fulfill({ status: 200, contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"></svg>' });
        return;
    }
    await route.fulfill({ status: 204, body: '' });
});

try {
    await page.goto('http://krai-admin.test/admin?view=dashboard');
    await page.getByRole('heading', { name: 'Головна', level: 1 }).waitFor();
    assert(await page.getByText('Гравці онлайн').count(), 'Dashboard metrics did not render.');
    assert(await page.getByText('KRAI MC').count(), 'Dashboard server state did not render.');
    assert(!(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)), 'Desktop dashboard overflows horizontally.');
    await page.screenshot({ path: 'C:/Users/warga/AppData/Local/Temp/krai-admin-dashboard.png', fullPage: true });

    await page.goto('http://krai-admin.test/admin?view=games');
    await page.getByRole('heading', { name: 'Ігри', level: 1 }).waitFor();
    assert(await page.getByText('Minecraft').count(), 'Games list did not render the API row.');
    await page.getByRole('button', { name: /Додати гру/ }).click();
    const gameDialog = page.locator('dialog[open]');
    await gameDialog.waitFor();
    assert(await gameDialog.locator('[name="name"]').count(), 'Game editor is missing the name field.');
    await gameDialog.screenshot({ path: 'C:/Users/warga/AppData/Local/Temp/krai-admin-game-editor.png' });
    await gameDialog.locator('[name="name"]').fill('QA Game');
    await gameDialog.locator('[data-form-submit]').click();
    await waitForCall('POST', 'games');

    await page.goto('http://krai-admin.test/admin?view=servers');
    await page.getByRole('heading', { name: 'Сервери', level: 1 }).waitFor();
    await page.getByRole('button', { name: 'Техроботи' }).click();
    await page.getByRole('button', { name: 'Підтвердити' }).click();
    await waitForCall('POST', 'servers/7/maintenance-on');

    await page.goto('http://krai-admin.test/admin?view=partners');
    await page.getByRole('heading', { name: 'Партнери', level: 1 }).waitFor();
    await page.getByRole('button', { name: /Додати партнера/ }).first().click();
    const partnerDialog = page.locator('dialog[open]');
    await partnerDialog.locator('[name="name"]').fill('QA Partner');
    assert(await partnerDialog.locator('[name="tier_id"] option').count() > 1, 'Partner tier selector did not load tiers from API.');
    await partnerDialog.locator('[data-form-submit]').click();
    await waitForCall('POST', 'partners');

    await page.goto('http://krai-admin.test/admin?view=news');
    await page.getByRole('heading', { name: 'Новини', level: 1 }).waitFor();
    assert(await page.getByText('Оновлення KRAI').count(), 'News list did not render the API row.');
    assert(await page.locator('[name="category_id"] option').count() > 1, `News category filter did not load API options. Calls: ${JSON.stringify(apiCalls)}; filters: ${await page.locator('.admin-list-toolbar__filters').innerText()}`);
    await page.getByRole('button', { name: /Створити новину/ }).click();
    await page.getByRole('heading', { name: 'Нова новина', level: 1 }).waitFor();
    const blocksBefore = await page.locator('[data-block-card]').count();
    await page.locator('[data-add-block="uk"]').click();
    assert(await page.locator('[data-block-card]').count() === blocksBefore + 1, 'News block insertion did not work.');
    await page.locator('[name="title_uk"]').fill('Тестова новина');
    await page.locator('[name="slug"]').fill('qa-news');
    await page.locator('[data-block-field="text"]').first().fill('Початковий текст новини.');
    await page.locator('[data-save-news]').click();
    await waitForCall('POST', 'news');
    const preview = page.locator('[data-news-preview]');
    await page.waitForTimeout(300);
    assert(await preview.count(), `Draft preview link was not rendered. Save state: ${await page.locator('[data-save-state]').first().innerText()}; editor: ${(await page.locator('[data-admin-root]').innerText()).slice(0, 700)}; calls: ${JSON.stringify(apiCalls)}`);
    assert((await preview.getAttribute('href')).includes('/news/qa-news?preview=1'), 'Draft preview link did not use the backend preview route.');
    await page.locator('[data-block-field="text"]').first().fill('Текст після автозбереження.');
    await waitForCall('PATCH', 'news/55/autosave');
    await page.locator('[data-news-schedule]').fill('2026-10-15T12:30');
    await page.locator('[data-news-schedule-button]').click();
    await page.locator('dialog[open] [data-confirm]').click();
    await waitForCall('POST', 'news/55/publish');
    await page.locator('dialog[open]').waitFor({ state: 'detached' });
    await page.locator('[data-news-publish]').click();
    await page.locator('dialog[open] [data-confirm]').click();
    await waitForCall('POST', 'news/55/publish', 2);
    await page.locator('dialog[open]').waitFor({ state: 'detached' });
    await page.locator('[data-news-history]').click();
    await waitForCall('GET', 'news/55/revisions');
    await page.locator('[data-restore-revision="1"]').click();
    await page.getByRole('button', { name: 'Відновити', exact: true }).last().click();
    await waitForCall('POST', 'news/55/revisions/1/restore');

    await page.goto('http://krai-admin.test/admin?view=settings');
    await page.getByRole('heading', { name: 'Налаштування мережі', level: 2 }).waitFor();
    for (const tab of ['Реєстрація', 'Магазин', 'Платежі', 'Інтеграції']) assert(await page.getByRole('button', { name: tab, exact: true }).count(), `Settings tab ${tab} is missing.`);

    await page.goto('http://krai-admin.test/admin?view=logs');
    await page.getByRole('heading', { name: 'Системні логи', level: 1 }).waitFor();
    await page.locator('[data-log-severity]').selectOption('error');
    assert(await page.locator('[data-log-row]:visible').count() === 1, `System log severity filter did not filter locally. Selected: ${await page.locator('[data-log-severity]').inputValue()} rows: ${JSON.stringify(await page.locator('[data-log-row]').evaluateAll((nodes) => nodes.map((node) => ({severity:node.dataset.severity,hidden:node.hidden}))))}`);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('http://krai-admin.test/admin?view=dashboard');
    await page.getByRole('heading', { name: 'Головна', level: 1 }).waitFor();
    assert(!(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)), 'Mobile dashboard overflows horizontally.');
    await page.locator('[data-admin-menu-toggle]').click();
    assert(await page.locator('body.admin-menu-open').count(), 'Mobile navigation did not open.');
    await page.screenshot({ path: 'C:/Users/warga/AppData/Local/Temp/krai-admin-mobile.png', fullPage: true });

    assert(pageErrors.length === 0, `Browser errors: ${pageErrors.join('; ')}`);
    assert(apiCalls.some((call) => call.method === 'POST' && call.path === 'servers/7/maintenance-on'), 'Maintenance action was not routed to the server API.');
    assert(apiCalls.some((call) => call.method === 'POST' && call.path === 'news/55/revisions/1/restore'), 'Revision restore was not routed to the news API.');
    console.log(JSON.stringify({ ok: true, apiCalls: apiCalls.length, mockedMutations: apiCalls.filter((call) => call.method !== 'GET').length, pageErrors, screenshots: ['C:/Users/warga/AppData/Local/Temp/krai-admin-dashboard.png', 'C:/Users/warga/AppData/Local/Temp/krai-admin-game-editor.png', 'C:/Users/warga/AppData/Local/Temp/krai-admin-mobile.png'] }, null, 2));
} finally {
    await browser.close();
}
