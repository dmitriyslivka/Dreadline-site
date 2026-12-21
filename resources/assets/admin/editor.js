import { get, post, patch, hasPermission } from './api.js';
import { assetIcon, dialog, escapeHtml, fillDialogFields, formObject, setInlineErrors, showToast, formatDate } from './ui.js';

const staticOptions = {
    enabled: [{ value: '1', label: 'Увімкнено' }, { value: '0', label: 'Вимкнено' }],
    release_status: ['development', 'testing', 'coming_soon', 'online', 'maintenance', 'offline', 'archived'].map((value) => ({ value, label: ({ development: 'Розробка', testing: 'Тестування', coming_soon: 'Незабаром', online: 'Онлайн', maintenance: 'Техроботи', offline: 'Офлайн', archived: 'Архів' })[value] })),
    category: ['community', 'server', 'creator', 'media', 'organization', 'other'].map((value) => ({ value, label: ({ community: 'Спільнота', server: 'Сервер', creator: 'Автор контенту', media: 'Медіа', organization: 'Організація', other: 'Інше' })[value] })),
    currency: ['UAH', 'USD', 'EUR'].map((value) => ({ value, label: value })),
    availability: ['available', 'preorder', 'unavailable'].map((value) => ({ value, label: ({ available: 'Доступний', preorder: 'Передзамовлення', unavailable: 'Недоступний' })[value] })),
    product_type: ['rank', 'item', 'currency', 'subscription', 'other'].map((value) => ({ value, label: ({ rank: 'Ранг', item: 'Предмет', currency: 'Валюта', subscription: 'Підписка', other: 'Інше' })[value] })),
    fulfillment_type: ['manual', 'entitlement', 'command'].map((value) => ({ value, label: ({ manual: 'Вручну', entitlement: 'Привілей', command: 'Команда' })[value] })),
    language: ['uk', 'en', 'uk,en'].map((value) => ({ value, label: ({ uk: 'Українська', en: 'Англійська', 'uk,en': 'Українська та англійська' })[value] })),
    status: ['draft', 'published', 'archived'].map((value) => ({ value, label: ({ draft: 'Чернетка', published: 'Опубліковано', archived: 'Архів' })[value] })),
    application_status: ['pending', 'reviewing', 'approved', 'rejected', 'archived'].map((value) => ({ value, label: ({ pending: 'Очікує', reviewing: 'На розгляді', approved: 'Схвалено', rejected: 'Відхилено', archived: 'Архів' })[value] })),
};

