import { get, post, patch, put, remove, hasPermission, getMeta, apiErrorMessage } from './admin/api.js';
import { assetIcon, escapeHtml, formatDate, formatNumber, statusBadge, showToast, pageHeader, panel, emptyState, loadingState, errorState, renderDataTable, confirmDialog, dialog, normalizeListResponse, formObject, setInlineErrors } from './admin/ui.js';
import { openEntityEditor, openApplicationReview, openTierEditor, openCategoryEditor } from './admin/editor.js';
import { mountNewsEditor } from './admin/news-editor.js';
import { renderVacancies, renderCandidates } from './admin/careers.js';

const root = document.querySelector('[data-admin-root]');
const shell = document.querySelector('[data-admin-shell]');
if (shell) { bindShell(); applySidebarPreference(); if (root) boot(); }

const pageDefinitions = {
    dashboard: { label: 'Огляд мережі', title: 'Головна', permission: 'dashboard.view' },
    games: { label: 'Ігри', title: 'Ігри', permission: 'games.view', endpoint: 'games', entity: 'games', addPermission: 'games.manage' },
    servers: { label: 'Сервери', title: 'Сервери', permission: 'servers.view', endpoint: 'servers', entity: 'servers', addPermission: 'servers.create' },
    monitoring: { label: 'Моніторинг', title: 'Моніторинг мережі', permission: 'monitoring.view' },
    partners: { label: 'Партнери', title: 'Партнери', permission: 'partners.view', endpoint: 'partners', entity: 'partners', addPermission: 'partners.create' },
    tiers: { label: 'Рівні', title: 'Рівні партнерства', permission: 'partners.manage_tier' },
    applications: { label: 'Заявки', title: 'Заявки партнерів', permission: 'partners.applications', endpoint: 'partner-applications' },
    news: { label: 'Новини', title: 'Новини', permission: 'news.view', endpoint: 'news' },
    'news-categories': { label: 'Категорії новин', title: 'Категорії новин', permission: 'news.edit', endpoint: 'news/categories' },
    pages: { label: 'Сторінки', title: 'Сторінки сайту', permission: 'pages.view', endpoint: 'pages', entity: 'pages', addPermission: 'pages.manage' },
    media: { label: 'Медіа', title: 'Медіатека', permission: 'media.manage' },
    seo: { label: 'SEO', title: 'SEO та індексація', permission: 'pages.view' },
    products: { label: 'Товари', title: 'Товари магазину', permission: 'products.view', endpoint: 'store/products', entity: 'products', addPermission: 'products.manage' },
    categories: { label: 'Категорії', title: 'Категорії товарів', permission: 'products.view', endpoint: 'store/categories' },
    orders: { label: 'Замовлення', title: 'Замовлення', permission: 'orders.view', endpoint: 'orders' },
    users: { label: 'Користувачі', title: 'Користувачі', permission: 'users.view', endpoint: 'users' },
    roles: { label: 'Ролі та дозволи', title: 'Ролі та дозволи', permission: 'roles.manage' },
    audit: { label: 'Audit Log', title: 'Журнал адміністративних дій', permission: 'audit.view', endpoint: 'audit' },
    logs: { label: 'Системні логи', title: 'Системні логи', permission: 'system.logs.view' },
    settings: { label: 'Налаштування', title: 'Налаштування мережі', permission: 'settings.manage' },
    tickets: { label: 'Тікети', title: 'Підтримка', permission: 'support.manage' },
    promos: { label: 'Промокоди', title: 'Промокоди', permission: 'promos.manage' },
    vacancies: { label: 'Вакансії', title: 'Вакансії', permission: 'careers.manage' },
    candidates: { label: 'Заявки до команди', title: 'Заявки до команди', permission: 'careers.manage' },
};

const columns = {
    games: [
        { key: 'name', label: 'Гра', sort: 'name' }, { key: 'slug', label: 'Slug', type: 'code' },
        { key: 'server_count', label: 'Сервери', type: 'number' }, { key: 'enabled', label: 'Стан', type: 'boolean' },
        { key: 'sort_order', label: 'Порядок', type: 'number', sort: 'sort_order' }, { key: 'updated_at', label: 'Оновлено', type: 'date', sort: 'updated_at' },
    ],
    servers: [
        { key: 'release_status', label: 'Статус', type: 'status', value: (r) => monitoringStatus(r), sort: 'status' },
        { key: 'game_name', label: 'Гра', sort: 'name' }, { key: 'name', label: 'Сервер', sort: 'name' },
        { key: 'players', label: 'Гравці', value: (r) => hasFreshMonitoring(r)?`${r.current_players ?? 0} / ${r.monitor_max ?? r.max_players ?? '—'}`:'—' },
        { key: 'ping', label: 'Ping', value: (r) => r.ping == null ? '—' : `${r.ping} мс` }, { key: 'game_mode', label: 'Режим' },
        { key: 'visible', label: 'Видимість', type: 'boolean' }, { key: 'featured', label: 'Рекомендований', type: 'boolean' },
        { key: 'updated_at', label: 'Оновлено', type: 'date', sort: 'updated_at' },
    ],
    partners: [
        { key: 'name', label: 'Партнер', sort: 'name' }, { key: 'category', label: 'Категорія' }, { key: 'tier_name', label: 'Рівень', value: (r) => r.tier_name || r.tier_label || r.tier || '—' },
        { key: 'verified', label: 'Перевірено', type: 'boolean' }, { key: 'featured', label: 'Рекомендований', type: 'boolean' },
        { key: 'visible', label: 'На сайті', type: 'boolean' }, { key: 'member_count', label: 'Учасники', type: 'number' }, { key: 'partnership_started_at', label: 'Початок', type: 'date' },
    ],
    applications: [
        { key: 'project_name', label: 'Проєкт' }, { key: 'name', label: 'Контакт' }, { key: 'contact', label: 'Зв’язок' },
        { key: 'status', label: 'Статус', type: 'status', sort: 'status' }, { key: 'audience_size', label: 'Аудиторія', type: 'number' },
        { key: 'assigned_admin_username', label: 'Відповідальний', value: (r) => r.assigned_admin_username || '—' }, { key: 'created_at', label: 'Надійшла', type: 'date', sort: 'created_at' },
    ],
    news: [
        { key: 'title_uk', label: 'Заголовок', sort: 'title' }, { key: 'category_name', label: 'Категорія' }, { key: 'author_name', label: 'Автор' },
        { key: 'status', label: 'Статус', type: 'status', sort: 'status' }, { key: 'has_en_translation', label: 'EN', render: (_, r) => isOn(r.has_en_translation) ? statusBadge('active') : statusBadge('unavailable') },
        { key: 'published_at', label: 'Публікація', type: 'date', sort: 'published_at' }, { key: 'updated_at', label: 'Змінено', type: 'date', sort: 'updated_at' },
        { key: 'featured', label: 'Рекомендована', type: 'boolean' },
    ],
    pages: [
        { key: 'title_uk', label: 'Сторінка' }, { key: 'slug', label: 'Slug', type: 'code', sort: 'slug' }, { key: 'status', label: 'Статус', type: 'status' },
        { key: 'is_system', label: 'Системна', type: 'boolean' }, { key: 'has_content', label: 'Контент', type: 'boolean' }, { key: 'updated_at', label: 'Оновлено', type: 'date', sort: 'updated_at' },
    ],
    products: [
        { key: 'name', label: 'Товар', sort: 'name' }, { key: 'product_key', label: 'Ключ', type: 'code' }, { key: 'game', label: 'Гра' },
        { key: 'category_name', label: 'Категорія' }, { key: 'price', label: 'Ціна', value: (r) => `${r.price ?? '—'} ${r.currency || ''}` },
        { key: 'availability', label: 'Доступність', type: 'status' }, { key: 'is_active', label: 'Активний', type: 'boolean' }, { key: 'featured', label: 'Рекомендований', type: 'boolean' },
    ],
    orders: [
        { key: 'public_code', label: 'Замовлення', type: 'code', sort: 'created_at' }, { key: 'username', label: 'Користувач', type: 'user' }, { key: 'product_name', label: 'Товар' },
        { key: 'total', label: 'Сума', value: (r) => `${r.total ?? r.amount ?? '—'} ${r.currency || ''}` }, { key: 'payment_status', label: 'Оплата', type: 'status' },
        { key: 'fulfillment_status', label: 'Видача', type: 'status' }, { key: 'created_at', label: 'Дата', type: 'date', sort: 'created_at' },
    ],
    users: [
        { key: 'username', label: 'Користувач', type: 'user', sort: 'username' }, { key: 'email', label: 'Email' }, { key: 'role', label: 'Роль', type: 'status' },
        { key: 'status', label: 'Стан', type: 'status' }, { key: 'created_at', label: 'Створено', type: 'date', sort: 'created_at' }, { key: 'last_login_at', label: 'Остання активність', type: 'date', sort: 'last_login_at' },
    ],
    audit: [
        { key: 'created_at', label: 'Час', type: 'date', sort: 'created_at' }, { key: 'username', label: 'Адміністратор', type: 'user' }, { key: 'event', label: 'Дія' },
        { key: 'entity_type', label: 'Сутність' }, { key: 'entity_id', label: 'ID', type: 'code' }, { key: 'ip_address', label: 'IP', type: 'code' },
    ],
};