const entityForms = {
    games: {
        title: 'Гра', createPermission: 'games.manage', editPermission: 'games.manage', endpoint: 'games',
        sections: [
            { id: 'main', label: 'Основне', fields: [
                { name: 'name', label: 'Назва', required: true }, { name: 'slug', label: 'Slug', help: 'Залиш порожнім для автоматичного slug.' }, { name: 'short_name', label: 'Коротка назва' },
                { name: 'description_uk', label: 'Опис українською', type: 'textarea', full: true }, { name: 'description_en', label: 'Опис англійською', type: 'textarea', full: true },
            ] },
            { id: 'display', label: 'Відображення', fields: [
                { name: 'icon_media_id', label: 'ID іконки', type: 'media' }, { name: 'cover_media_id', label: 'ID обкладинки', type: 'media' },
                { name: 'sort_order', label: 'Порядок сортування', type: 'number' }, { name: 'enabled', label: 'Гра активна', type: 'checkbox' },
            ] },
        ],
    },
    servers: {
        title: 'Сервер', createPermission: 'servers.create', editPermission: 'servers.edit', endpoint: 'servers', wide: true,
        sections: [
            { id: 'main', label: 'Основне', fields: [
                { name: 'game_id', label: 'Гра', type: 'select', source: 'games/options', sourceValue: 'id', sourceLabel: 'name', required: true }, { name: 'name', label: 'Назва сервера', required: true },
                { name: 'slug', label: 'Slug', help: 'Залиш порожнім для автоматичного slug.' }, { name: 'internal_name', label: 'Внутрішня назва' }, { name: 'game_mode', label: 'Режим гри' },
                { name: 'short_description_uk', label: 'Короткий опис UK', type: 'textarea', full: true }, { name: 'short_description_en', label: 'Короткий опис EN', type: 'textarea', full: true },
                { name: 'full_description_uk', label: 'Повний опис UK', type: 'textarea', full: true }, { name: 'full_description_en', label: 'Повний опис EN', type: 'textarea', full: true },
                { name: 'language', label: 'Мова', type: 'select', options: staticOptions.language }, { name: 'region', label: 'Регіон' }, { name: 'max_players', label: 'Ліміт гравців', type: 'number' },
            ] },
            { id: 'connection', label: 'Підключення', fields: [
                { name: 'host', label: 'Хост' }, { name: 'port', label: 'Ігровий порт', type: 'number' }, { name: 'query_port', label: 'Query-порт', type: 'number' },
                { name: 'connection_string', label: 'Рядок підключення', help: 'Відображається лише в адмінці.' }, { name: 'version', label: 'Версія гри' },
            ] },
            { id: 'content', label: 'Контент', fields: [
                { name: 'image_path', label: 'Шлях до основного зображення', full: true }, { name: 'icon_media_id', label: 'ID іконки', type: 'media' }, { name: 'cover_media_id', label: 'ID обкладинки', type: 'media' },
            ] },
            { id: 'monitoring', label: 'Моніторинг', readonly: true, fields: [] },
            { id: 'publish', label: 'Публікація', fields: [
                { name: 'release_status', label: 'Статус напряму', type: 'select', options: staticOptions.release_status }, { name: 'release_date', label: 'Дата запуску', type: 'date' },
                { name: 'visible', label: 'Відображати на сайті', type: 'checkbox' }, { name: 'featured', label: 'Рекомендований', type: 'checkbox' }, { name: 'sort_order', label: 'Порядок сортування', type: 'number' },
            ] },
            { id: 'seo-links', label: 'SEO / Links', notice: 'У поточному Server API немає окремих SEO-полів або набору посилань. Не додаємо вигадані поля до payload; доступні додаткові метадані нижче.', fields: [] },
            { id: 'extra', label: 'Додатково', fields: [ { name: 'metadata', label: 'Метадані (JSON)', type: 'json', full: true } ] },
        ],
    },
    partners: {
        title: 'Партнер', createPermission: 'partners.create', editPermission: 'partners.edit', endpoint: 'partners', wide: true,
        sections: [
            { id: 'main', label: 'Основне', fields: [
                { name: 'name', label: 'Назва', required: true }, { name: 'slug', label: 'Slug' }, { name: 'category', label: 'Категорія', type: 'select', options: staticOptions.category }, { name: 'tier_id', label: 'Рівень', type: 'select', source: 'partners/tiers', sourceValue: 'id', sourceLabel: 'display_name_uk', nullable: true },
                { name: 'short_description_uk', label: 'Короткий опис UK', type: 'textarea', full: true }, { name: 'short_description_en', label: 'Короткий опис EN', type: 'textarea', full: true },
                { name: 'description_uk', label: 'Опис UK', type: 'textarea', full: true }, { name: 'description_en', label: 'Опис EN', type: 'textarea', full: true },
            ] },
            { id: 'status', label: 'Статус', fields: [
                { name: 'verified', label: 'Підтверджений', type: 'checkbox' }, { name: 'featured', label: 'Рекомендований', type: 'checkbox' }, { name: 'visible', label: 'Відображати', type: 'checkbox' }, { name: 'sort_order', label: 'Порядок сортування', type: 'number' },
            ] },
            { id: 'links', label: 'Посилання', fields: [
                { name: 'website_url', label: 'Вебсайт', type: 'url' }, { name: 'discord_url', label: 'Discord', type: 'url' }, { name: 'youtube_url', label: 'YouTube', type: 'url' }, { name: 'twitch_url', label: 'Twitch', type: 'url' }, { name: 'telegram_url', label: 'Telegram', type: 'url' }, { name: 'other_url', label: 'Інше посилання', type: 'url' },
            ] },
            { id: 'media', label: 'Медіа', fields: [ { name: 'logo_media_id', label: 'ID логотипа', type: 'media' }, { name: 'cover_media_id', label: 'ID обкладинки', type: 'media' } ] },
            { id: 'stats', label: 'Статистика', fields: [ { name: 'member_count', label: 'Кількість учасників', type: 'number' }, { name: 'partnership_started_at', label: 'Початок співпраці', type: 'date' }, { name: 'partnership_ended_at', label: 'Завершення співпраці', type: 'date' } ] },
            { id: 'internal', label: 'Внутрішнє', fields: [ { name: 'internal_notes', label: 'Внутрішні нотатки', type: 'textarea', full: true } ] },
        ],
    },
    tiers: {
        title: 'Рівень партнерства', createPermission: 'partners.manage_tier', editPermission: 'partners.manage_tier', endpoint: 'partners/tiers',
        sections: [{ id: 'main', label: 'Основне', fields: [
            { name: 'name', label: 'Системна назва', required: true }, { name: 'slug', label: 'Slug' }, { name: 'display_name_uk', label: 'Назва українською', required: true }, { name: 'display_name_en', label: 'Назва англійською', required: true },
            { name: 'description', label: 'Опис', type: 'textarea', full: true }, { name: 'priority', label: 'Пріоритет', type: 'number' }, { name: 'icon_media_id', label: 'ID іконки', type: 'media' }, { name: 'enabled', label: 'Рівень активний', type: 'checkbox' },
        ] }],
    },
    products: {
        title: 'Товар', createPermission: 'products.manage', editPermission: 'products.manage', endpoint: 'store/products', wide: true,
        sections: [
            { id: 'main', label: 'Основне', fields: [
                { name: 'product_key', label: 'Ключ товару', required: true }, { name: 'name', label: 'Назва', required: true }, { name: 'name_en', label: 'Назва EN' },
                { name: 'product_type', label: 'Тип товару', type: 'select', options: staticOptions.product_type }, { name: 'type_en', label: 'Тип EN' },
                { name: 'description_uk', label: 'Опис UK', type: 'textarea', full: true }, { name: 'description_en', label: 'Опис EN', type: 'textarea', full: true },
                { name: 'category_id', label: 'Категорія', type: 'select', source: 'store/categories', sourceValue: 'id', sourceLabel: 'name', nullable: true }, { name: 'game_id', label: 'Гра', type: 'select', source: 'games/options', sourceValue: 'id', sourceLabel: 'name', nullable: true }, { name: 'server_id', label: 'ID сервера', type: 'number' },
            ] },
            { id: 'price', label: 'Ціна', fields: [
                { name: 'price', label: 'Ціна', type: 'number', required: true }, { name: 'old_price', label: 'Попередня ціна', type: 'number' }, { name: 'currency', label: 'Валюта', type: 'select', options: staticOptions.currency }, { name: 'coin_price', label: 'Ціна в K-Coins', type: 'number' },
            ] },
            { id: 'availability', label: 'Доступність', fields: [
                { name: 'is_active', label: 'Активний', type: 'checkbox' }, { name: 'featured', label: 'Рекомендований', type: 'checkbox' }, { name: 'availability', label: 'Наявність', type: 'select', options: staticOptions.availability },
                { name: 'release_date', label: 'Дата доступності', type: 'date' }, { name: 'purchase_limit', label: 'Ліміт покупок', type: 'number' }, { name: 'sort_order', label: 'Порядок сортування', type: 'number' },
            ] },
            { id: 'media', label: 'Медіа', fields: [ { name: 'image', label: 'Зображення товару', type: 'media_path', help: 'Обери файл із медіатеки; API приймає шлях до нього.' } ] },
            { id: 'fulfillment', label: 'Виконання', fields: [
                { name: 'fulfillment_type', label: 'Тип видачі', type: 'select', options: staticOptions.fulfillment_type }, { name: 'fulfillment_payload', label: 'Параметри видачі', type: 'json', full: true },
                { name: 'scope_uk', label: 'Обсяг дії UK' }, { name: 'scope_en', label: 'Обсяг дії EN' }, { name: 'duration_uk', label: 'Тривалість UK' }, { name: 'duration_en', label: 'Тривалість EN' },
                { name: 'features_uk', label: 'Переваги UK (JSON-масив)', type: 'json' }, { name: 'features_en', label: 'Переваги EN (JSON-масив)', type: 'json' },
            ] },
        ],
    },
    pages: {
        title: 'Сторінка', createPermission: 'pages.manage', editPermission: 'pages.manage', endpoint: 'pages', wide: true,
        sections: [
            { id: 'main', label: 'Основне', fields: [ { name: 'slug', label: 'Slug', required: true }, { name: 'status', label: 'Статус', type: 'select', options: staticOptions.status }, { name: 'title_uk', label: 'Заголовок UK', required: true }, { name: 'title_en', label: 'Заголовок EN' }, { name: 'description_uk', label: 'Опис UK', type: 'textarea', full: true }, { name: 'description_en', label: 'Опис EN', type: 'textarea', full: true }, { name: 'sort_order', label: 'Порядок', type: 'number' } ] },
            { id: 'content', label: 'Контент', fields: [ { name: 'content_json', label: 'Документ UK (krai/doc/v1 JSON)', type: 'json', full: true }, { name: 'content_json_en', label: 'Документ EN (krai/doc/v1 JSON)', type: 'json', full: true } ] },
            { id: 'seo', label: 'SEO', fields: [ { name: 'seo_title_uk', label: 'SEO title UK' }, { name: 'seo_title_en', label: 'SEO title EN' }, { name: 'seo_description_uk', label: 'Meta description UK', type: 'textarea' }, { name: 'seo_description_en', label: 'Meta description EN', type: 'textarea' }, { name: 'og_title_uk', label: 'OG title UK' }, { name: 'og_title_en', label: 'OG title EN' }, { name: 'og_description_uk', label: 'OG description UK', type: 'textarea' }, { name: 'og_description_en', label: 'OG description EN', type: 'textarea' }, { name: 'og_image_media_id', label: 'ID OG-зображення', type: 'media' }, { name: 'canonical_url', label: 'Canonical URL', type: 'url' }, { name: 'robots_index', label: 'Дозволити індексацію', type: 'checkbox' }, { name: 'robots_follow', label: 'Дозволити переходи', type: 'checkbox' } ] },
        ],
    },
    categories: {
        title: 'Категорія товарів', createPermission: 'products.manage', editPermission: 'products.manage', endpoint: 'store/categories',
        sections: [{ id: 'main', label: 'Основне', fields: [ { name: 'name', label: 'Назва', required: true }, { name: 'slug', label: 'Slug' }, { name: 'description', label: 'Опис', type: 'textarea', full: true }, { name: 'sort_order', label: 'Порядок', type: 'number' }, { name: 'enabled', label: 'Активна', type: 'checkbox' } ] }],
    },
    newsCategories: {
        title: 'Категорія новин', createPermission: 'news.edit', editPermission: 'news.edit', endpoint: 'news/categories',
        sections: [{ id: 'main', label: 'Основне', fields: [ { name: 'name', label: 'Назва', required: true }, { name: 'slug', label: 'Slug' }, { name: 'description', label: 'Опис', type: 'textarea', full: true }, { name: 'icon_media_id', label: 'ID іконки', type: 'media' }, { name: 'sort_order', label: 'Порядок', type: 'number' }, { name: 'enabled', label: 'Активна', type: 'checkbox' } ] }],
    },
};

function fieldMarkup(field, options = []) {
    const name = escapeHtml(field.name);
    const value = field.value ?? '';
    const type = field.type || 'text';
    const full = field.full ? ' admin-field--full' : '';
    const required = field.required ? ' required' : '';
    const label = `${escapeHtml(field.label)}${field.required ? ' <em>*</em>' : ''}`;
    const help = field.help ? `<small>${escapeHtml(field.help)}</small>` : '';
    if (type === 'checkbox') return `<label class="admin-check-field${full}"><input type="checkbox" name="${name}"${Boolean(Number(value) || value === true) ? ' checked' : ''}><span>${label}</span>${help}</label>`;
    if (type === 'media') return `<div class="admin-field${full}"><label for="field-${name}">${label}</label><div class="admin-media-field"><input id="field-${name}" name="${name}" type="number" min="1" value="${escapeHtml(value)}" placeholder="ID медіафайлу"><button class="admin-button admin-button--ghost admin-button--small" type="button" data-media-picker="${name}">Обрати</button></div>${help}</div>`;
    if (type === 'media_path') return `<div class="admin-field${full}"><label for="field-${name}">${label}</label><div class="admin-media-field"><input id="field-${name}" name="${name}" type="text" value="${escapeHtml(value)}" placeholder="Обери з медіатеки"><button class="admin-button admin-button--ghost admin-button--small" type="button" data-media-picker="${name}" data-media-picker-type="path">Обрати</button></div>${help}</div>`;
    if (type === 'select') {
        const items = field.nullable ? [{ value: '', label: 'Не вибрано' }, ...options] : options;
        return `<div class="admin-field${full}"><label for="field-${name}">${label}</label><select id="field-${name}" name="${name}"${required}><option value="">Оберіть…</option>${items.map((item) => `<option value="${escapeHtml(item.value)}"${String(item.value) === String(value) ? ' selected' : ''}>${escapeHtml(item.label)}</option>`).join('')}</select>${help}</div>`;
    }
    if (type === 'textarea' || type === 'json') {
        let formatted = value;
        if (type === 'json' && typeof value !== 'string') formatted = JSON.stringify(value ?? (field.name.includes('features') ? [] : {}), null, 2);
        return `<div class="admin-field${full}"><label for="field-${name}">${label}</label><textarea id="field-${name}" name="${name}"${type === 'json' ? ' data-json-field' : ''}${required} placeholder="${type === 'json' ? '{\n  \"schema\": \"krai/doc/v1\",\n  \"blocks\": []\n}' : ''}">${escapeHtml(formatted)}</textarea>${help}</div>`;
    }
    const htmlType = type === 'date' || type === 'datetime-local' || type === 'number' || type === 'url' ? type : 'text';
    const attrs = type === 'number' ? ' step="any"' : '';
    return `<div class="admin-field${full}"><label for="field-${name}">${label}</label><input id="field-${name}" name="${name}" type="${htmlType}" value="${escapeHtml(value)}"${attrs}${required}>${help}</div>`;
}