function currentView() { return new URLSearchParams(location.search).get('view') || 'dashboard'; }
function currentQuery() { return Object.fromEntries(new URLSearchParams(location.search).entries()); }
function queryForApi(config, state) {
    const params = { page: Math.max(1, Number(state.page || 1)), limit: 20, q: state.q || '', sort: state.sort || undefined, direction: state.direction || undefined };
    (config.filters || []).forEach((f) => { if (state[f.key]) params[f.key] = state[f.key]; });
    return params;
}
function setUrl(values, { replace = false } = {}) {
    const params = new URLSearchParams(location.search);
    Object.entries(values).forEach(([key, value]) => {
        if (value === '' || value === null || value === undefined || value === false) params.delete(key);
        else params.set(key, String(value));
    });
    const query = params.toString();
    const url = `${location.pathname}${query ? `?${query}` : ''}`;
    history[replace ? 'replaceState' : 'pushState']({}, '', url);
    renderRoute();
}
function titleCase(text) { return String(text || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function safeImage(value) { const path = String(value || '').replace(/^\/+/, ''); return path ? `/${path}` : ''; }
function hasFreshMonitoring(row) { if(!row.queried_at)return false;const raw=String(row.queried_at).replace(' ','T');const at=Date.parse(/[Zz]|[+-]\d\d:\d\d$/.test(raw)?raw:raw+'Z');return Number.isFinite(at)&&Date.now()-at<=120000&&at<=Date.now()+30000; }
function monitoringStatus(row) { return isOn(row.maintenance_mode)?'maintenance':hasFreshMonitoring(row)?(isOn(row.online)?'online':'offline'):['development','testing','coming_soon'].includes(row.release_status)?row.release_status:'unknown'; }
function isOn(value) { return value === true || value === 1 || value === '1'; }
function valueArray(response) { return Array.isArray(response?.data) ? response.data : Array.isArray(response?.data?.rows) ? response.data.rows : []; }
function valueOf(object, ...keys) { for (const key of keys) if (object?.[key] !== undefined && object?.[key] !== null) return object[key]; return null; }

async function boot() {
    try {
        const meta = await (await import('./admin/api.js')).refreshMeta();
        shell.dataset.role = meta.role || '';
        document.querySelector('[data-admin-role]')?.replaceChildren(document.createTextNode(meta.role_label || titleCase(meta.role)));
        document.querySelectorAll('[data-admin-link][data-permission]').forEach((link) => {
            const permission = link.dataset.permission;
            const allowed = permission === 'either' ? ['pages.view','news.view'].some((item) => meta.permissions?.includes(item)) : meta.permissions?.includes(permission);
            if (!allowed) link.remove();
        });
        document.querySelectorAll('[data-api-gap]').forEach((button) => { const permission = button.dataset.permission; if (permission && !meta.permissions?.includes(permission)) button.remove(); });
        document.querySelectorAll('[data-nav-group]').forEach((group) => { if (!group.querySelector('.admin-nav__link')) group.hidden = true; });
        applySidebarPreference();
        await renderRoute();
    } catch (error) {
        root.innerHTML = `${pageHeader({ title: 'Адмін-панель недоступна', description: 'Не вдалося перевірити сесію та завантажити права доступу.' })}${errorState(apiErrorMessage(error))}`;
    }
}

function bindShell() {
    document.querySelector('[data-admin-collapse]')?.addEventListener('click', () => {
        const collapsed = document.body.dataset.adminCollapsed !== 'true';
        document.body.dataset.adminCollapsed = String(collapsed);
        localStorage.setItem('krai-atlas-admin-sidebar-collapsed', String(collapsed));
    });
    document.querySelector('[data-admin-menu-toggle]')?.addEventListener('click', () => {
        const open = !document.body.classList.contains('admin-menu-open');
        document.body.classList.toggle('admin-menu-open', open);
        document.querySelector('[data-admin-menu-toggle]')?.setAttribute('aria-expanded', String(open));
        document.querySelector('[data-admin-scrim]')?.toggleAttribute('hidden', !open);
    });
    document.querySelector('[data-admin-scrim]')?.addEventListener('click', closeMobileNav);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeMobileNav(); });
    document.querySelectorAll('[data-nav-group-toggle]').forEach((button) => {
        const group = button.closest('[data-nav-group]');
        const key = `krai-admin-nav-${button.textContent.trim()}`;
        const collapsed = localStorage.getItem(key) === 'true';
        button.setAttribute('aria-expanded', String(!collapsed));
        group?.classList.toggle('is-collapsed', collapsed);
        button.addEventListener('click', () => {
            const next = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(next));
            group?.classList.toggle('is-collapsed', !next);
            localStorage.setItem(key, String(!next));
        });
    });
    document.querySelector('[data-admin-navigation]')?.addEventListener('click', (event) => {
        const gap = event.target.closest('[data-api-gap]');
        if (gap) { showToast(gap.dataset.apiGap, 'warning'); return; }
        if (event.target.closest('a[data-admin-link]')) closeMobileNav();
    });
    if (!root) { document.querySelector('[data-admin-search-form]')?.setAttribute('hidden', ''); return; }
    document.querySelector('[data-admin-search-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        setUrl({ q: new FormData(event.currentTarget).get('q')?.toString().trim() || '', page: 1 });
        closeMobileNav();
    });
    let searchTimer;
    document.querySelector('[data-admin-search]')?.addEventListener('input', (event) => {
        clearTimeout(searchTimer);
        const value = event.currentTarget.value.trim();
        searchTimer = setTimeout(() => setUrl({ q: value, page: 1 }, { replace: true }), 380);
    });
    window.addEventListener('popstate', renderRoute);
}
function closeMobileNav() {
    document.body.classList.remove('admin-menu-open');
    document.querySelector('[data-admin-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    document.querySelector('[data-admin-scrim]')?.setAttribute('hidden', '');
}
function applySidebarPreference() {
    if (localStorage.getItem('krai-atlas-admin-sidebar-collapsed') === 'true') document.body.dataset.adminCollapsed = 'true';
}

async function renderRoute() {
    const view = currentView();
    const state = currentQuery();
    const definition = pageDefinitions[view] || pageDefinitions.dashboard;
    if (!pageDefinitions[view]) { const params = new URLSearchParams(location.search); params.set('view','dashboard'); history.replaceState({},'',`${location.pathname}?${params}`); }
    document.querySelector('[data-admin-breadcrumb]')?.replaceChildren(document.createTextNode(definition.label));
    const searchInput = document.querySelector('[data-admin-search]'); if (searchInput) searchInput.value = state.q || '';
    document.querySelectorAll('[data-admin-link]').forEach((link) => link.classList.toggle('is-active', link.dataset.view === view));
    const activeGroup = root.ownerDocument.querySelector(`[data-admin-link][data-view="${CSS.escape(view)}"]`)?.closest('[data-nav-group]');
    if (activeGroup?.classList.contains('is-collapsed')) { activeGroup.classList.remove('is-collapsed'); activeGroup.querySelector('[data-nav-group-toggle]')?.setAttribute('aria-expanded','true'); }
    document.title = `${definition.title} — KRAI NETWORK CONTROL`;
    const allowed = view === 'seo' ? hasPermission('pages.view') || hasPermission('news.view') : hasPermission(definition.permission);
    if (!allowed) {
        root.innerHTML = `${pageHeader({ title: 'Немає доступу', description: 'Поточна роль не має дозволу на цей розділ.' })}${emptyState('Доступ обмежено', 'Попроси власника мережі перевірити твою роль і права.', 'shield-check')}`;
        return;
    }
    root.innerHTML = loadingState('Завантажуємо актуальні дані…');
    try {
        if (view === 'dashboard') return await renderDashboard();
        if (view === 'news') return await renderNewsList(state);
        if (view === 'monitoring') return await renderMonitoring();
        if (view === 'media') return await renderMedia(state);
        if (view === 'roles') return await renderRoles();
        if (view === 'settings') return await renderSettings();
        if (view === 'logs') return await renderLogs();
        if (view === 'tickets' || view === 'promos' || view === 'seo') return location.assign(({tickets:'/admin/tickets',promos:'/admin/store/promos',seo:'/admin/seo'})[view]);
        if (view === 'vacancies') return await renderVacancies(root, state, renderRoute);
        if (view === 'candidates') return await renderCandidates(root, state, renderRoute);
        if (view === 'tiers') return await renderTiers(state);
        if (view === 'applications') return await renderApplications(state);
        if (view === 'categories' || view === 'news-categories') return await renderCategories(view, state);
        return await renderEntityList(view, state);
    } catch (error) {
        root.innerHTML = `${pageHeader({ title: definition.title, description: 'Не вдалося отримати дані через наявний API.' })}${errorState(apiErrorMessage(error))}`;
        root.querySelector('[data-retry-view]')?.addEventListener('click', renderRoute);
    }
}

function addPermissionButton(permission, label, entity, icon = 'plus') {
    return hasPermission(permission) ? `<button type="button" class="admin-button admin-button--primary" data-open-editor="${escapeHtml(entity)}">${assetIcon(icon)}${escapeHtml(label)}</button>` : '';
}
function headerFor(view, { actions = '', description = '' } = {}) {
    const definition = pageDefinitions[view];
    return pageHeader({ eyebrow: 'KRAI NETWORK / CONTROL', title: definition.title, description, actions });
}
function metric(label, value, icon, tone = '', hint = '') {
    const formatted = typeof value === 'number' ? formatNumber(value) : value;
    return `<article class="admin-metric ${tone ? `admin-metric--${tone}` : ''}"><div class="admin-metric__top"><span>${escapeHtml(label)}</span><span class="admin-metric__icon">${assetIcon(icon)}</span></div><div class="admin-metric__value">${escapeHtml(formatted)}</div>${hint ? `<div class="admin-metric__hint">${escapeHtml(hint)}</div>` : ''}</article>`;
}

async function renderDashboard() {
    const response = await get('dashboard');
    const data = response.data || {};
    const stats = data.stats || {};
    const actions = `<button class="admin-button admin-button--ghost" type="button" data-refresh-view>${assetIcon('arrows-clockwise')}Оновити дані</button>`;
    const metrics = [
        metric('Гравці онлайн', stats.monitored_servers ? stats.current_players ?? 0 : '—', 'users-three', 'cyan', stats.monitored_servers ? `${stats.online_servers ?? 0} із ${stats.monitored_servers} виміряних серверів онлайн` : 'Моніторинг ще не передає вимірювання'),
        metric('Нові користувачі', stats.new_users ?? 0, 'user-circle', 'green', `Усього: ${formatNumber(stats.total_users ?? 0)}`),
        metric('Відкриті тікети', stats.open_tickets ?? 0, 'ticket', 'amber', 'Перегляд і відповіді в розділі «Тікети»'),
        metric('Заявки партнерів', stats.pending_partner_applications ?? 0, 'users-three', 'cyan', 'Очікують розгляду'),
        metric('Чернетки новин', stats.draft_news ?? 0, 'newspaper', '', `${formatNumber(stats.scheduled_news ?? 0)} заплановано`),
        metric('Сервери', `${formatNumber(stats.monitored_servers ?? 0)} / ${formatNumber(stats.total_servers ?? 0)}`, 'cube', '', 'З актуальними вимірюваннями / налаштовано'),
        metric('Оплачена сума*', stats.orders_paid_total ?? 0, 'coins', 'amber', `${formatNumber(stats.orders_pending ?? 0)} замовлень очікують оплати`),
        metric('Заблоковані акаунти', stats.banned_users ?? 0, 'shield-check', 'red', `${formatNumber(stats.visible_partners ?? 0)} партнерів на сайті`),
    ].join('');
    const serverRows = (data.server_states || []).slice(0, 8).map((item) => `<div class="admin-inline-row"><strong>${escapeHtml(item.name || item.server_name || 'Сервер')}</strong><span>${statusBadge(monitoringStatus(item))}</span><small>${escapeHtml(hasFreshMonitoring(item)?item.current_players ?? 0:'—')} / ${escapeHtml(item.max_players ?? '—')} гравців</small><small>${item.ping == null ? '—' : `${escapeHtml(item.ping)} мс`}</small></div>`).join('');
    const orderRows = (data.latest_orders || []).slice(0, 6).map((order) => `<div class="admin-inline-row"><strong>${escapeHtml(order.public_code || order.code || '—')}</strong><span>${escapeHtml(order.username || '—')}</span><small>${escapeHtml(order.product_name || 'Замовлення')}</small><span>${statusBadge(order.status || order.payment_status || 'pending')}</span></div>`).join('');
    const ticketRows = (data.open_ticket_list || []).slice(0, 6).map((ticket) => `<div class="admin-inline-row"><strong>${escapeHtml(ticket.public_code || 'Звернення')}</strong><span>${escapeHtml(ticket.subject || 'Без теми')}</span><small>${escapeHtml(ticket.username || 'Користувач')}</small><span>${statusBadge(ticket.status || 'pending')}</span></div>`).join('');
    const auditRows = (data.recent_admin_actions || []).slice(0, 6).map((action) => `<div class="admin-inline-row"><strong>${escapeHtml(action.username || 'Адміністратор')}</strong><span>${escapeHtml(action.event || 'Зміна')}</span><small>${escapeHtml(action.entity_type || '—')} #${escapeHtml(action.entity_id || '—')}</small><small>${escapeHtml(formatDate(action.created_at))}</small></div>`).join('');
    const warnings = (data.system_warnings || []).map((warning) => `<div class="admin-warning">${assetIcon('warning-circle')}<span>${escapeHtml(warning.message || warning.code || 'Системне попередження')}</span></div>`).join('');
    root.innerHTML = `${headerFor('dashboard', { actions, description: `Стан мережі на ${formatDate(data.generated_at)}. Актуальні показники зведено в одному огляді.` })}<div class="admin-metrics">${metrics}</div><div class="admin-dashboard-grid">${panel('Стан серверів', serverRows || emptyState('Немає станів серверів', 'Моніторинг поки не повернув активних записів.', 'pulse'), { subtitle: 'Статус тільки зі свіжих вимірювань' })}${panel('Останні замовлення', orderRows || emptyState('Замовлень поки немає', 'Нові замовлення з’являться тут.', 'shopping-cart-simple'), { subtitle: 'Останні записи' })}</div><div class="admin-dashboard-bottom admin-dashboard-bottom--3">${panel('Останні тікети', ticketRows || emptyState('Відкритих тікетів немає', 'Немає активних звернень.', 'ticket'), { subtitle: 'Перегляд і відповіді в розділі «Тікети»' })}${panel('Дії адміністрації', auditRows || emptyState('Дій ще немає', 'Останні зміни адміністрації відобразяться тут.', 'list'))}${panel('Системні попередження', warnings || emptyState('Все спокійно', 'Система не повідомляє про попередження.', 'check-circle'))}</div><div class="admin-help-note">${assetIcon('info')}<span>Суму оплат зведено зі збережених замовлень. Валюту перевіряй у картці кожного замовлення.</span></div>`;
    root.querySelector('[data-refresh-view]')?.addEventListener('click', renderRoute);
}

const listConfigurations = {
    games: { filters: [{ key: 'enabled', label: 'Стан', options: [{ value: '1', label: 'Увімкнено' }, { value: '0', label: 'Вимкнено' }] }], description: 'Каталог ігор, на платформах яких працюють або плануються сервери мережі.' },
    servers: { filters: [{ key: 'game_id', label: 'Гра', options: [] }, { key: 'release_status', label: 'Статус', options: ['development','testing','coming_soon','online','maintenance','offline','archived'].map((v) => ({ value: v, label: ({development:'Розробка',testing:'Тестування',coming_soon:'Незабаром',online:'Онлайн',maintenance:'Техроботи',offline:'Офлайн',archived:'Архів'})[v] })) }, { key: 'visible', label: 'Видимість', options: [{ value: '1', label: 'На сайті' }, { value: '0', label: 'Приховано' }] }, { key: 'featured', label: 'Рекомендація', options: [{ value: '1', label: 'Рекомендовані' }, { value: '0', label: 'Звичайні' }] }], description: 'Керування серверами й публічним станом. Live-дані надходять окремо з моніторингу.' },
    partners: { filters: [{ key: 'tier', label: 'Рівень', options: [] }, { key: 'category', label: 'Категорія', options: ['community','server','creator','media','organization','other'].map((v) => ({ value: v, label: ({community:'Спільнота',server:'Сервер',creator:'Автор контенту',media:'Медіа',organization:'Організація',other:'Інше'})[v] })) }, { key: 'visible', label: 'Видимість', options: [{ value: '1', label: 'На сайті' }, { value: '0', label: 'Приховано' }] }, { key: 'verified', label: 'Перевірка', options: [{ value: '1', label: 'Перевірено' }, { value: '0', label: 'Не перевірено' }] }, { key: 'featured', label: 'Рекомендація', options: [{ value: '1', label: 'Рекомендовані' }, { value: '0', label: 'Звичайні' }] }, { key: 'date_from', label: 'Створено від', type: 'date' }, { key: 'date_to', label: 'Створено до', type: 'date' }], description: 'Картки партнерів, статуси та присутність на публічному сайті.' },
    applications: { filters: [{ key: 'status', label: 'Статус', options: ['pending','reviewing','approved','rejected','archived'].map((v) => ({ value: v, label: ({pending:'Очікує',reviewing:'На розгляді',approved:'Схвалено',rejected:'Відхилено',archived:'Архів'})[v] })) }, { key: 'date_from', label: 'Надійшла від', type: 'date' }, { key: 'date_to', label: 'Надійшла до', type: 'date' }], description: 'Inbox заявок із коментарями й призначенням відповідального адміністратора.' },
    news: { filters: [{ key: 'status', label: 'Статус', options: ['draft','review','scheduled','published','archived'].map((v) => ({ value: v, label: ({draft:'Чернетки',review:'На перевірці',scheduled:'Заплановані',published:'Опубліковані',archived:'Архів'})[v] })) }, { key: 'category_id', label: 'Категорія', options: [] }, { key: 'featured', label: 'Рекомендовані', options: [{ value: '1', label: 'Так' }, { value: '0', label: 'Ні' }] }], description: 'Редакційний список і повноцінне редагування матеріалів у форматі блоків.' },
    pages: { filters: [{ key: 'status', label: 'Статус', options: ['draft','published','archived'].map((v) => ({ value: v, label: ({draft:'Чернетка',published:'Опубліковано',archived:'Архів'})[v] })) }, { key: 'system', label: 'Тип', options: [{ value: '1', label: 'Системні' }, { value: '0', label: 'Власні' }] }], description: 'Системні сторінки редагуються лише в межах доступних метаданих.' },
    products: { filters: [{ key: 'game_id', label: 'Гра', options: [] }, { key: 'server_id', label: 'ID сервера', type: 'text', placeholder: 'ID сервера' }, { key: 'category_id', label: 'Категорія', options: [] }, { key: 'availability', label: 'Доступність', options: ['available','preorder','unavailable'].map((v) => ({ value: v, label: ({available:'Доступний',preorder:'Передзамовлення',unavailable:'Недоступний'})[v] })) }, { key: 'active', label: 'Стан', options: [{ value: '1', label: 'Активні' }, { value: '0', label: 'Вимкнені' }] }, { key: 'featured', label: 'Рекомендовані', options: [{ value: '1', label: 'Так' }, { value: '0', label: 'Ні' }] }], description: 'Каталог товарів і налаштування доступності та видачі.' },
    orders: { filters: [{ key: 'status', label: 'Замовлення', options: ['pending','pending_ticket','paid','fulfilled','cancelled','refunded'].map((v) => ({ value: v, label: ({pending:'Очікує',pending_ticket:'Очікує обробки',paid:'Оплачено',fulfilled:'Виконано',cancelled:'Скасовано',refunded:'Повернено'})[v] })) }, { key: 'payment_status', label: 'Оплата', options: ['unpaid','paid','refunded'].map((v) => ({ value: v, label: ({unpaid:'Не оплачено',paid:'Оплачено',refunded:'Повернено'})[v] })) }, { key: 'fulfillment_status', label: 'Видача', options: ['none','pending','partial','fulfilled','failed'].map((v) => ({ value: v, label: ({none:'Не розпочато',pending:'Очікує',partial:'Частково',fulfilled:'Виконано',failed:'Помилка'})[v] })) }], description: 'Пошук за кодом замовлення, товаром або користувачем.' },
    users: { filters: [{ key: 'role', label: 'Роль', type: 'text', placeholder: 'Slug ролі' }, { key: 'status', label: 'Стан', options: [{ value: 'active', label: 'Активні' }, { value: 'banned', label: 'Заблоковані' }] }, { key: 'date_from', label: 'Створено від', type: 'date' }, { key: 'date_to', label: 'Створено до', type: 'date' }], description: 'Профілі, замовлення, пов’язані акаунти, нотатки та історія.' },
    audit: { filters: [{ key: 'user_id', label: 'ID адміністратора', type: 'text', placeholder: 'ID адміністратора' }, { key: 'entity_type', label: 'Модуль', type: 'text' }, { key: 'event', label: 'Дія', type: 'text' }, { key: 'date_from', label: 'Від дати', type: 'date' }, { key: 'date_to', label: 'До дати', type: 'date' }], description: 'Журнал змін адміністрації та доступний контекст до/після.' },
};

async function loadFilterOptions(view, config) {
    const options = async (endpoint, valueKey = 'id', labelKey = 'name') => {
        try { const response = await get(endpoint); return valueArray(response).map((row) => ({ value: row[valueKey], label: row[labelKey] || row.name || row.slug || String(row[valueKey]) })); }
        catch { return []; }
    };
    if (view === 'partners') {
        const result = await get('partners/tiers');
        const tiers = valueArray(result);
        const filter = config.filters.find((item) => item.key === 'tier');
        filter.options = tiers.map((tier) => ({ value: tier.slug, label: tier.name }));
    }
    if (view === 'servers') config.filters.find((item) => item.key === 'game_id').options = await options('games/options');
    if (view === 'products') {
        config.filters.find((item) => item.key === 'game_id').options = await options('games/options');
        config.filters.find((item) => item.key === 'category_id').options = await options('store/categories');
    }
    if (view === 'news') config.filters.find((item) => item.key === 'category_id').options = await options('news/categories');
}
function actionButton(label, action, { danger = false, icon = null, disabled = false } = {}) {
    return `<button type="button" class="admin-button admin-button--small ${danger ? 'admin-button--danger' : 'admin-button--ghost'}" data-row-action="${escapeHtml(action)}"${disabled ? ' disabled' : ''} aria-label="${escapeHtml(label)}" title="${escapeHtml(label)}">${icon ? assetIcon(icon) : ''}<span>${escapeHtml(label)}</span></button>`;
}
function actionsFor(view, row) {
    const id = encodeURIComponent(row.id ?? row.public_code ?? row.code ?? '');
    if (view === 'games') return `<div class="admin-row-actions">${hasPermission('games.manage') ? actionButton('Редагувати', `edit:${id}`, { icon: 'gear' }) : ''}${hasPermission('games.manage') ? actionButton(isOn(row.enabled) ? 'Вимкнути' : 'Увімкнути', `game-toggle:${id}`) : ''}${hasPermission('games.manage') ? actionButton(row.archived_at ? 'Відновити' : 'Архівувати', `game-archive:${id}`, { danger: !row.archived_at }) : ''}</div>`;
    if (view === 'servers') return `<div class="admin-row-actions">${hasPermission('servers.edit') ? actionButton('Редагувати', `edit:${id}`, { icon: 'gear' }) : ''}${hasPermission('servers.maintenance') ? actionButton(isOn(row.maintenance_mode) ? 'Зняти техроботи' : 'Техроботи', `server-maintenance:${id}`, { danger: !isOn(row.maintenance_mode), icon: 'wrench' }) : ''}${hasPermission('servers.edit') ? actionButton(isOn(row.visible) ? 'Приховати' : 'Показати', `server-visible:${id}`, { icon: 'eye' }) : ''}${hasPermission('servers.edit') ? actionButton(isOn(row.featured) ? 'Зняти рекомендацію' : 'Рекомендувати', `server-feature:${id}`) : ''}${hasPermission('servers.archive') ? actionButton(row.archived_at ? 'Відновити' : 'Архівувати', `server-archive:${id}`, { danger: !row.archived_at }) : ''}</div>`;
    if (view === 'partners') return `<div class="admin-row-actions">${hasPermission('partners.edit') ? actionButton('Редагувати', `edit:${id}`, { icon: 'gear' }) : ''}${hasPermission('partners.edit') ? actionButton(isOn(row.visible) ? 'Приховати' : 'На сайт', `partner-visible:${id}`, { icon: 'eye' }) : ''}${hasPermission('partners.edit') ? actionButton(isOn(row.featured) ? 'Зняти рекомендацію' : 'Рекомендувати', `partner-feature:${id}`) : ''}${hasPermission('partners.edit') ? actionButton(isOn(row.verified) ? 'Зняти перевірку' : 'Перевірити', `partner-verify:${id}`, { icon: 'shield-check' }) : ''}${hasPermission('partners.archive') ? actionButton(row.archived_at ? 'Відновити' : 'Архівувати', `partner-archive:${id}`, { danger: !row.archived_at }) : ''}</div>`;
    if (view === 'applications') return `<div class="admin-row-actions">${hasPermission('partners.applications') ? actionButton('Розглянути', `application:${id}`, { icon: 'eye' }) : ''}</div>`;
    if (view === 'news') return `<div class="admin-row-actions">${hasPermission('news.edit') ? actionButton('Редагувати', `news-edit:${id}`, { icon: 'gear' }) : ''}${row.status !== 'published' && row.status !== 'archived' && hasPermission('news.publish') ? actionButton('Опублікувати', `news-publish:${id}`, { icon: 'paper-plane-tilt' }) : ''}${hasPermission('news.edit') ? actionButton(isOn(row.featured) ? 'Зняти рекомендацію' : 'Рекомендувати', `news-feature:${id}`) : ''}${hasPermission('news.edit') ? actionButton(isOn(row.pinned) ? 'Відкріпити' : 'Закріпити', `news-pin:${id}`) : ''}${hasPermission('news.archive') ? actionButton(row.status === 'archived' ? 'Відновити' : 'Архівувати', `news-archive:${id}`, { danger: row.status !== 'archived' }) : ''}</div>`;
    if (view === 'pages') return `<div class="admin-row-actions">${hasPermission('pages.manage') ? actionButton('Редагувати', `edit:${id}`, { icon: 'gear' }) : ''}</div>`;
    if (view === 'products') return `<div class="admin-row-actions">${hasPermission('products.manage') ? actionButton('Редагувати', `edit:${id}`, { icon: 'gear' }) : ''}${hasPermission('products.manage') ? actionButton(isOn(row.is_active) ? 'Вимкнути' : 'Увімкнути', `product-toggle:${id}`) : ''}</div>`;
    if (view === 'orders') return `<div class="admin-row-actions">${actionButton('Деталі', `order:${id}`, { icon: 'eye' })}${row.payment_status !== 'paid' && hasPermission('orders.manage') ? actionButton('Позначити сплату', `order-paid:${id}`) : ''}${['paid','partial','pending'].includes(row.fulfillment_status) && hasPermission('orders.manage') ? actionButton('Видати', `order-fulfill:${id}`) : ''}${hasPermission('orders.refund') && !['refunded','cancelled'].includes(row.status) ? actionButton('Повернення', `order-refund:${id}`, { danger: true }) : ''}</div>`;
    if (view === 'users') return `<div class="admin-row-actions">${actionButton('Профіль', `user:${id}`, { icon: 'eye' })}${hasPermission('users.manage') ? actionButton(row.status === 'banned' ? 'Розблокувати' : 'Заблокувати', `user-ban:${id}`, { danger: row.status !== 'banned' }) : ''}</div>`;
    if (view === 'audit') return `<div class="admin-row-actions">${actionButton('Зміни', `audit:${id}`, { icon: 'eye' })}</div>`;
    return '';
}
function reorderButton(view) {
    const permission = ({ games:'games.manage', servers:'servers.edit', partners:'partners.edit', products:'products.manage' })[view];
    return permission && hasPermission(permission) ? `<button type="button" class="admin-button admin-button--ghost" data-reorder-list>${assetIcon('list')}Змінити порядок</button>` : '';
}
async function openReorder(view) {
    const config = ({ games:{ endpoint:'games', path:'games/reorder' }, servers:{ endpoint:'servers', path:'servers/reorder' }, partners:{ endpoint:'partners', path:'partners/reorder' }, products:{ endpoint:'store/products', path:'store/products/reorder' } })[view];
    if (!config) return;
    try {
        const first=await get(config.endpoint,{page:1,limit:100,sort:'sort_order',direction:'asc'});const rows=valueArray(first);const pages=Math.max(1,Number(first.meta?.pages||1));
        for(let page=2;page<=pages;page++){const next=await get(config.endpoint,{page,limit:100,sort:'sort_order',direction:'asc'});rows.push(...valueArray(next));}
        const modal=dialog({title:'Порядок відображення',description:`Перетягни елементи або переміщуй стрілками. Завантажено ${rows.length} записів з API.`,wide:true,body:`${rows.length?`<ol class="admin-reorder-list" data-reorder-items>${rows.map((row,index)=>`<li draggable="true" data-reorder-id="${escapeHtml(row.id)}"><span class="admin-reorder-list__number">${String(index+1).padStart(2,'0')}</span><strong>${escapeHtml(row.name||row.title_uk||row.slug||`#${row.id}`)}</strong><button type="button" class="admin-icon-button" data-move-up aria-label="Вище">↑</button><button type="button" class="admin-icon-button" data-move-down aria-label="Нижче">↓</button></li>`).join('')}</ol>`:emptyState('Немає записів','Немає чого перевпорядковувати.','list')}`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Скасувати</button>${rows.length?'<button type="button" class="admin-button admin-button--primary" data-save-order>Зберегти порядок</button>':''}`});
        const list=modal.querySelector('[data-reorder-items]');let dragged=null;
        list?.addEventListener('click',(event)=>{const item=event.target.closest('li');if(!item)return;if(event.target.closest('[data-move-up]')&&item.previousElementSibling)list.insertBefore(item,item.previousElementSibling);if(event.target.closest('[data-move-down]')&&item.nextElementSibling)list.insertBefore(item.nextElementSibling,item);});
        list?.addEventListener('dragstart',(event)=>{dragged=event.target.closest('li');if(dragged)event.dataTransfer.effectAllowed='move';});
        list?.addEventListener('dragover',(event)=>{event.preventDefault();const target=event.target.closest('li');if(dragged&&target&&target!==dragged){const rect=target.getBoundingClientRect();list.insertBefore(dragged,event.clientY<rect.top+rect.height/2?target:target.nextSibling);}});
        modal.querySelector('[data-save-order]')?.addEventListener('click',async(event)=>{const button=event.currentTarget;button.disabled=true;try{const ids=[...list.querySelectorAll('[data-reorder-id]')].map((item)=>Number(item.dataset.reorderId));await post(config.path,{ids});showToast('Порядок збережено.','success');modal.close();renderRoute();}catch(error){button.disabled=false;showToast(apiErrorMessage(error),'error');}});
    }catch(error){showToast(apiErrorMessage(error),'error');}
}

async function renderEntityList(view, state) {
    const definition = pageDefinitions[view];
    const config = listConfigurations[view] || { filters: [], description: '' };
    await loadFilterOptions(view, config);
    const result = await get(definition.endpoint, queryForApi(config, state));
    const normalized = normalizeListResponse(result);
    const rows = normalized.rows;
    const actions = `${definition.addPermission && hasPermission(definition.addPermission) ? addPermissionButton(definition.addPermission, view === 'games' ? 'Додати гру' : view === 'servers' ? 'Додати сервер' : view === 'partners' ? 'Додати партнера' : view === 'products' ? 'Додати товар' : view === 'pages' ? 'Створити сторінку' : 'Створити', definition.entity) : ''}${reorderButton(view)}`;
    const selectedView = view;
    root.innerHTML = `${headerFor(view, { actions, description: config.description })}${panel(definition.title, renderDataTable({ key: view, rows, columns: columns[view] || [], meta: normalized.meta, query: state, filters: config.filters, selectable: view === 'news' && hasPermission('news.edit'), bulkActions: view === 'news' ? newsBulkActions() : false, actionCell: (row) => actionsFor(selectedView, row), emptyTitle: emptyTitle(view), emptyMessage: emptyMessage(view), emptyAction: actions }), { subtitle: `${formatNumber(normalized.meta.total ?? rows.length)} записів · API-пагінація`, actions: view === 'servers' && hasPermission('monitoring.view') ? `<a class="admin-button admin-button--ghost admin-button--small" href="?view=monitoring">Відкрити моніторинг ${assetIcon('arrow-up-right')}</a>` : '' })}`;
    wireTable(view, config, normalized);
}
function emptyTitle(view) { return ({ games:'Ігор поки немає', servers:'Серверів поки немає', partners:'Партнерів поки немає', applications:'Заявок немає', news:'Матеріалів поки немає', pages:'Сторінок немає', products:'Товарів поки немає', orders:'Замовлень немає', users:'Користувачів не знайдено', audit:'Записів у журналі немає' })[view] || 'Записів поки немає'; }
function emptyMessage(view) { return ({ games:'Додай гру, щоб прив’язати до неї сервери.', servers:'Створи сервер або зміни фільтри.', partners:'Нові партнерства можна додати через цю панель.', applications:'Нові заявки з’являться в цьому inbox.', news:'Створи першу новину в редакторі.', pages:'Немає результатів за обраними фільтрами.', products:'Додай товар або зміни фільтри.', orders:'Замовлення з’являться після оформлення.', users:'Спробуй змінити пошук або фільтри.', audit:'Журнал не містить записів за цим запитом.' })[view] || 'Зміни пошук або фільтри.'; }
function newsBulkActions() { return [
    ...(hasPermission('news.publish') ? [{ value: 'publish', label: 'Опублікувати' }] : []),
    ...(hasPermission('news.archive') ? [{ value: 'archive', label: 'Архівувати' }] : []),
    ...(hasPermission('news.edit') ? [{ value: 'draft', label: 'У чернетки' }, { value: 'feature', label: 'Рекомендувати' }, { value: 'unfeature', label: 'Зняти рекомендацію' }, { value: 'pin', label: 'Закріпити' }, { value: 'unpin', label: 'Відкріпити' }] : []),
]; }
function wireTable(view, config, normalized) {
    root.querySelector('[data-clear-filters]')?.addEventListener('click', () => {
        const values = { page: 1, q: '' }; (config.filters || []).forEach((filter) => { values[filter.key] = ''; }); setUrl(values);
    });
    root.querySelectorAll('[data-page]').forEach((button) => button.addEventListener('click', () => setUrl({ page: button.dataset.page })));
    root.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => {
        const params = currentQuery(); const nextDirection = params.sort === button.dataset.sort && params.direction !== 'desc' ? 'desc' : 'asc';
        setUrl({ sort: button.dataset.sort, direction: nextDirection, page: 1 });
    }));
    let filterTimer;
    root.querySelectorAll('.admin-list-toolbar__filters [name]').forEach((field) => field.addEventListener('change', () => {
        clearTimeout(filterTimer); filterTimer = setTimeout(() => setUrl({ [field.name]: field.value, page: 1 }), 230);
    }));
    root.querySelectorAll('[data-column-toggle]').forEach((toggle) => toggle.addEventListener('change', () => {
        const table = root.querySelector(`[data-table="${CSS.escape(view)}"]`);
        table?.querySelectorAll(`[data-column="${CSS.escape(toggle.dataset.columnToggle)}"]`).forEach((cell) => { cell.hidden = !toggle.checked; });
    }));
    root.querySelectorAll('[data-row-select]').forEach((input) => input.addEventListener('change', updateBulkSelection));
    root.querySelector('[data-select-all]')?.addEventListener('change', (event) => { root.querySelectorAll('[data-row-select]').forEach((input) => { input.checked = event.currentTarget.checked; }); updateBulkSelection(); });
    root.querySelector('[data-bulk-action]')?.addEventListener('change', updateBulkSelection);
    root.querySelector('[data-run-bulk]')?.addEventListener('click', runNewsBulk);
    root.querySelectorAll('[data-row-action]').forEach((button) => button.addEventListener('click', () => handleRowAction(view, button.dataset.rowAction, normalized.rows)));
    root.querySelectorAll('[data-open-editor]').forEach((button) => button.addEventListener('click', () => openEntityEditor({ entity: button.dataset.openEditor, onSaved: renderRoute })));
    root.querySelector('[data-reorder-list]')?.addEventListener('click', () => openReorder(view));
    root.querySelectorAll('[data-retry-view]').forEach((button) => button.addEventListener('click', renderRoute));
}
function updateBulkSelection() {
    const selected = root.querySelectorAll('[data-row-select]:checked').length;
    const action = root.querySelector('[data-bulk-action]'); const apply = root.querySelector('[data-run-bulk]');
    if (apply) apply.disabled = !selected || !action?.value;
    const selectAll = root.querySelector('[data-select-all]');
    if (selectAll) selectAll.checked = selected === root.querySelectorAll('[data-row-select]').length && selected > 0;
}
async function runNewsBulk() {
    const action = root.querySelector('[data-bulk-action]')?.value;
    const ids = [...root.querySelectorAll('[data-row-select]:checked')].map((input) => Number(input.dataset.rowSelect));
    if (!action || !ids.length) return;
    if (['archive', 'publish'].includes(action) && !await confirmDialog({ title: action === 'archive' ? 'Архівувати матеріали?' : 'Опублікувати матеріали?', message: `Дію буде застосовано до ${ids.length} вибраних записів.`, confirmLabel: 'Продовжити', danger: action === 'archive' })) return;
    try { await post('news/bulk', { action, ids }); showToast('Масову дію виконано.', 'success'); await renderRoute(); }
    catch (error) { showToast(apiErrorMessage(error), 'error'); }
}

async function handleRowAction(view, rawAction, rows) {
    const [action, id] = rawAction.split(':');
    const row = rows.find((item) => String(item.id ?? item.public_code ?? item.code) === decodeURIComponent(id));
    const encodedId = encodeURIComponent(decodeURIComponent(id));
    if (action === 'edit') return openEntityEditor({ entity: view, id: decodeURIComponent(id), onSaved: renderRoute });
    if (action === 'news-edit') return openNewsEditor(decodeURIComponent(id));
    if (action === 'application') return openApplicationReview(decodeURIComponent(id), { onSaved: renderRoute });
    if (action === 'order') return openOrderDetail(decodeURIComponent(id));
    if (action === 'user') return openUserDetail(decodeURIComponent(id));
    if (action === 'audit') return showAuditDetail(row);
    const endpoints = {
        'game-toggle': { endpoint: `games/${encodedId}/${isOn(row.enabled) ? 'disable' : 'enable'}`, permission: 'games.manage' },
        'game-archive': { endpoint: `games/${encodedId}/${row.archived_at ? 'restore' : 'archive'}`, permission: 'games.manage', confirm: !row.archived_at, title: 'Архівувати гру?' },
        'server-maintenance': { endpoint: `servers/${encodedId}/${isOn(row.maintenance_mode) ? 'maintenance-off' : 'maintenance-on'}`, permission: 'servers.maintenance', confirm: !isOn(row.maintenance_mode), title: 'Увімкнути технічні роботи?' },
        'server-visible': { endpoint: `servers/${encodedId}/${isOn(row.visible) ? 'hide' : 'show'}`, permission: 'servers.edit' },
        'server-feature': { endpoint: `servers/${encodedId}/${isOn(row.featured) ? 'unfeature' : 'feature'}`, permission: 'servers.edit' },
        'server-archive': { endpoint: `servers/${encodedId}/${row.archived_at ? 'restore' : 'archive'}`, permission: 'servers.archive', confirm: !row.archived_at, title: 'Архівувати сервер?' },
        'partner-visible': { endpoint: `partners/${encodedId}/${isOn(row.visible) ? 'hide' : 'show'}`, permission: 'partners.edit' },
        'partner-feature': { endpoint: `partners/${encodedId}/${isOn(row.featured) ? 'unfeature' : 'feature'}`, permission: 'partners.edit' },
        'partner-verify': { endpoint: `partners/${encodedId}/${isOn(row.verified) ? 'unverify' : 'verify'}`, permission: 'partners.edit' },
        'partner-archive': { endpoint: `partners/${encodedId}/${row.archived_at ? 'restore' : 'archive'}`, permission: 'partners.archive', confirm: !row.archived_at, title: 'Архівувати партнера?' },
        'news-publish': { endpoint: `news/${encodedId}/publish`, permission: 'news.publish' },
        'news-archive': { endpoint: `news/${encodedId}/${row.status === 'archived' ? 'restore' : 'archive'}`, permission: 'news.archive', confirm: true, title: row.status === 'archived' ? 'Відновити новину?' : 'Архівувати новину?' },
        'news-feature': { endpoint: `news/${encodedId}/${isOn(row.featured) ? 'unfeature' : 'feature'}`, permission: 'news.edit' },
        'news-pin': { endpoint: `news/${encodedId}/${isOn(row.pinned) ? 'unpin' : 'pin'}`, permission: 'news.edit' },
        'product-toggle': { endpoint: `store/products/${encodedId}/${isOn(row.is_active) ? 'disable' : 'enable'}`, permission: 'products.manage' },
        'order-paid': { endpoint: `orders/${encodedId}/mark-paid`, permission: 'orders.manage', confirm: true, title: 'Позначити замовлення оплаченим?' },
        'order-fulfill': { endpoint: `orders/${encodedId}/fulfill`, permission: 'orders.manage', confirm: true, title: 'Видати товар?' },
        'order-refund': { endpoint: `orders/${encodedId}/refund`, permission: 'orders.refund', confirm: true, title: 'Оформити повернення?', danger: true },
    };
    if (action === 'user-ban') return toggleUserBan(decodeURIComponent(id), row);
    const config = endpoints[action];
    if (!config || !hasPermission(config.permission)) return;
    if (config.confirm && !await confirmDialog({ title: config.title, message: 'Ця дія буде передана backend API та може змінити стан запису.', confirmLabel: 'Підтвердити', danger: config.danger ?? true })) return;
    try { await post(config.endpoint, action === 'order-paid' ? {} : undefined); showToast('Дію виконано.', 'success'); await renderRoute(); }
    catch (error) { showToast(apiErrorMessage(error), 'error'); }
}

async function openNewsEditor(id = null) {
    root.innerHTML = loadingState(id ? 'Завантажуємо матеріал…' : 'Відкриваємо редактор…');
    await mountNewsEditor(root, { id, onReturn: () => { setUrl({ view: 'news', edit: '' }); }, setRoute: (values, replace) => setUrl(values, { replace }) });
}
async function renderNewsList(state) {
    if (state.edit) return openNewsEditor(state.edit);
    const config = listConfigurations.news;
    await loadFilterOptions('news', config);
    const result = await get('news', queryForApi(config, state));
    const normalized = normalizeListResponse(result);
    const actions = hasPermission('news.create') ? `<button type="button" class="admin-button admin-button--primary" data-create-news>${assetIcon('plus')}Створити новину</button>` : '';
    root.innerHTML = `${headerFor('news', { actions, description: `${config.description} UK та EN редагуються в одному документі з автозбереженням.` })}<div class="admin-news-status-tabs">${[['','Усі'],['draft','Чернетки'],['review','На перевірці'],['scheduled','Заплановані'],['published','Опубліковані'],['archived','Архів']].map(([value,label]) => `<button type="button" class="admin-tab${(state.status || '') === value ? ' is-active' : ''}" data-news-status="${value}">${label}</button>`).join('')}<a class="admin-tab" href="?view=news-categories">Категорії</a></div>${panel('Редакційний список', renderDataTable({ key:'news', rows:normalized.rows, columns:columns.news, meta:normalized.meta, query:state, filters:config.filters, selectable:hasPermission('news.edit'), bulkActions:newsBulkActions(), actionCell:(row)=>actionsFor('news',row), emptyTitle:emptyTitle('news'), emptyMessage:emptyMessage('news'), emptyAction:actions }), { subtitle: `${formatNumber(normalized.meta.total ?? normalized.rows.length)} матеріалів` })}`;
    root.querySelector('[data-create-news]')?.addEventListener('click', () => openNewsEditor());
    root.querySelectorAll('[data-news-status]').forEach((button) => button.addEventListener('click', () => setUrl({ status: button.dataset.newsStatus, page: 1 })));
    wireTable('news', config, normalized);
}

async function renderMonitoring() {
    const response = await get('monitoring'); const rows = valueArray(response);
    const measured=rows.filter(hasFreshMonitoring);const online=measured.filter((row)=>isOn(row.online)&&!isOn(row.maintenance_mode)).length;
    const players=measured.length?measured.reduce((sum,row)=>sum+(Number(row.current_players)||0),0):'—';
    const table = renderDataTable({ key: 'monitoring', rows, meta: { total: rows.length, page: 1, pages: 1, limit: rows.length || 1 }, columns: [
        { key: 'online', label: 'Стан', render: (_, r) => statusBadge(monitoringStatus(r)) },
        { key: 'game_name', label: 'Гра' }, { key: 'name', label: 'Сервер' }, { key: 'players', label: 'Гравці', value: (r) => hasFreshMonitoring(r)?`${r.current_players ?? 0} / ${r.max_players ?? '—'}`:'—' },
        { key: 'ping', label: 'Ping', value: (r) => r.ping == null ? '—' : `${r.ping} мс` }, { key: 'current_map', label: 'Карта' },
        { key: 'queried_at', label: 'Останній запит', type: 'date' }, { key: 'last_online_at', label: 'Останній онлайн', type: 'date' },
        { key: 'last_error', label: 'Помилка', value: (r) => r.last_error || '—' },
    ] });
    root.innerHTML = `${headerFor('monitoring', { actions: `<button class="admin-button admin-button--ghost" data-refresh-view>${assetIcon('arrows-clockwise')}Оновити</button>`, description: 'Поточний стан, кількість гравців і час останнього опитування. Автоматичне часте оновлення не запускається.' })}<div class="admin-metrics admin-metrics--3">${metric('Сервери онлайн', measured.length?`${online} / ${measured.length}`:'—', 'pulse', online ? 'green' : 'amber')}${metric('Гравці зараз', players, 'users-three', 'cyan')}${metric('Серверів з помилкою', rows.filter((r) => r.last_error).length, 'warning-circle', rows.some((r) => r.last_error) ? 'red' : 'green')}</div>${panel('Live-моніторинг', table, { subtitle: `${rows.length} серверів · дані з Monitoring API` })}`;
    root.querySelector('[data-refresh-view]')?.addEventListener('click', renderRoute);
}

function renderApiGap(view) {
    const messages = {
        tickets: { title:'Тікет-система', text:'У наданому API-контракті немає endpoints для списку тікетів, читання розмов, відповіді, зміни статусу чи призначення відповідального. Dashboard може показати лише лічильник та короткий агрегований список. Frontend не підміняє ці дії legacy HTML-маршрутами.' },
        promos: { title:'Промокоди', text:'Для керування промокодами в API-контракті немає endpoints. Додавання кнопок до legacy HTML-інтерфейсу тут не використовується, щоб не обходити визначений API-контракт.' },
        seo: { title:'SEO-метадані', text:'Окремого endpoint для SEO-аудиту, sitemap/redirect management або глобального пошуку немає. Доступні SEO-поля редагуються всередині новин і сторінок; перейдіть у відповідний модуль.' },
    }[view];
    const related = view === 'seo' ? `<div class="admin-heading-actions"><a class="admin-button admin-button--ghost" href="?view=news">SEO новин</a><a class="admin-button admin-button--ghost" href="?view=pages">SEO сторінок</a></div>` : '';
    root.innerHTML = `${headerFor(view)}${panel(messages.title, `<div class="admin-help-note admin-help-note--warning">${assetIcon('info')}<span>${escapeHtml(messages.text)}</span></div>${related}`, { subtitle: 'Обмеження backend handoff' })}`;
}

async function renderTiers(state) {
    const result = await get('partners/tiers');
    const rows = valueArray(result);
    const add = hasPermission('partners.manage_tier') ? `<button type="button" class="admin-button admin-button--primary" data-new-tier>${assetIcon('plus')}Новий рівень</button>` : '';
    const table = renderDataTable({ key: 'tiers', rows, meta: { total: rows.length, page: 1, pages: 1, limit: Math.max(rows.length, 1) }, query: { ...state, page: 1 }, columns: [
        { key:'name', label:'Рівень' }, { key:'slug', label:'Slug', type:'code' }, { key:'sort_order', label:'Порядок', type:'number' }, { key:'partner_count', label:'Партнерів', type:'number' }, { key:'enabled', label:'Стан', type:'boolean' },
    ], actionCell: (row) => `<div class="admin-row-actions">${hasPermission('partners.manage_tier') ? actionButton('Редагувати', `tier-edit:${row.id}`, { icon:'gear' }) : ''}${hasPermission('partners.manage_tier') ? actionButton('Видалити', `tier-delete:${row.id}`, { danger:true, icon:'trash' }) : ''}</div>`, emptyTitle:'Рівнів ще немає', emptyMessage:'Створи рівні партнерства, доступні в API.' });
    root.innerHTML = `${headerFor('tiers', { actions:add, description:'Рівні завантажуються з backend; назви й доступність не захардкоджені в редакторі партнера.' })}${panel('Рівні партнерства', table)}`;
    root.querySelector('[data-new-tier]')?.addEventListener('click', () => openTierEditor({ onSaved: renderRoute }));
    root.querySelectorAll('[data-row-action]').forEach((button) => button.addEventListener('click', async () => {
        const [action,id] = button.dataset.rowAction.split(':');
        if (action === 'tier-edit') return openTierEditor({ id, onSaved: renderRoute });
        if (action === 'tier-delete' && hasPermission('partners.manage_tier') && await confirmDialog({ title:'Видалити рівень?', message:'Backend відмовить, якщо рівень використовується партнером.', confirmLabel:'Видалити' })) {
            try { await remove(`partners/tiers/${encodeURIComponent(id)}`); showToast('Рівень видалено.', 'success'); renderRoute(); } catch (error) { showToast(apiErrorMessage(error), 'error'); }
        }
    }));
}

async function renderApplications(state) {
    const config = listConfigurations.applications;
    const result = await get('partner-applications', queryForApi(config, state)); const normalized = normalizeListResponse(result);
    root.innerHTML = `${headerFor('applications', { description:config.description })}${panel('Inbox заявок', renderDataTable({ key:'applications', rows:normalized.rows, columns:columns.applications, meta:normalized.meta, query:state, filters:config.filters, actionCell:(row)=>actionsFor('applications',row), emptyTitle:'Нових заявок немає', emptyMessage:'Коли надійде партнерська заявка, вона з’явиться тут.' }), { subtitle:`${formatNumber(normalized.meta.total ?? normalized.rows.length)} заявок` })}`;
    wireTable('applications', config, normalized);
}

async function renderCategories(view, state) {
    const config = pageDefinitions[view]; const endpoint = config.endpoint;
    const result = await get(endpoint, { page: state.page || 1, limit:20, q: state.q || '' }); const rows = valueArray(result);
    const entity = view === 'categories' ? 'categories' : 'newsCategories';
    const permission = view === 'categories' ? 'products.manage' : 'news.edit';
    const add = hasPermission(permission) ? `<button class="admin-button admin-button--primary" type="button" data-add-category>${assetIcon('plus')}Додати категорію</button>` : '';
    root.innerHTML = `${headerFor(view, { actions:add, description:'Керування категоріями через існуючі API endpoints.' })}${panel(config.title, renderDataTable({ key:view, rows, meta:result.meta || {total:rows.length}, query:state, columns:[{key:'name',label:'Назва'},{key:'slug',label:'Slug',type:'code'},{key:'sort_order',label:'Порядок',type:'number'},{key:'enabled',label:'Активна',type:'boolean'}], actionCell:(row)=>hasPermission(permission)?`<div class="admin-row-actions">${actionButton('Редагувати',`category-edit:${row.id}`,{icon:'gear'})}</div>`:'', emptyTitle:'Категорій ще немає', emptyMessage:'Додай категорію для зручного впорядкування.' }))}`;
    root.querySelector('[data-add-category]')?.addEventListener('click', () => openCategoryEditor({ type:entity, onSaved:renderRoute }));
    root.querySelectorAll('[data-row-action]').forEach((button) => button.addEventListener('click', () => openCategoryEditor({ type:entity, id:button.dataset.rowAction.split(':')[1], onSaved:renderRoute })));
    root.querySelectorAll('[data-page]').forEach((button) => button.addEventListener('click', () => setUrl({page:button.dataset.page})));
}

async function renderMedia(state) {
    let page = Math.max(1, Number(state.page || 1)); let query = state.q || ''; let mode = state.layout || 'grid';
    const result = await get('media', { q:query, page, limit:24 }); const rows = valueArray(result);
    const cards = rows.map((item) => {
        const image = safeImage(item.storage_path || item.filename);
        return `<article class="admin-media-card admin-media-card--item"><button type="button" class="admin-media-card__preview" data-media-detail="${escapeHtml(item.id)}" aria-label="Переглянути ${escapeHtml(item.original_filename || item.filename)}">${image ? `<img loading="lazy" src="${escapeHtml(image)}" alt="${escapeHtml(item.alt_text || item.title || '')}">` : assetIcon('package')}</button><div class="admin-media-card__details"><strong title="${escapeHtml(item.original_filename || item.filename)}">${escapeHtml(item.original_filename || item.filename || `Медіа #${item.id}`)}</strong><small>${formatNumber(item.size_bytes ?? item.size ?? 0)} байт · ${escapeHtml(item.width || '—')}×${escapeHtml(item.height || '—')}</small><small>${formatDate(item.created_at)}</small><div class="admin-row-actions">${actionButton('Деталі',`media-edit:${item.id}`,{icon:'gear'})}${hasPermission('media.delete')?actionButton('Видалити',`media-delete:${item.id}`,{danger:true,icon:'trash'}):''}</div></div></article>`;
    }).join('');
    const upload = hasPermission('media.upload') ? `<label class="admin-button admin-button--primary">${assetIcon('plus')}Завантажити<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-media-upload hidden></label>` : '';
    const toolbar = `<form class="admin-list-toolbar" data-media-search><div class="admin-list-toolbar__filters"><input class="admin-input" type="search" name="q" value="${escapeHtml(query)}" placeholder="Пошук медіафайлів…"><button class="admin-button admin-button--ghost admin-button--small" type="submit">Знайти</button></div><div class="admin-heading-actions"><button type="button" class="admin-button admin-button--ghost admin-button--small" data-media-layout="grid">Сітка</button><button type="button" class="admin-button admin-button--ghost admin-button--small" data-media-layout="list">Список</button>${upload}</div></form>`;
    const content = rows.length ? `<div class="admin-media-grid${mode === 'list' ? ' is-list' : ''}" data-media-grid>${cards}</div><div class="admin-table-meta"><span>${formatNumber(result.meta?.total ?? rows.length)} файлів</span><div class="admin-pagination"><button type="button" data-media-page="${page - 1}"${page <= 1?' disabled':''}>‹</button><span>${page} / ${Math.max(1,Number(result.meta?.pages||1))}</span><button type="button" data-media-page="${page + 1}"${page >= Number(result.meta?.pages||1)?' disabled':''}>›</button></div></div>` : emptyState('Медіатека поки порожня', 'Завантаж зображення, щоб використовувати їх у новинах, сторінках і картках.', 'map-trifold', upload);
    root.innerHTML = `${headerFor('media', { description:'Пошук і пагінація підключені до Media API. Видалення перевіряє references на стороні backend.' })}${panel('Бібліотека файлів', `${toolbar}${content}`, { subtitle:'Зображення · метадані · посилання на використання' })}`;
    root.querySelector('[data-media-search]')?.addEventListener('submit',(event)=>{ event.preventDefault(); const q=new FormData(event.currentTarget).get('q')?.toString().trim()||''; setUrl({q,page:1}); });
    root.querySelectorAll('[data-media-layout]').forEach((button)=>button.addEventListener('click',()=>setUrl({layout:button.dataset.mediaLayout},{replace:true})));
    root.querySelectorAll('[data-media-page]').forEach((button)=>button.addEventListener('click',()=>setUrl({page:button.dataset.mediaPage})));
    root.querySelectorAll('[data-media-detail],[data-row-action^="media-edit:"]').forEach((button)=>button.addEventListener('click',()=>openMediaDetail(button.dataset.mediaDetail||button.dataset.rowAction.split(':')[1],rows)));
    root.querySelectorAll('[data-row-action^="media-delete:"]').forEach((button)=>button.addEventListener('click',()=>deleteMedia(button.dataset.rowAction.split(':')[1])));
    root.querySelectorAll('[data-media-upload]').forEach((input)=>input.addEventListener('change',async()=>{
        const file=input.files?.[0]; if(!file)return;
        if(file.size>10*1024*1024){showToast('Максимальний розмір файлу — 10 МБ.','error');return;}
        const body=new FormData();body.append('image',file);
        try{const api=await import('./admin/api.js');await api.upload('media',body);showToast('Файл завантажено.','success');renderRoute();}
        catch(error){showToast(apiErrorMessage(error),'error');}
    }));
}

async function openMediaDetail(id, listedRows = []) {
    try {
        const [references] = await Promise.all([get(`media/${encodeURIComponent(id)}/references`)]);
        const item=listedRows.find((row)=>String(row.id)===String(id))||{};const refs=valueArray(references);const src=safeImage(item.storage_path||item.filename);
        const formId=`media-meta-${id}`;
        const modal=dialog({title:item.original_filename||item.filename||`Медіа #${id}`,description:`${formatNumber(item.size_bytes??item.size??0)} байт · ${item.width||'—'}×${item.height||'—'} · ${formatDate(item.created_at)}`,wide:true,body:`<div class="admin-media-detail">${src?`<img src="${escapeHtml(src)}" alt="${escapeHtml(item.alt_text||'')}">`:''}<form id="${formId}" class="admin-form-grid"><div class="admin-field"><label for="media-title">Назва</label><input id="media-title" name="title" value="${escapeHtml(item.title||'')}"></div><div class="admin-field"><label for="media-alt">Alt-текст</label><input id="media-alt" name="alt_text" value="${escapeHtml(item.alt_text||'')}"></div></form></div><section class="admin-panel"><header class="admin-panel__header"><h3>Використання</h3></header><div class="admin-panel__body">${refs.length?`<ul class="admin-simple-list">${refs.map((ref)=>`<li><strong>${escapeHtml(ref.entity_type||ref.type||'Матеріал')}</strong><span>${escapeHtml(ref.title||ref.entity_id||ref.path||'Посилання')}</span></li>`).join('')}</ul>`:emptyState('Файл ніде не використовується','Його можна видалити, якщо він більше не потрібен.','info')}</div></section>`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Закрити</button>${hasPermission('media.manage')?`<button type="submit" class="admin-button admin-button--primary" form="${formId}">Зберегти метадані</button>`:''}`});
        modal.querySelector(`#${formId}`)?.addEventListener('submit',async(event)=>{event.preventDefault();const body=formObject(event.currentTarget);try{await patch(`media/${encodeURIComponent(id)}`,body);showToast('Метадані оновлено.','success');modal.close();renderRoute();}catch(error){showToast(apiErrorMessage(error),'error');}});
    } catch(error){showToast(apiErrorMessage(error),'error');}
}
async function deleteMedia(id) {
    if(!hasPermission('media.delete')||!await confirmDialog({title:'Видалити файл?',message:'Якщо файл використовується, backend поверне посилання на нього та не виконає видалення.',confirmLabel:'Видалити'}))return;
    try{await remove(`media/${encodeURIComponent(id)}`);showToast('Медіафайл видалено.','success');renderRoute();}
    catch(error){showToast(`${apiErrorMessage(error)} Переглянь references у деталях файлу.`, 'error');}
}

async function renderRoles() {
    const response=await get('roles');const data=response.data||{};const roles=Array.isArray(data.roles)?data.roles:[];
    const permissions=data.permissions||{};const permissionEntries=Object.entries(permissions).map(([key,value])=>({key,label:value?.label||key,group:value?.group||'Інше'}));
    const owner=String(getMeta()?.role||shell.dataset.role||'').toLowerCase()==='owner';
    const groups=[...new Set(permissionEntries.map((item)=>item.group))];
    const head=`<thead><tr><th>Дозвіл</th>${roles.map((role)=>`<th>${escapeHtml(role.label||role.slug)}</th>`).join('')}</tr></thead>`;
    const body=groups.map((group)=>`<tr class="admin-role-group"><td colspan="${roles.length+1}">${escapeHtml(group)}</td></tr>${permissionEntries.filter((entry)=>entry.group===group).map((entry)=>`<tr><td title="${escapeHtml(entry.key)}">${escapeHtml(entry.label)}<small>${escapeHtml(entry.key)}</small></td>${roles.map((role)=>{const checked=(role.permissions||[]).includes(entry.key);return `<td><input type="checkbox" data-role-permission="${escapeHtml(role.slug)}" value="${escapeHtml(entry.key)}"${checked?' checked':''}${!owner?' disabled':''} aria-label="${escapeHtml(role.label||role.slug)} · ${escapeHtml(entry.label)}"></td>`;}).join('')}</tr>`).join('')}`).join('');
    root.innerHTML=`${headerFor('roles',{actions:owner?`<button type="button" class="admin-button admin-button--primary" data-save-roles>${assetIcon('check-circle')}Зберегти матрицю</button>`:'',description:'Матриця назв дозволів і ролей завантажується з backend. Зміни параметрів можуть миттєво вплинути на доступ.'})}${!owner?`<div class="admin-help-note admin-help-note--warning">${assetIcon('info')}<span>Перегляд дозволений, але змінювати матрицю може лише власник мережі.</span></div>`:''}${panel('Дозволи та ролі',`<div class="admin-role-table admin-table-wrap"><table>${head}<tbody>${body}</tbody></table></div>`,{subtitle:`${roles.length} ролей · ${permissionEntries.length} дозволів`})}`;
    root.querySelector('[data-save-roles]')?.addEventListener('click',async()=>{
        const permissionsByRole={};roles.forEach((role)=>{permissionsByRole[role.slug]=[...root.querySelectorAll(`[data-role-permission="${CSS.escape(role.slug)}"]:checked`)].map((input)=>input.value);});
        if(!await confirmDialog({title:'Зберегти права доступу?',message:'Зміни застосуються одразу й можуть змінити доступ учасників до адмін-панелі.',confirmLabel:'Зберегти'}))return;
        try{await put('roles',{permissions:permissionsByRole});showToast('Матрицю дозволів збережено.','success');await renderRoute();}catch(error){showToast(apiErrorMessage(error),'error');}
    });
}

async function renderSettings() {
    const result=await get('settings');const data=result.data||{};
    const section=(id,label,content,index)=>`<section class="admin-editor-section${index===0?' is-active':''}" data-settings-section="${id}"><h3 class="admin-settings-heading">${label}</h3>${content}</section>`;
    const field=(name,label,value='',type='text',help='')=>`<label class="admin-field"><span>${label}</span>${type==='checkbox'?`<span class="admin-toggle"><input type="checkbox" name="${name}"${isOn(value)?' checked':''}><span></span></span>`:`<input name="${name}" type="${type}" value="${escapeHtml(value??'')}">`}${help?`<small>${help}</small>`:''}</label>`;
    const textarea=(name,label,value='')=>`<label class="admin-field admin-field--full"><span>${label}</span><textarea name="${name}">${escapeHtml(value??'')}</textarea></label>`;
    const sections=[
        ['general','Загальні',`<div class="admin-form-grid">${field('project_name','Назва проєкту',data.project_name)}${field('support_email','Email підтримки',data.support_email,'email')}</div>`],
        ['localization','Локалізація',`<div class="admin-form-grid"><label class="admin-field"><span>Мова за замовчуванням</span><select name="default_locale"><option value="uk"${data.default_locale==='uk'?' selected':''}>Українська</option><option value="en"${data.default_locale==='en'?' selected':''}>Англійська</option></select></label>${textarea('description_uk','Опис українською',data.description_uk)}${textarea('description_en','Опис англійською',data.description_en)}</div>`],
        ['social','Соціальні мережі',`<div class="admin-form-grid">${textarea('social_links','Соціальні посилання · JSON',JSON.stringify(data.social_links||{},null,2))}</div>`],
        ['maintenance','Технічні роботи',`<div class="admin-form-grid">${field('maintenance_mode','Увімкнути технічні роботи',data.maintenance_mode,'checkbox')}${field('maintenance_banner_enabled','Показувати інформаційну плашку',data.maintenance_banner?.enabled,'checkbox')}${textarea('maintenance_text_uk','Текст українською',data.maintenance_banner?.text_uk)}${textarea('maintenance_text_en','Текст англійською',data.maintenance_banner?.text_en)}${field('maintenance_link','Посилання плашки',data.maintenance_banner?.link,'text')}</div>`],
        ['registration','Реєстрація',`<div class="admin-form-grid">${field('registration_enabled','Дозволити створення облікових записів',data.registration_enabled,'checkbox')}</div>`],
        ['store','Магазин',`<div class="admin-form-grid">${field('store_enabled','Увімкнути магазин',data.store_enabled,'checkbox')}</div>`],
        ['payments','Платежі',`<div class="admin-form-grid">${field('payments_enabled','Увімкнути платежі',data.payments_enabled,'checkbox')}</div><p class="admin-form-note">Платіжні секрети налаштовуються поза адмін-панеллю.</p>`],
        ['integrations','Інтеграції',`<div class="admin-form-grid">${field('discord_invite','Запрошення Discord',data.discord_invite,'url')}${field('ga4_id','Ідентифікатор Google Analytics',data.ga4_id)}${textarea('support_links','Посилання підтримки · JSON',JSON.stringify(data.support_links||{},null,2))}</div><p class="admin-form-note">Секрети інтеграцій зберігаються в середовищі сервера та не редагуються через API.</p>`],
        ['seo','SEO',`<div class="admin-form-grid">${textarea('seo_default','Параметри SEO · JSON',JSON.stringify(data.default_seo||{},null,2))}</div>`],
    ];
    const tabs=sections.map(([id,label],index)=>`<button type="button" class="admin-editor-tab${index===0?' is-active':''}" data-settings-tab="${id}">${label}</button>`).join('');
    const body=`<form data-settings-form><div class="admin-editor-tabs" role="tablist">${tabs}</div>${sections.map(([id,label,content],index)=>section(id,label,content,index)).join('')}<div class="admin-form-footer"><span class="admin-form-note">Зміни зберігаються одним запитом до API налаштувань.</span><button type="submit" class="admin-button admin-button--primary">${assetIcon('check-circle')}Зберегти налаштування</button></div></form>`;
    root.innerHTML=`${headerFor('settings',{description:'Окремі компактні секції замість однієї довгої форми. Секрети залишаються у серверному середовищі.'})}${panel('Налаштування мережі',body,{subtitle:'Поточні значення завантажені з Settings API'})}`;
    root.querySelectorAll('[data-settings-tab]').forEach((button)=>button.addEventListener('click',()=>{root.querySelectorAll('[data-settings-tab]').forEach((tab)=>tab.classList.toggle('is-active',tab===button));root.querySelectorAll('[data-settings-section]').forEach((panel)=>panel.classList.toggle('is-active',panel.dataset.settingsSection===button.dataset.settingsTab));}));
    root.querySelector('[data-settings-form]')?.addEventListener('submit',async(event)=>{
        event.preventDefault();const form=event.currentTarget;const formData=new FormData(form);const getValue=(name)=>formData.get(name)?.toString()||'';const getFlag=(name)=>Boolean(form.elements.namedItem(name)?.checked);
        let socialLinks,supportLinks,defaultSeo;
        try{socialLinks=JSON.parse(getValue('social_links')||'{}');supportLinks=JSON.parse(getValue('support_links')||'{}');defaultSeo=JSON.parse(getValue('seo_default')||'{}');}
        catch{showToast('Перевір формат JSON у соціальних посиланнях, підтримці або SEO.','error');return;}
        const body={...data,project_name:getValue('project_name'),support_email:getValue('support_email'),discord_invite:getValue('discord_invite'),default_locale:getValue('default_locale'),description_uk:form.elements.namedItem('description_uk')?.value||'',description_en:form.elements.namedItem('description_en')?.value||'',social_links:socialLinks,support_links:supportLinks,ga4_id:getValue('ga4_id'),maintenance_mode:getFlag('maintenance_mode'),maintenance_banner:{...(data.maintenance_banner||{}),enabled:getFlag('maintenance_banner_enabled'),text_uk:form.elements.namedItem('maintenance_text_uk')?.value||'',text_en:form.elements.namedItem('maintenance_text_en')?.value||'',link:getValue('maintenance_link')},registration_enabled:getFlag('registration_enabled'),store_enabled:getFlag('store_enabled'),payments_enabled:getFlag('payments_enabled'),default_seo:defaultSeo};
        if (body.maintenance_mode && !isOn(data.maintenance_mode) && !await confirmDialog({ title:'Увімкнути технічні роботи?', message:'Публічні сторінки буде перекрито повідомленням про обслуговування. Адмін-панель залишиться доступною.', confirmLabel:'Увімкнути техроботи' })) return;
        const submit=form.querySelector('[type="submit"]');submit.disabled=true;try{await put('settings',body);showToast('Налаштування збережено.','success');}catch(error){showToast(apiErrorMessage(error),'error');}finally{submit.disabled=false;}
    });
}

async function renderLogs() {
    const result=await get('system/logs');const data=result.data;const lines=Array.isArray(data)?data:Array.isArray(data?.lines)?data.lines:[];
    const severityOf=(line)=>{const item=typeof line==='string'?{}:line;const value=String(item.severity||item.level||'info').toLowerCase();if(['critical','fatal','alert','emergency'].includes(value))return 'critical';if(['warning','warn'].includes(value))return 'warning';if(value==='error')return 'error';return 'info';};
    const content=lines.length?`<div class="admin-list-toolbar"><label class="admin-field"><span class="sr-only">Рівень журналу</span><select class="admin-select" data-log-severity aria-label="Рівень журналу"><option value="all">Усі рівні</option><option value="info">Інформація</option><option value="warning">Попередження</option><option value="error">Помилки</option><option value="critical">Критичні</option></select></label><span class="admin-form-note">Фільтр застосовується до завантажених ${lines.length} рядків.</span></div><div class="admin-log-list">${lines.map((line)=>{const item=typeof line==='string'?{message:line}:line;const severity=severityOf(line);return `<article class="admin-log-row" data-log-row data-severity="${severity}">${statusBadge(severity)}<code>${escapeHtml(item.service||'application')}</code><span>${escapeHtml(item.message||'')}</span><time>${escapeHtml(formatDate(item.timestamp||item.created_at))}</time></article>`;}).join('')}</div>`:emptyState('Логів поки немає','Системний журнал не повернув жодного рядка.','check-circle');
    root.innerHTML=`${headerFor('logs',{actions:`<button type="button" class="admin-button admin-button--ghost" data-refresh-view>${assetIcon('arrows-clockwise')}Оновити</button>`,description:'Останні 200 рядків журналу застосунку. Це системний журнал, окремий від Audit Log.'})}${panel('Журнал застосунку',content,{subtitle:`${lines.length} рядків · без клієнтського опитування`})}`;root.querySelector('[data-refresh-view]')?.addEventListener('click',renderRoute);root.querySelector('[data-log-severity]')?.addEventListener('change',(event)=>{const selected=event.currentTarget.value;root.querySelectorAll('[data-log-row]').forEach((row)=>{row.hidden=selected!=='all'&&row.dataset.severity!==selected;});});
}

function showAuditDetail(row) {
    if(!row)return;const context=row.context||{};const before=context.previous_data??{};const after=context.new_data??{};
    dialog({title:`${row.event||'Зміна'} · ${row.entity_type||'запис'} #${row.entity_id||'—'}`,description:`${row.username||'Адміністратор'} · ${formatDate(row.created_at)} · ${row.ip_address||'IP невідомий'}`,wide:true,body:`<div class="admin-diff"><section class="admin-diff__column"><h3>До</h3><pre class="admin-json">${escapeHtml(JSON.stringify(before,null,2))}</pre></section><section class="admin-diff__column"><h3>Після</h3><pre class="admin-json">${escapeHtml(JSON.stringify(after,null,2))}</pre></section></div>`});
}

async function openOrderDetail(code) {
    try {
        const result=await get(`orders/${encodeURIComponent(code)}`);const order=result.data||{};const items=order.items||[];const payments=order.payments||[];const fulfillments=order.fulfillment_attempts||order.fulfillments||[];
        const timeline=[['Замовлення створено',order.created_at,true],['Очікування оплати',order.created_at,['paid','fulfilled','refunded'].includes(order.payment_status||order.status)],['Оплату підтверджено',order.paid_at||payments.find((p)=>p.status==='paid')?.created_at,Boolean(order.paid_at||payments.some((p)=>p.status==='paid'))],['Видачу розпочато',fulfillments[0]?.created_at,fulfillments.length>0],['Видачу завершено',order.fulfilled_at,Boolean(order.fulfilled_at||order.fulfillment_status==='fulfilled')]];
        if(order.fulfillment_status==='failed')timeline.push(['Помилка видачі',fulfillments.at(-1)?.created_at,true]);
        const modal=dialog({title:`Замовлення ${order.public_code||order.code||code}`,description:`${order.username||'Користувач'} · ${formatDate(order.created_at)}`,wide:true,body:`<div class="admin-user-profile"><div><small>Стан</small><strong>${statusBadge(order.status||'pending')}</strong></div><div><small>Оплата</small><strong>${statusBadge(order.payment_status||'unpaid')}</strong></div><div><small>Видача</small><strong>${statusBadge(order.fulfillment_status||'none')}</strong></div><div><small>Сума</small><strong>${escapeHtml(order.total??order.amount??'—')} ${escapeHtml(order.currency||'')}</strong></div><div><small>Користувач</small><strong>${escapeHtml(order.username||order.user_id||'—')}</strong></div><div><small>Промокод</small><strong>${escapeHtml(order.promo_code||'—')}</strong></div></div><div class="admin-orders-detail"><section class="admin-panel"><header class="admin-panel__header"><h3>Позиції</h3></header><div class="admin-panel__body"><ul class="admin-simple-list">${items.map((item)=>`<li><strong>${escapeHtml(item.product_snapshot?.name||item.product_name||'Товар')}</strong><span>${escapeHtml(item.quantity||1)} × ${escapeHtml(item.unit_price??item.price??'—')} ${escapeHtml(order.currency||'')}</span></li>`).join('')||'<li>Позицій не передано.</li>'}</ul></div></section><section class="admin-panel"><header class="admin-panel__header"><h3>Історія</h3></header><div class="admin-panel__body"><div class="admin-timeline">${timeline.map(([label,date,done])=>`<div class="admin-timeline__step${done?' is-done':''}"><i></i><div><strong>${escapeHtml(label)}</strong>${escapeHtml(date?formatDate(date):'Ще не відбулося')}</div></div>`).join('')}</div></div></section></div>${fulfillments.length?panel('Спроби видачі',`<ul class="admin-simple-list">${fulfillments.map((item)=>`<li>${statusBadge(item.status||'unknown')}<span>${escapeHtml(item.error||item.message||formatDate(item.created_at))}</span></li>`).join('')}</ul>`):''}${payments.length?panel('Платежі',`<ul class="admin-simple-list">${payments.map((payment)=>`<li>${statusBadge(payment.status||'pending')}<span>${escapeHtml(payment.provider||payment.transaction_id||'Платіж')} · ${escapeHtml(payment.amount??'—')} ${escapeHtml(payment.currency||order.currency||'')}</span></li>`).join('')}</ul>`):''}<form class="admin-inline-note" data-order-note><label class="admin-field"><span>Внутрішня примітка</span><textarea name="staff_note">${escapeHtml(order.staff_note||'')}</textarea></label><button class="admin-button admin-button--ghost admin-button--small" type="submit">Зберегти примітку</button></form>`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Закрити</button>${hasPermission('orders.manage')&&order.payment_status!=='paid'?`<button type="button" class="admin-button admin-button--ghost" data-order-action="paid">Позначити оплату</button>`:''}${hasPermission('orders.manage')&&order.payment_status==='paid'&&order.fulfillment_status!=='fulfilled'?`<button type="button" class="admin-button admin-button--primary" data-order-action="fulfill">Запустити видачу</button>`:''}${hasPermission('orders.refund')&&!['refunded','cancelled'].includes(order.status)?`<button type="button" class="admin-button admin-button--danger" data-order-action="refund">Повернути кошти</button>`:''}`});
        modal.querySelector('[data-order-note]')?.addEventListener('submit',async(event)=>{event.preventDefault();try{await patch(`orders/${encodeURIComponent(code)}`,{staff_note:new FormData(event.currentTarget).get('staff_note')});showToast('Примітку збережено.','success');}catch(error){showToast(apiErrorMessage(error),'error');}});
        modal.querySelectorAll('[data-order-action]').forEach((button)=>button.addEventListener('click',async()=>{const action=button.dataset.orderAction;if(!await confirmDialog({title:action==='refund'?'Повернути кошти?':action==='fulfill'?'Запустити видачу?':'Позначити оплату?',message:'Дію буде виконано серверним order endpoint.',confirmLabel:'Підтвердити',danger:action==='refund'}))return;try{await post(`orders/${encodeURIComponent(code)}/${action==='paid'?'mark-paid':action==='fulfill'?'fulfill':'refund'}`,{});showToast('Замовлення оновлено.','success');modal.close();renderRoute();}catch(error){showToast(apiErrorMessage(error),'error');}}));
    } catch(error){showToast(apiErrorMessage(error),'error');}
}

async function toggleUserBan(id,row) {
    if(!hasPermission('users.manage'))return;
    const banned=row.status==='banned';
    const reason=banned?'':await askText({title:'Причина блокування',label:'Причина',placeholder:'Опиши причину для внутрішнього журналу'});
    if(!banned&&!reason)return;
    const message=banned?'Акаунт зможе знову користуватися сервісами.':`Користувач втратить доступ до сервісів. Причина: ${reason}`;
    if(!await confirmDialog({title:banned?'Розблокувати акаунт?':'Заблокувати акаунт?',message,confirmLabel:banned?'Розблокувати':'Заблокувати',danger:!banned}))return;
    try{if(banned)await post(`users/${encodeURIComponent(id)}/unban`,{});else await post(`users/${encodeURIComponent(id)}/ban`,{reason});showToast('Статус користувача оновлено.','success');renderRoute();}catch(error){showToast(apiErrorMessage(error),'error');}
}

function askText({title,label,placeholder=''}) {
    return new Promise((resolve)=>{
        const formId=`admin-prompt-${Math.random().toString(36).slice(2,8)}`;
        const modal=dialog({title,body:`<form id="${formId}"><label class="admin-field"><span>${escapeHtml(label)}</span><textarea name="value" required maxlength="1000" placeholder="${escapeHtml(placeholder)}"></textarea></label></form>`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Скасувати</button><button type="submit" form="${formId}" class="admin-button admin-button--primary">Продовжити</button>`});
        let value=null;
        modal.querySelector(`#${formId}`)?.addEventListener('submit',(event)=>{event.preventDefault();const next=new FormData(event.currentTarget).get('value')?.toString().trim();if(!next)return;value=next;modal.close();});
        modal.addEventListener('close',()=>resolve(value),{once:true});
        modal.querySelector('textarea')?.focus();
    });
}

function askSelect({title,label,options,current=''}) {
    return new Promise((resolve)=>{
        const formId=`admin-select-${Math.random().toString(36).slice(2,8)}`;
        const modal=dialog({title,body:`<form id="${formId}"><label class="admin-field"><span>${escapeHtml(label)}</span><select name="value" required>${options.map((option)=>`<option value="${escapeHtml(option.value)}"${String(option.value)===String(current)?' selected':''}>${escapeHtml(option.label)}</option>`).join('')}</select></label></form>`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Скасувати</button><button type="submit" form="${formId}" class="admin-button admin-button--primary">Обрати</button>`});
        let value=null;
        modal.querySelector(`#${formId}`)?.addEventListener('submit',(event)=>{event.preventDefault();value=new FormData(event.currentTarget).get('value')?.toString()||null;modal.close();});
        modal.addEventListener('close',()=>resolve(value),{once:true});
    });
}

async function openUserDetail(id) {
    try {
        const result=await get(`users/${encodeURIComponent(id)}`);const user=result.data||{};const canAssignRole=hasPermission('users.manage')&&String(getMeta()?.role||'').toLowerCase()==='owner';const modal=dialog({title:user.username||`Користувач #${id}`,description:`${user.email||'Email не вказано'} · створено ${formatDate(user.created_at)}`,wide:true,body:`<div class="admin-editor-tabs"><button class="admin-editor-tab is-active" type="button" data-user-tab="profile">Профіль</button><button class="admin-editor-tab" type="button" data-user-tab="orders">Замовлення</button><button class="admin-editor-tab" type="button" data-user-tab="tickets">Тікети</button><button class="admin-editor-tab" type="button" data-user-tab="accounts">Акаунти</button><button class="admin-editor-tab" type="button" data-user-tab="audit">Історія</button></div><section data-user-section="profile" class="admin-user-section is-active"><div class="admin-user-profile">${[['Роль',user.role],['Стан',user.status],['Discord',user.discord_id],['Minecraft',user.minecraft_nickname],['Остання активність',formatDate(user.last_active_at)],['Email',user.email]].map(([label,value])=>`<div><small>${escapeHtml(label)}</small><strong>${escapeHtml(value||'—')}</strong></div>`).join('')}</div><form class="admin-inline-note" data-user-note><label class="admin-field"><span>Внутрішня нотатка</span><textarea name="note" required></textarea></label>${hasPermission('users.notes')?'<button class="admin-button admin-button--primary" type="submit">Додати нотатку</button>':''}</form>${(user.notes||[]).length?`<ul class="admin-simple-list">${user.notes.map((note)=>`<li><strong>${escapeHtml(note.author_name||note.author||'Адміністратор')}</strong><span>${escapeHtml(note.note||note.text||'')} · ${escapeHtml(formatDate(note.created_at))}</span></li>`).join('')}</ul>`:''}${hasPermission('users.manage')?`<button type="button" class="admin-button admin-button--danger" data-revoke-sessions>Вийти з усіх сесій</button>`:''}</section>${[['orders','Замовлення',user.orders],['tickets','Тікети',user.tickets],['accounts','Пов’язані акаунти',user.linked_accounts],['audit','Історія дій',user.audit_history]].map(([key,label,list])=>`<section data-user-section="${key}" class="admin-user-section">${Array.isArray(list)&&list.length?`<ul class="admin-simple-list">${list.map((item)=>`<li><strong>${escapeHtml(item.public_code||item.username||item.provider||item.event||item.name||label)}</strong><span>${escapeHtml(item.status||item.email||item.entity_type||formatDate(item.created_at))}</span></li>`).join('')}</ul>`:emptyState('Даних немає',`Backend не повернув пов’язаних записів у вкладці «${label}».`,'info')}</section>`).join('')}`,footer:`<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Закрити</button>${canAssignRole?`<button type="button" class="admin-button admin-button--ghost" data-user-role>Змінити роль</button>`:''}`});
        modal.querySelectorAll('[data-user-tab]').forEach((button)=>button.addEventListener('click',()=>{modal.querySelectorAll('[data-user-tab]').forEach((tab)=>tab.classList.toggle('is-active',tab===button));modal.querySelectorAll('[data-user-section]').forEach((section)=>section.classList.toggle('is-active',section.dataset.userSection===button.dataset.userTab));}));
        modal.querySelector('[data-user-note]')?.addEventListener('submit',async(event)=>{event.preventDefault();if(!hasPermission('users.notes'))return;const note=new FormData(event.currentTarget).get('note')?.toString().trim();if(!note)return;try{await post(`users/${encodeURIComponent(id)}/notes`,{note});showToast('Нотатку додано.','success');modal.close();openUserDetail(id);}catch(error){showToast(apiErrorMessage(error),'error');}});
        modal.querySelector('[data-revoke-sessions]')?.addEventListener('click',async()=>{if(!await confirmDialog({title:'Завершити всі сесії?',message:'Користувачу потрібно буде увійти знову.',confirmLabel:'Завершити'}))return;try{await post(`users/${encodeURIComponent(id)}/revoke-sessions`,{});showToast('Сесії завершено.','success');}catch(error){showToast(apiErrorMessage(error),'error');}});
        modal.querySelector('[data-user-role]')?.addEventListener('click',async()=>{
            if(!canAssignRole)return;
            try{const roleResult=await get('roles');const roles=roleResult.data?.roles||[];const role=await askSelect({title:'Змінити роль користувача',label:'Роль',current:user.role,options:roles.map((item)=>({value:item.slug,label:item.label||item.slug}))});if(!role)return;if(!await confirmDialog({title:'Застосувати нову роль?',message:'Права доступу зміняться одразу.',confirmLabel:'Змінити'}))return;await post(`users/${encodeURIComponent(id)}/role`,{role});showToast('Роль змінено.','success');modal.close();renderRoute();}catch(error){showToast(apiErrorMessage(error),'error');}
        });
    }catch(error){showToast(apiErrorMessage(error),'error');}
}