async function optionsFor(field) {
    if (field.options) return field.options;
    if (field.source) {
        const response = await get(field.source);
        const rows = Array.isArray(response.data) ? response.data : [];
        return rows.map((row) => ({ value: row[field.sourceValue || 'id'], label: row[field.sourceLabel || 'name'] || row.name || row.slug || String(row.id) }));
    }
    return [];
}

function assetImageUrl(media) {
    return `/${String(media.storage_path || media.filename || '').replace(/^\/+/, '')}`;
}

export async function openMediaPicker(targetInput, { allowUpload = true, storeAsPath = false } = {}) {
    if (!hasPermission('media.manage')) {
        showToast('Для вибору з медіатеки потрібен дозвіл media.manage.', 'error');
        return;
    }
    const picker = dialog({ title: 'Медіатека', description: 'Обери зображення з бібліотеки KRAI NETWORK.', wide: true, body: '<div data-picker-content></div>' });
    const content = picker.querySelector('[data-picker-content]');
    let page = 1;
    let query = '';
    const render = async () => {
        content.innerHTML = '<div class="admin-loading"><span class="admin-spinner"></span><p>Завантажуємо медіа…</p></div>';
        try {
            const response = await get('media', { q: query, page, limit: 24 });
            const rows = Array.isArray(response.data) ? response.data : [];
            const pages = Math.max(1, Number(response.meta?.pages || 1));
            content.innerHTML = `<form class="admin-list-toolbar" data-picker-search><input class="admin-input" type="search" name="q" value="${escapeHtml(query)}" placeholder="Пошук файлів…"><button class="admin-button admin-button--ghost admin-button--small" type="submit">Шукати</button>${allowUpload && hasPermission('media.upload') ? '<label class="admin-button admin-button--ghost admin-button--small">Завантажити<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-picker-upload hidden></label>' : ''}</form>${rows.length ? `<div class="admin-media-grid">${rows.map((item) => `<button type="button" class="admin-media-card" data-pick-media="${escapeHtml(item.id)}" data-pick-path="${escapeHtml(assetImageUrl(item))}" aria-label="Обрати ${escapeHtml(item.original_filename || item.filename)}"><span class="admin-media-card__preview"><img loading="lazy" src="${escapeHtml(assetImageUrl(item))}" alt="${escapeHtml(item.alt_text || item.title || '')}"></span><span class="admin-media-card__details"><strong>${escapeHtml(item.original_filename || item.filename)}</strong><small>${formatDate(item.created_at, false)} · ${escapeHtml(item.width || '—')}×${escapeHtml(item.height || '—')}</small></span></button>`).join('')}</div><div class="admin-table-meta"><span>${escapeHtml(response.meta?.total ?? rows.length)} файлів</span><div class="admin-pagination"><button type="button" data-picker-page="${page - 1}"${page <= 1 ? ' disabled' : ''}>‹</button><span>${page} / ${pages}</span><button type="button" data-picker-page="${page + 1}"${page >= pages ? ' disabled' : ''}>›</button></div></div>` : '<div class="admin-empty"><strong>У медіатеці поки немає файлів</strong><p>Завантаж файл або перевір інший запит.</p></div>'}`;
        } catch (error) {
            content.innerHTML = `<div class="admin-error"><strong>Медіатека недоступна</strong><p>${escapeHtml(error.message)}</p></div>`;
        }
    };
    content.addEventListener('submit', (event) => {
        if (!event.target.matches('[data-picker-search]')) return;
        event.preventDefault();
        query = new FormData(event.target).get('q')?.toString().trim() || '';
        page = 1;
        render();
    });
    content.addEventListener('click', (event) => {
        const select = event.target.closest('[data-pick-media]');
        if (select) { targetInput.value = storeAsPath ? select.dataset.pickPath : select.dataset.pickMedia; targetInput.dispatchEvent(new Event('change', { bubbles: true })); picker.close(); }
        const move = event.target.closest('[data-picker-page]');
        if (move && !move.disabled) { page = Number(move.dataset.pickerPage); render(); }
    });
    content.addEventListener('change', async (event) => {
        const input = event.target.closest('[data-picker-upload]');
        const file = input?.files?.[0];
        if (!file) return;
        if (file.size > 10 * 1024 * 1024) { showToast('Максимальний розмір файлу — 10 МБ.', 'error'); return; }
        const form = new FormData(); form.append('image', file);
        try {
            const response = await (await import('./api.js')).upload('media', form);
            if (response.data?.id) { targetInput.value = response.data.id; targetInput.dispatchEvent(new Event('change', { bubbles: true })); picker.close(); showToast('Зображення завантажено.', 'success'); }
        } catch (error) { showToast(error.message, 'error'); }
    });
    await render();
}

export async function openEntityEditor({ entity, id = null, onSaved = () => {}, initialData = null } = {}) {
    const config = entityForms[entity];
    if (!config) return;
    const permission = id ? config.editPermission : config.createPermission;
    if (!hasPermission(permission)) { showToast('У тебе немає дозволу на цю дію.', 'error'); return; }
    let data = initialData || {};
    if (id && !initialData) {
        try { data = (await get(`${config.endpoint}/${encodeURIComponent(id)}`)).data || {}; }
        catch (error) { showToast(error.message, 'error'); return; }
    }
    const sectionsWithOptions = await Promise.all(config.sections.map(async (section) => ({
        ...section,
        fields: await Promise.all(section.fields.filter((field) => !(entity === 'pages' && data.is_system && section.id === 'content')).map(async (field) => ({ ...field, options: field.type === 'select' ? await optionsFor(field).catch(() => []) : [] }))),
        notice: entity === 'pages' && data.is_system && section.id === 'content' ? 'Вміст системної сторінки недоступний для редагування через API. Тут можна змінювати лише дозволені метадані та SEO-поля.' : section.notice,
    })));
    const tabs = sectionsWithOptions.map((section, index) => `<button class="admin-editor-tab${index === 0 ? ' is-active' : ''}" type="button" data-tab-target="${escapeHtml(section.id)}">${escapeHtml(section.label)}</button>`).join('');
    const sections = sectionsWithOptions.map((section, index) => {
        if (section.readonly && entity === 'servers') {
            const live = data;
            return `<section class="admin-editor-section${index === 0 ? ' is-active' : ''}" data-editor-section="${escapeHtml(section.id)}"><div class="admin-user-profile"><div><small>Статус мережі</small><strong>${escapeHtml(live.online ? 'Онлайн' : 'Немає live-даних')}</strong></div><div><small>Гравці</small><strong>${escapeHtml(live.current_players ?? '—')} / ${escapeHtml(live.monitor_max ?? live.max_players ?? '—')}</strong></div><div><small>Ping</small><strong>${escapeHtml(live.ping == null ? '—' : `${live.ping} мс`)}</strong></div><div><small>Карта</small><strong>${escapeHtml(live.current_map ?? '—')}</strong></div><div><small>Останній запит</small><strong>${escapeHtml(formatDate(live.queried_at))}</strong></div><div><small>Останній онлайн</small><strong>${escapeHtml(formatDate(live.last_online_at))}</strong></div><div><small>Остання помилка</small><strong>${escapeHtml(live.last_error ?? 'Немає')}</strong></div></div><p class="admin-form-note">Live-стан надається read-only endpoint’ом моніторингу.</p></section>`;
        }
        return `<section class="admin-editor-section${index === 0 ? ' is-active' : ''}" data-editor-section="${escapeHtml(section.id)}">${section.notice ? `<div class="admin-help-note">${assetIcon('info')}<span>${escapeHtml(section.notice)}</span></div>` : ''}${section.fields.length ? `<div class="admin-form-grid">${section.fields.map((field) => fieldMarkup({ ...field, value: data[field.name] })).join('')}</div>` : ''}</section>`;
    }).join('');
    const formId = `entity-form-${Math.random().toString(36).slice(2, 9)}`;
    const submitText = id ? 'Зберегти зміни' : 'Створити';
    const modal = dialog({
        title: `${id ? 'Редагування' : 'Створення'}: ${config.title.toLocaleLowerCase('uk-UA')}`,
        description: id ? `ID ${id} · Зміни зберігаються через API KRAI NETWORK.` : 'Заповни потрібні поля; backend перевірить значення перед збереженням.',
        wide: config.wide,
        body: `<div class="admin-editor-tabs" role="tablist">${tabs}</div><form id="${formId}" novalidate><div class="admin-form-note" data-form-note></div>${sections}</form>`,
        footer: `<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Скасувати</button><button type="submit" form="${formId}" class="admin-button admin-button--primary" data-form-submit>${submitText}</button>`,
    });
    const form = modal.querySelector(`#${formId}`);
    let dirty = false;
    let saving = false;
    modal.querySelectorAll('[data-tab-target]').forEach((tab) => tab.addEventListener('click', () => {
        modal.querySelectorAll('[data-tab-target]').forEach((item) => item.classList.toggle('is-active', item === tab));
        modal.querySelectorAll('[data-editor-section]').forEach((section) => section.classList.toggle('is-active', section.dataset.editorSection === tab.dataset.tabTarget));
    }));
    modal.addEventListener('click', (event) => {
        const picker = event.target.closest('[data-media-picker]');
        if (!picker) return;
        const input = form.elements.namedItem(picker.dataset.mediaPicker);
        if (input && !(input instanceof RadioNodeList)) openMediaPicker(input, { storeAsPath: picker.dataset.mediaPickerType === 'path' });
    });
    fillDialogFields(form, data);
    const saveButton = modal.querySelector('[data-form-submit]');
    const setDirty = () => { if (saving) return; dirty = true; modal.querySelector('[data-form-note]').textContent = 'Є незбережені зміни.'; if (saveButton) saveButton.textContent = `${submitText} •`; };
    form.addEventListener('input', setDirty);
    form.addEventListener('change', setDirty);
    modal.addEventListener('click', async (event) => {
        if (!event.target.closest('[data-dialog-close]') || !dirty || saving) return;
        event.preventDefault(); event.stopImmediatePropagation();
        if (await (await import('./ui.js')).confirmDialog({ title: 'Відкинути незбережені зміни?', message: 'Зміни в цій формі ще не надіслані до API.', confirmLabel: 'Відкинути' })) { dirty = false; modal.close(); }
    }, true);
    modal.addEventListener('cancel', async (event) => {
        if (!dirty || saving) return;
        event.preventDefault();
        if (await (await import('./ui.js')).confirmDialog({ title: 'Відкинути незбережені зміни?', message: 'Зміни в цій формі ще не надіслані до API.', confirmLabel: 'Відкинути' })) { dirty = false; modal.close(); }
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const submit = modal.querySelector('[data-form-submit]');
        saving = true;
        submit.disabled = true;
        submit.textContent = 'Зберігаємо…';
        try {
            const body = formObject(form);
            const response = id
                ? await patch(`${config.endpoint}/${encodeURIComponent(id)}`, body)
                : await post(config.endpoint, body);
            const saved = response.data || {};
            dirty = false;
            showToast(id ? 'Зміни збережено.' : 'Запис створено.', 'success');
            modal.close();
            await onSaved(saved);
        } catch (error) {
            saving = false;
            setInlineErrors(form, error.fields || []);
            showToast(error.message || 'Не вдалося зберегти дані.', 'error');
            submit.disabled = false;
            submit.textContent = submitText;
        }
    });
}

export function getEntityForm(entity) { return entityForms[entity] || null; }

export async function openApplicationReview(id, { onSaved = () => {} } = {}) {
    if (!hasPermission('partners.applications')) { showToast('У тебе немає дозволу на заявки партнерів.', 'error'); return; }
    let item;
    try { item = (await get(`partner-applications/${encodeURIComponent(id)}`)).data || {}; }
    catch (error) { showToast(error.message, 'error'); return; }
    const formId = `application-form-${id}`;
    const statusOptions = staticOptions.application_status.map((option) => `<option value="${escapeHtml(option.value)}"${item.status === option.value ? ' selected' : ''}>${escapeHtml(option.label)}</option>`).join('');
    const modal = dialog({
        title: `Заявка · ${item.project_name || item.name || `#${id}`}`,
        description: `Надійшла ${formatDate(item.created_at)} · ${item.applicant_username ? `від ${item.applicant_username}` : 'контактний запит'}`,
        wide: true,
        body: `<div class="admin-user-profile"><div><small>Проєкт</small><strong>${escapeHtml(item.project_name || '—')}</strong></div><div><small>Контакт</small><strong>${escapeHtml(item.contact || '—')}</strong></div><div><small>Аудиторія</small><strong>${escapeHtml(item.audience_size || '—')}</strong></div><div><small>Заявник</small><strong>${escapeHtml(item.name || item.applicant_username || '—')}</strong></div><div><small>Призначений адміністратор</small><strong>${escapeHtml(item.assigned_admin_username || item.assigned_admin_id || 'Не призначено')}</strong></div><div><small>Посилання</small><strong>${escapeHtml(item.links || '—')}</strong></div></div><section class="admin-panel"><header class="admin-panel__header"><h3>Опис спільноти / проєкту</h3></header><div class="admin-panel__body"><p class="admin-modal-copy">${escapeHtml(item.description || 'Опис не додано.')}</p></div></section><form id="${formId}" class="admin-form-grid" style="margin-top:12px"><div class="admin-field"><label for="application-status">Статус</label><select id="application-status" name="status">${statusOptions}</select></div><div class="admin-field"><label for="application-admin">ID відповідального</label><input id="application-admin" name="assigned_admin_id" type="number" min="1" value="${escapeHtml(item.assigned_admin_id || '')}"><small>API не надає окремий список адміністраторів для вибору.</small></div><div class="admin-field admin-field--full"><label for="application-note">Внутрішній коментар</label><textarea id="application-note" name="internal_comment">${escapeHtml(item.internal_comment || '')}</textarea></div></form>`,
        footer: `<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Закрити</button><button type="submit" form="${formId}" class="admin-button admin-button--primary">Зберегти рішення</button>`,
    });
    modal.querySelector(`#${formId}`).addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = modal.querySelector('[type="submit"]');
        submit.disabled = true;
        const formData = new FormData(event.currentTarget);
        const body = Object.fromEntries(formData.entries());
        if (!body.assigned_admin_id) body.assigned_admin_id = null; else body.assigned_admin_id = Number(body.assigned_admin_id);
        try {
            await (await import('./api.js')).patch(`partner-applications/${encodeURIComponent(id)}`, body);
            showToast('Заявку оновлено.', 'success'); modal.close(); await onSaved();
        } catch (error) { showToast(error.message, 'error'); submit.disabled = false; }
    });
}

export async function openTierEditor({ id = null, onSaved = () => {} } = {}) {
    return openEntityEditor({ entity: 'tiers', id, onSaved });
}

export async function openCategoryEditor({ type = 'categories', id = null, onSaved = () => {} } = {}) {
    return openEntityEditor({ entity: type, id, onSaved });
}
