import { get, post, patch, hasPermission } from './api.js';
import { assetIcon, confirmDialog, dialog, escapeHtml, formatDate, showToast } from './ui.js';
import { openMediaPicker } from './editor.js';

const blockTypes = [
    ['paragraph', 'Текст'], ['heading', 'Заголовок'], ['image', 'Зображення'], ['gallery', 'Галерея'], ['video', 'Відео'], ['quote', 'Цитата'],
    ['unordered_list', 'Маркований список'], ['ordered_list', 'Нумерований список'], ['divider', 'Роздільник'], ['callout', 'Виразний блок'], ['code', 'Код'], ['button', 'Кнопка'], ['table', 'Таблиця'], ['caption', 'Підпис'],
];

const blockLabels = Object.fromEntries(blockTypes);
const newBlock = (type = 'paragraph') => {
    const base = { type };
    if (type === 'heading') return { ...base, level: 2, text: '' };
    if (type === 'image') return { ...base, src: '', alt: '', caption: '' };
    if (type === 'gallery') return { ...base, items: [] };
    if (type === 'video') return { ...base, url: '', title: '' };
    if (type === 'quote') return { ...base, text: '', cite: '' };
    if (type === 'unordered_list' || type === 'ordered_list') return { ...base, items: [''] };
    if (type === 'callout') return { ...base, variant: 'info', title: '', text: '' };
    if (type === 'code') return { ...base, language: '', code: '' };
    if (type === 'button') return { ...base, label: '', url: '', style: 'primary' };
    if (type === 'table') return { ...base, header: [''], rows: [['']] };
    if (type === 'caption') return { ...base, text: '' };
    if (type === 'divider') return base;
    return { ...base, text: '' };
};

function normalizeDocument(value) {
    if (value && typeof value === 'object' && value.schema === 'krai/doc/v1' && Array.isArray(value.blocks)) return structuredClone(value.blocks);
    if (typeof value === 'string' && value.trim()) {
        try {
            const parsed = JSON.parse(value);
            if (parsed?.schema === 'krai/doc/v1' && Array.isArray(parsed.blocks)) return parsed.blocks;
        } catch { /* Legacy plain text becomes paragraphs below. */ }
        return value.split(/\r?\n\s*\r?\n/).filter(Boolean).map((text) => ({ type: 'paragraph', text }));
    }
    return [newBlock('paragraph')];
}

const textArea = (index, key, value, label = '') => `<label class="admin-field"><span>${escapeHtml(label || key)}</span><textarea data-block-field="${escapeHtml(key)}" data-block-index="${index}">${escapeHtml(value ?? '')}</textarea></label>`;
const input = (index, key, value, label = '', type = 'text') => `<label class="admin-field"><span>${escapeHtml(label || key)}</span><input type="${type}" data-block-field="${escapeHtml(key)}" data-block-index="${index}" value="${escapeHtml(value ?? '')}"></label>`;
const mediaInput = (index, key, value, label = '') => `<label class="admin-field"><span>${escapeHtml(label || key)}</span><div class="admin-media-field"><input type="text" data-block-field="${escapeHtml(key)}" data-block-index="${index}" value="${escapeHtml(value ?? '')}"><button class="admin-button admin-button--ghost admin-button--small" type="button" data-block-media="${index}">Медіатека</button></div></label>`;
const select = (index, key, value, options, label = '') => `<label class="admin-field"><span>${escapeHtml(label || key)}</span><select data-block-field="${escapeHtml(key)}" data-block-index="${index}">${options.map(([option, title]) => `<option value="${escapeHtml(option)}"${String(value) === String(option) ? ' selected' : ''}>${escapeHtml(title)}</option>`).join('')}</select></label>`;

function inlineToolbar(index) {
    return `<div class="admin-inline-toolbar" aria-label="Форматування тексту"><button type="button" data-inline="bold" data-inline-index="${index}" aria-label="Жирний"><strong>B</strong></button><button type="button" data-inline="italic" data-inline-index="${index}" aria-label="Курсив"><em>I</em></button><button type="button" data-inline="underline" data-inline-index="${index}" aria-label="Підкреслення"><u>U</u></button><button type="button" data-inline="strike" data-inline-index="${index}" aria-label="Закреслення"><s>S</s></button><button type="button" data-inline="link" data-inline-index="${index}" aria-label="Посилання">↗</button></div>`;
}

function blockFields(block, index) {
    const type = block.type;
    if (type === 'divider') return '<p class="admin-form-note">Горизонтальний роздільник між секціями.</p>';
    if (type === 'paragraph' || type === 'caption') return `${inlineToolbar(index)}${textArea(index, 'text', block.text, type === 'caption' ? 'Підпис' : 'Текст')}`;
    if (type === 'heading') return `${select(index, 'level', block.level || 2, [[2, 'H2'], [3, 'H3'], [4, 'H4']], 'Рівень заголовка')}${textArea(index, 'text', block.text, 'Заголовок')}`;
    if (type === 'image') return `${mediaInput(index, 'src', block.src, 'Зображення')}${input(index, 'alt', block.alt, 'Alt-текст')}${input(index, 'caption', block.caption, 'Підпис')}`;
    if (type === 'gallery') return textArea(index, 'items_json', JSON.stringify(block.items || [], null, 2), 'Елементи галереї (JSON-масив: src, alt)');
    if (type === 'video') return `${input(index, 'url', block.url, 'Посилання на відео', 'url')}${input(index, 'title', block.title, 'Назва відео')}`;
    if (type === 'quote') return `${textArea(index, 'text', block.text, 'Цитата')}${input(index, 'cite', block.cite, 'Автор / джерело')}`;
    if (type === 'unordered_list' || type === 'ordered_list') return textArea(index, 'items_text', (block.items || []).join('\n'), 'Один пункт на рядок');
    if (type === 'callout') return `${select(index, 'variant', block.variant || 'info', [['info', 'Інформація'], ['warning', 'Попередження'], ['danger', 'Критично'], ['success', 'Успіх']], 'Стиль')}${input(index, 'title', block.title, 'Заголовок')}${textArea(index, 'text', block.text, 'Текст')}`;
    if (type === 'code') return `${input(index, 'language', block.language, 'Мова коду')}${textArea(index, 'code', block.code, 'Код')}`;
    if (type === 'button') return `${input(index, 'label', block.label, 'Текст кнопки')}${input(index, 'url', block.url, 'URL', 'url')}${select(index, 'style', block.style || 'primary', [['primary', 'Основна'], ['ghost', 'Контурна']], 'Стиль')}`;
    if (type === 'table') return `${textArea(index, 'header_json', JSON.stringify(block.header || [], null, 2), 'Заголовки колонок (JSON-масив)')}${textArea(index, 'rows_json', JSON.stringify(block.rows || [], null, 2), 'Рядки (двовимірний JSON-масив)')}`;
    return textArea(index, 'text', block.text || '', 'Текст');
}

function blockCard(block, index) {
    return `<article class="admin-block" draggable="true" data-block-card="${index}"><span class="admin-block__grab" title="Перетягни, щоб змінити порядок" aria-hidden="true">⠿</span><div class="admin-block__content"><div class="admin-block__type"><strong>${escapeHtml(blockLabels[block.type] || block.type)}</strong>${select(index, 'type', block.type, blockTypes, 'Тип блоку')}</div>${blockFields(block, index)}</div><div class="admin-block__actions"><button class="admin-icon-button" type="button" data-remove-block="${index}" aria-label="Видалити блок">${assetIcon('trash')}</button></div></article><button class="admin-button admin-button--ghost admin-button--small" type="button" data-add-after="${index}">＋ Додати блок тут</button>`;
}

function documentEditor(locale, blocks) {
    return `<div class="admin-block-list" data-block-list="${locale}">${blocks.map((block, index) => blockCard(block, index)).join('')}</div><div class="admin-block-toolbar"><select class="admin-select" data-add-type="${locale}" aria-label="Тип нового блоку">${blockTypes.map(([value, label]) => `<option value="${value}">${label}</option>`).join('')}</select><button class="admin-button admin-button--ghost admin-button--small" type="button" data-add-block="${locale}">＋ Додати блок</button></div>`;
}

function value(form, name) { return form.elements.namedItem(name)?.value ?? ''; }
function checked(form, name) { return Boolean(form.elements.namedItem(name)?.checked); }
function parseJsonField(text, fallback, onError) {
    if (!String(text || '').trim()) return fallback;
    try { return JSON.parse(text); } catch { onError(); return fallback; }
}

function serializeBlocks(list, locale, titleRef) {
    const cards = Array.from(list.querySelectorAll('[data-block-card]'));
    const blocks = cards.map((card) => {
        const field = (key) => card.querySelector(`[data-block-field="${key}"]`)?.value ?? '';
        const type = field('type');
        if (type === 'divider') return { type };
        if (type === 'heading') return { type, level: Number(field('level') || 2), text: field('text') };
        if (type === 'image') return { type, src: field('src'), alt: field('alt'), caption: field('caption') };
        if (type === 'gallery') return { type, items: parseJsonField(field('items_json'), [], () => { titleRef.textContent = 'Помилка JSON у галереї'; }) };
        if (type === 'video') return { type, url: field('url'), title: field('title') };
        if (type === 'quote') return { type, text: field('text'), cite: field('cite') };
        if (type === 'unordered_list' || type === 'ordered_list') return { type, items: field('items_text').split(/\r?\n/).map((text) => text.trim()).filter(Boolean) };
        if (type === 'callout') return { type, variant: field('variant') || 'info', title: field('title'), text: field('text') };
        if (type === 'code') return { type, language: field('language'), code: field('code') };
        if (type === 'button') return { type, label: field('label'), url: field('url'), style: field('style') || 'primary' };
        if (type === 'table') return { type, header: parseJsonField(field('header_json'), [], () => { titleRef.textContent = 'Помилка JSON у таблиці'; }), rows: parseJsonField(field('rows_json'), [], () => { titleRef.textContent = 'Помилка JSON у таблиці'; }) };
        return { type, text: field('text') };
    });
    return { schema: 'krai/doc/v1', blocks };
}

function makePayload(form, blockLists, stateLabel) {
    const error = { message: '' };
    const read = (name) => value(form, name).trim();
    const uk = serializeBlocks(blockLists.uk, 'uk', stateLabel);
    const en = serializeBlocks(blockLists.en, 'en', stateLabel);
    if (String(stateLabel.textContent).startsWith('Помилка JSON')) error.message = String(stateLabel.textContent);
    const tags = read('tags').split(',').map((tag) => tag.trim()).filter(Boolean);
    const payload = {
        slug: read('slug') || undefined,
        title_uk: read('title_uk'), title_en: read('title_en') || null,
        subtitle_uk: read('subtitle_uk') || null, subtitle_en: read('subtitle_en') || null,
        excerpt_uk: read('excerpt_uk') || null, excerpt_en: read('excerpt_en') || null,
        content_json: uk, content_json_en: en,
        category_id: read('category_id') ? Number(read('category_id')) : null,
        category: read('category_legacy') || undefined,
        cover_path: read('cover_path') || null,
        cover_media_id: read('cover_media_id') ? Number(read('cover_media_id')) : null,
        author_name: read('author_name') || null,
        featured: checked(form, 'featured'), pinned: checked(form, 'pinned'),
        seo_title_uk: read('seo_title_uk') || null, seo_title_en: read('seo_title_en') || null,
        seo_description_uk: read('seo_description_uk') || null, seo_description_en: read('seo_description_en') || null,
        og_title_uk: read('og_title_uk') || null, og_title_en: read('og_title_en') || null,
        og_description_uk: read('og_description_uk') || null, og_description_en: read('og_description_en') || null,
        og_image_media_id: read('og_image_media_id') ? Number(read('og_image_media_id')) : null,
        canonical_url: read('canonical_url') || null,
        robots_index: checked(form, 'robots_index'), robots_follow: checked(form, 'robots_follow'),
        tags,
    };
    return { payload, error };
}

function drawerField(name, label, val = '', type = 'text', full = false, extra = '') {
    const safe = escapeHtml(val ?? '');
    if (type === 'checkbox') return `<label class="admin-toggle-row"><span>${escapeHtml(label)}</span><span class="admin-toggle"><input type="checkbox" name="${name}"${val ? ' checked' : ''}><span></span></span></label>`;
    return `<label class="admin-field${full ? ' admin-field--full' : ''}"><span>${escapeHtml(label)}</span>${type === 'textarea' ? `<textarea name="${name}" ${extra}>${safe}</textarea>` : `<input type="${type}" name="${name}" value="${safe}" ${extra}>`}</label>`;
}

export async function mountNewsEditor(root, { id = null, onReturn = () => {}, setRoute = () => {} } = {}) {
    root._newsEditorController?.abort();
    const listenerController = new AbortController();
    root._newsEditorController = listenerController;
    const canCreate = hasPermission('news.create');
    const canEdit = hasPermission('news.edit');
    if (id && !canEdit) { root.innerHTML = '<div class="admin-error"><strong>Немає доступу</strong><p>Для редагування новини потрібен дозвіл news.edit.</p></div>'; return; }
    if (!id && !canCreate) { root.innerHTML = '<div class="admin-error"><strong>Немає доступу</strong><p>Для створення новини потрібен дозвіл news.create.</p></div>'; return; }
    root.innerHTML = '<div class="admin-loading"><span class="admin-spinner"></span><p>Відкриваємо редактор новини…</p></div>';
    let data = {};
    let categories = [];
    try {
        const requests = [get('news/categories')];
        if (id) requests.push(get(`news/${encodeURIComponent(id)}`));
        const results = await Promise.all(requests);
        categories = Array.isArray(results[0].data) ? results[0].data : [];
        data = id ? (results[1].data || {}) : {};
    } catch (error) {
        root.innerHTML = `<div class="admin-error">${assetIcon('warning-circle')}<strong>Не вдалося відкрити новину</strong><p>${escapeHtml(error.message)}</p><button class="admin-button admin-button--ghost" data-news-back>До списку</button></div>`;
        root.querySelector('[data-news-back]')?.addEventListener('click', onReturn);
        return;
    }

    const status = data.status || 'draft';
    const blocksUk = normalizeDocument(data.content_json ?? data.body_uk);
    const blocksEn = normalizeDocument(data.content_json_en ?? data.body_en);
    const previewHref = data.slug ? `/news/${encodeURIComponent(data.slug)}?preview=1` : '';
    const categoryOptions = categories.map((category) => `<option value="${escapeHtml(category.id)}"${String(data.category_id || '') === String(category.id) ? ' selected' : ''}>${escapeHtml(category.name)}</option>`).join('');
    const languageBadges = `<span class="admin-status admin-status--published">UK · основна</span>${data.has_en_translation ? '<span class="admin-status admin-status--draft">EN · переклад є</span>' : '<span class="admin-status admin-status--unknown">EN · відсутній</span>'}`;
    root.innerHTML = `
      ${`<header class="admin-page-heading"><div class="admin-page-heading__copy"><span class="admin-kicker"><i></i> CMS / НОВИНИ</span><h1>${id ? 'Редактор новини' : 'Нова новина'}</h1><p>${id ? `#${escapeHtml(id)} · ${escapeHtml(data.slug || 'Slug ще не задано')} · ` : ''}${assetIcon('clock')} <span class="admin-save-state" data-save-state data-state="saved">${id ? `Збережено ${escapeHtml(formatDate(data.updated_at))}` : 'Новий матеріал · ще не створений'}</span></p></div><div class="admin-heading-actions"><button class="admin-button admin-button--ghost" type="button" data-news-back>${assetIcon('arrow-left')} До новин</button>${previewHref ? `<a class="admin-button admin-button--ghost" data-news-preview href="${previewHref}" target="_blank" rel="noopener">${assetIcon('eye')} Попередній перегляд</a>` : ''}${id ? `<button class="admin-button admin-button--ghost" type="button" data-news-history>Історія</button>` : ''}<button class="admin-button admin-button--primary" type="button" data-save-news>${assetIcon('check-circle')} Зберегти</button></div></header>`}
      <div class="admin-news-layout"><div class="admin-news-main">
        <section class="admin-panel"><div class="admin-panel__body"><div class="admin-news-lang-tabs" role="tablist"><button type="button" class="is-active" data-language-tab="uk">Українська</button><button type="button" data-language-tab="en">Англійська <span>${data.has_en_translation ? '✓' : '·'}</span></button><span class="admin-save-state" data-save-state data-state="saved">${id ? 'Збережено' : 'Чернетка в редакторі'}</span></div>
          <div class="admin-language-pane is-active" data-language-pane="uk">${drawerField('title_uk', 'Заголовок', data.title_uk || '', 'text', true, 'required maxlength="220" class="admin-news-title-input"')}${drawerField('subtitle_uk', 'Підзаголовок', data.subtitle_uk || '', 'text', true)}${drawerField('excerpt_uk', 'Короткий опис', data.excerpt_uk || '', 'textarea', true)}${documentEditor('uk', blocksUk)}</div>
          <div class="admin-language-pane" data-language-pane="en" hidden>${drawerField('title_en', 'Заголовок EN', data.title_en || '', 'text', true, 'maxlength="220" class="admin-news-title-input"')}${drawerField('subtitle_en', 'Підзаголовок EN', data.subtitle_en || '', 'text', true)}${drawerField('excerpt_en', 'Короткий опис EN', data.excerpt_en || '', 'textarea', true)}${documentEditor('en', blocksEn)}</div>
        </div></section>
      </div><aside class="admin-news-side">
        <section class="admin-panel"><header class="admin-panel__header"><h2>Публікація</h2>${`<span>${assetIcon('newspaper')}${escapeHtml(({ draft: 'Чернетка', review: 'Перевірка', scheduled: 'Заплановано', published: 'Опубліковано', archived: 'Архів' })[status] || status)}</span>`}</header><div class="admin-panel__body"><label class="admin-field"><span>Slug</span><input name="slug" form="news-meta-form" value="${escapeHtml(data.slug || '')}" placeholder="автоматично" maxlength="160"></label><label class="admin-field"><span>Категорія</span><select name="category_id" form="news-meta-form"><option value="">Без категорії</option>${categoryOptions}</select></label><label class="admin-field"><span>Теги через кому</span><input name="tags" form="news-meta-form" value="${escapeHtml((data.tags || []).join(', '))}" placeholder="оновлення, сервер"></label><label class="admin-field"><span>Автор</span><input name="author_name" form="news-meta-form" value="${escapeHtml(data.author_name || '')}"></label><label class="admin-field"><span>Обкладинка · шлях</span><input name="cover_path" form="news-meta-form" value="${escapeHtml(data.cover_path || '')}" placeholder="/assets/…"></label><label class="admin-field"><span>ID обкладинки у медіатеці</span><div class="admin-media-field"><input name="cover_media_id" form="news-meta-form" type="number" min="1" value="${escapeHtml(data.cover_media_id || '')}"><button class="admin-button admin-button--ghost admin-button--small" type="button" data-news-media="cover_media_id">Обрати</button></div></label><div class="admin-toggle-row"><span>Рекомендована новина</span><label class="admin-toggle"><input name="featured" form="news-meta-form" type="checkbox"${data.featured ? ' checked' : ''}><span></span></label></div><div class="admin-toggle-row"><span>Закріплена</span><label class="admin-toggle"><input name="pinned" form="news-meta-form" type="checkbox"${data.pinned ? ' checked' : ''}><span></span></label></div>${id ? `<div class="admin-form-note">Статус зараз: ${escapeHtml(({ draft: 'Чернетка', review: 'На перевірці', scheduled: 'Запланована', published: 'Опублікована', archived: 'Архів' })[status] || status)}</div>` : '<div class="admin-form-note">Матеріал буде створено як чернетку.</div>'}</div></section>
        <section class="admin-panel"><header class="admin-panel__header"><h2>Дії</h2></header><div class="admin-panel__body"><button class="admin-button admin-button--primary" type="button" data-news-publish ${id ? '' : 'disabled'}>${assetIcon('paper-plane-tilt')} Опублікувати зараз</button><label class="admin-field"><span>Дата й час публікації</span><input type="datetime-local" data-news-schedule value="${escapeHtml(data.scheduled_at ? String(data.scheduled_at).replace(' ', 'T').slice(0, 16) : '')}"></label><button class="admin-button" type="button" data-news-schedule-button ${id ? '' : 'disabled'}>Запланувати</button>${id ? `<button class="admin-button admin-button--ghost" type="button" data-news-unpublish ${status === 'published' || status === 'scheduled' ? '' : 'disabled'}>Зняти з публікації</button><button class="admin-button admin-button--danger" type="button" data-news-archive>${status === 'archived' ? 'Відновити з архіву' : 'В архів'}</button>` : ''}<p class="admin-form-note">Час публікації вказуй за Києвом (Europe/Kyiv).</p></div></section>
        <section class="admin-panel"><header class="admin-panel__header"><h2>SEO та посилання</h2></header><div class="admin-panel__body"><form id="news-meta-form">${drawerField('seo_title_uk', 'SEO title UK', data.seo_title_uk || '')}${drawerField('seo_title_en', 'SEO title EN', data.seo_title_en || '')}${drawerField('seo_description_uk', 'Meta description UK', data.seo_description_uk || '', 'textarea')}${drawerField('seo_description_en', 'Meta description EN', data.seo_description_en || '', 'textarea')}${drawerField('og_title_uk', 'OG title UK', data.og_title_uk || '')}${drawerField('og_title_en', 'OG title EN', data.og_title_en || '')}${drawerField('og_description_uk', 'OG description UK', data.og_description_uk || '', 'textarea')}${drawerField('og_description_en', 'OG description EN', data.og_description_en || '', 'textarea')}${drawerField('og_image_media_id', 'ID OG-зображення', data.og_image_media_id || '', 'number')}${drawerField('canonical_url', 'Canonical URL', data.canonical_url || '', 'url')}${drawerField('robots_index', 'Дозволити індексацію', data.robots_index ?? true, 'checkbox')}${drawerField('robots_follow', 'Дозволити переходи', data.robots_follow ?? true, 'checkbox')}</form><div class="admin-seo-preview"><strong data-seo-title>${escapeHtml(data.seo_title_uk || data.title_uk || 'Попередній перегляд заголовка')}</strong><small data-seo-url>krai.network/news/${escapeHtml(data.slug || 'slug')}</small><p data-seo-description>${escapeHtml(data.seo_description_uk || data.excerpt_uk || 'Опис сторінки з’явиться тут.')}</p></div><p class="admin-form-note">SEO-поля новини зберігаються тим самим news.edit API, окремого SEO endpoint у контракті немає.</p></div></section>
        <section class="admin-panel"><header class="admin-panel__header"><h2>Мови</h2></header><div class="admin-panel__body"><div class="admin-heading-actions">${languageBadges}</div><p class="admin-form-note">Контракт віддає лише наявність EN-перекладу, не окремий статус публікації перекладу.</p></div></section>
      </aside></div>`;

    const blockLists = { uk: root.querySelector('[data-block-list="uk"]'), en: root.querySelector('[data-block-list="en"]') };
    const ogImage = root.querySelector('[name="og_image_media_id"]');
    if (ogImage) {
        const pickerButton = document.createElement('button'); pickerButton.type = 'button'; pickerButton.className = 'admin-button admin-button--ghost admin-button--small'; pickerButton.dataset.newsMedia = 'og_image_media_id'; pickerButton.textContent = 'Обрати в медіатеці';
        ogImage.closest('.admin-field')?.append(pickerButton);
    }
    let articleId = id ? Number(id) : null;
    let currentStatus = status;
    let saveTimer = null;
    let dirty = false;
    let contentDirty = false;
    let metadataDirty = false;
    let saving = false;
    const saveStateNodes = [...root.querySelectorAll('[data-save-state]')];
    const setSaveState = (label, state = 'saved') => saveStateNodes.forEach((node) => { node.textContent = label; node.dataset.state = state; });
    const syncBlockModel = () => {
        ['uk', 'en'].forEach((locale) => {
            const list = blockLists[locale];
            const newBlocks = [...list.querySelectorAll('[data-block-card]')].map((card) => {
                const type = card.querySelector('[data-block-field="type"]')?.value || 'paragraph';
                const get = (field) => card.querySelector(`[data-block-field="${field}"]`)?.value || '';
                if (type === 'divider') return { type };
                if (type === 'heading') return { type, level: Number(get('level') || 2), text: get('text') };
                if (type === 'image') return { type, src: get('src'), alt: get('alt'), caption: get('caption') };
                if (type === 'gallery') return { type, items: parseJsonField(get('items_json'), [], () => {}) };
                if (type === 'video') return { type, url: get('url'), title: get('title') };
                if (type === 'quote') return { type, text: get('text'), cite: get('cite') };
                if (type === 'unordered_list' || type === 'ordered_list') return { type, items: get('items_text').split(/\r?\n/).map((item) => item.trim()).filter(Boolean) };
                if (type === 'callout') return { type, variant: get('variant') || 'info', title: get('title'), text: get('text') };
                if (type === 'code') return { type, language: get('language'), code: get('code') };
                if (type === 'button') return { type, label: get('label'), url: get('url'), style: get('style') || 'primary' };
                if (type === 'table') return { type, header: parseJsonField(get('header_json'), [], () => {}), rows: parseJsonField(get('rows_json'), [], () => {}) };
                return { type, text: get('text') };
            });
            list.dataset.document = JSON.stringify({ schema: 'krai/doc/v1', blocks: newBlocks });
        });
    };
    const payloadFromUi = () => {
        syncBlockModel();
        const form = root.querySelector('#news-meta-form');
        const get = (name) => root.querySelector(`[name="${name}"]`);
        const tags = (get('tags')?.value || '').split(',').map((item) => item.trim()).filter(Boolean);
        return {
            slug: get('slug')?.value.trim() || undefined,
            title_uk: root.querySelector('[data-language-pane="uk"] [name="title_uk"]')?.value.trim() || '',
            title_en: root.querySelector('[data-language-pane="en"] [name="title_en"]')?.value.trim() || null,
            subtitle_uk: root.querySelector('[data-language-pane="uk"] [name="subtitle_uk"]')?.value || null,
            subtitle_en: root.querySelector('[data-language-pane="en"] [name="subtitle_en"]')?.value || null,
            excerpt_uk: root.querySelector('[data-language-pane="uk"] [name="excerpt_uk"]')?.value || null,
            excerpt_en: root.querySelector('[data-language-pane="en"] [name="excerpt_en"]')?.value || null,
            content_json: JSON.parse(blockLists.uk.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}'),
            content_json_en: JSON.parse(blockLists.en.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}'),
            category_id: get('category_id')?.value ? Number(get('category_id').value) : null,
            cover_path: get('cover_path')?.value || null,
            cover_media_id: get('cover_media_id')?.value ? Number(get('cover_media_id').value) : null,
            author_name: get('author_name')?.value || null,
            featured: Boolean(get('featured')?.checked), pinned: Boolean(get('pinned')?.checked),
            seo_title_uk: form.elements.seo_title_uk.value || null, seo_title_en: form.elements.seo_title_en.value || null,
            seo_description_uk: form.elements.seo_description_uk.value || null, seo_description_en: form.elements.seo_description_en.value || null,
            og_title_uk: form.elements.og_title_uk.value || null, og_title_en: form.elements.og_title_en.value || null,
            og_description_uk: form.elements.og_description_uk.value || null, og_description_en: form.elements.og_description_en.value || null,
            og_image_media_id: form.elements.og_image_media_id.value ? Number(form.elements.og_image_media_id.value) : null,
            canonical_url: form.elements.canonical_url.value || null,
            robots_index: Boolean(form.elements.robots_index.checked), robots_follow: Boolean(form.elements.robots_follow.checked),
            tags,
        };
    };
    const contentPayload = (payload) => ({ title_uk: payload.title_uk, title_en: payload.title_en, subtitle_uk: payload.subtitle_uk, subtitle_en: payload.subtitle_en, excerpt_uk: payload.excerpt_uk, excerpt_en: payload.excerpt_en, content_json: payload.content_json, content_json_en: payload.content_json_en, tags: payload.tags });
    const save = async ({ create = true } = {}) => {
        if (saving) return null;
        const payload = payloadFromUi();
        if (!payload.title_uk) { showToast('Додай заголовок українською.', 'error'); root.querySelector('[name="title_uk"]')?.focus(); return null; }
        saving = true; setSaveState('Зберігаємо…', 'saving');
        try {
            const response = articleId
                ? await patch(`news/${articleId}`, payload)
                : create ? await post('news', { ...payload, status: 'draft' }) : null;
            if (!response) return null;
            const saved = response.data || {};
            if (!articleId && saved.id) {
                articleId = Number(saved.id);
                currentStatus = saved.status || 'draft';
                setRoute({ view: 'news', edit: articleId }, true);
                showToast('Чернетку створено.', 'success');
            } else showToast('Новину збережено.', 'success');
            dirty = false;
            contentDirty = false;
            metadataDirty = false;
            setSaveState(`Збережено ${formatDate(saved.updated_at || new Date().toISOString())}`, 'saved');
            const slugInput = root.querySelector('[name="slug"]');
            if (saved.slug && slugInput && !slugInput.value) slugInput.value = saved.slug;
            syncPreviewLink();
            return saved;
        } catch (error) {
            setSaveState('Не збережено', 'error');
            const fields = error.fields || [];
            if (fields.length) showToast(fields.join(' · '), 'error'); else showToast(error.message, 'error');
            return null;
        } finally { saving = false; }
    };
    const autosave = async () => {
        if (!articleId || !contentDirty || saving) return;
        const payload = payloadFromUi();
        if (!payload.title_uk) { setSaveState('Додай заголовок UK', 'error'); return; }
        saving = true; setSaveState('Автозбереження…', 'saving');
        try {
            const response = await patch(`news/${articleId}/autosave`, contentPayload(payload));
            contentDirty = false;
            dirty = metadataDirty;
            const time = response.data?.last_autosaved_at || new Date().toISOString();
            setSaveState(metadataDirty ? `Контент автозбережено ${formatDate(time)} · метадані ще не збережено` : `Автозбережено ${formatDate(time)}`, metadataDirty ? 'saving' : 'saved');
        } catch (error) { setSaveState('Автозбереження не вдалося', 'error'); showToast(error.message, 'error'); }
        finally { saving = false; }
    };
    const markDirty = (contentChange = true) => {
        dirty = true;
        if (contentChange) contentDirty = true; else metadataDirty = true;
        setSaveState(articleId ? 'Є незбережені зміни' : 'Новий матеріал · натисни «Зберегти»', 'saving');
        clearTimeout(saveTimer);
        if (articleId && contentDirty) saveTimer = setTimeout(autosave, 1000);
        else if (articleId) setSaveState('Метадані не автозберігаються · натисни «Зберегти»', 'saving');
        updateSeoPreview();
    };
    const updateSeoPreview = () => {
        const title = root.querySelector('[name="seo_title_uk"]')?.value || root.querySelector('[name="title_uk"]')?.value || 'Попередній перегляд заголовка';
        const desc = root.querySelector('[name="seo_description_uk"]')?.value || root.querySelector('[name="excerpt_uk"]')?.value || 'Опис сторінки з’явиться тут.';
        const slug = root.querySelector('[name="slug"]')?.value || 'slug';
        root.querySelector('[data-seo-title]').textContent = title;
        root.querySelector('[data-seo-description]').textContent = desc;
        root.querySelector('[data-seo-url]').textContent = `krai.network/news/${slug}`;
    };
    const syncPreviewLink = () => {
        const slug = root.querySelector('[name="slug"]')?.value.trim();
        let link = root.querySelector('[data-news-preview]');
        if (!articleId || !slug) { link?.remove(); return; }
        if (!link) {
            link = document.createElement('a');
            link.className = 'admin-button admin-button--ghost';
            link.dataset.newsPreview = '';
            link.target = '_blank';
            link.rel = 'noopener';
            link.innerHTML = `${assetIcon('eye')} Попередній перегляд`;
            root.querySelector('[data-news-back]')?.after(link);
        }
        link.href = `/news/${encodeURIComponent(slug)}?preview=1`;
    };
    const renderBlockList = (locale, blocks) => {
        const list = blockLists[locale];
        list.innerHTML = blocks.map((block, index) => blockCard(block, index)).join('');
    };
    root.querySelector('[data-news-back]').addEventListener('click', async () => {
        if (saving) { showToast('Збереження ще триває. Дочекайся завершення.', 'warning'); return; }
        if (dirty && !await confirmDialog({ title: 'Повернутися до списку?', message: articleId ? 'Поточні зміни збережені автозбереженням лише для контенту; інші поля можуть лишитися незбереженими.' : 'Новину ще не створено, незбережені дані буде відкинуто.', confirmLabel: 'Повернутися', danger: true })) return;
        clearTimeout(saveTimer);
        onReturn();
    });
    root.querySelector('[data-save-news]').addEventListener('click', () => save());
    root.querySelectorAll('[data-language-tab]').forEach((button) => button.addEventListener('click', () => {
        root.querySelectorAll('[data-language-tab]').forEach((item) => item.classList.toggle('is-active', item === button));
        root.querySelectorAll('[data-language-pane]').forEach((pane) => { const active = pane.dataset.languagePane === button.dataset.languageTab; pane.hidden = !active; pane.classList.toggle('is-active', active); });
    }));
    root.addEventListener('input', (event) => {
        const field = event.target;
        if (field.closest('[data-block-list]') || field.closest('[data-language-pane]') || field.name === 'tags') markDirty(true);
        else if (field.form?.id === 'news-meta-form' || field.name === 'slug' || field.name === 'category_id' || field.name === 'author_name' || field.name === 'cover_path' || field.name === 'cover_media_id' || field.name === 'featured' || field.name === 'pinned' || field.name.startsWith('seo_') || field.name.startsWith('og_') || field.name === 'canonical_url' || field.name.startsWith('robots_')) markDirty(false);
    }, { signal: listenerController.signal });
    root.addEventListener('change', (event) => {
        const typeSelect = event.target.closest('[data-block-field="type"]');
        if (typeSelect) {
            const list = typeSelect.closest('[data-block-list]');
            const blocks = JSON.parse(list.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}').blocks;
            const index = Number(typeSelect.dataset.blockIndex);
            blocks[index] = newBlock(typeSelect.value);
            renderBlockList(list.dataset.blockList, blocks);
        }
        if (event.target.closest('[data-block-list]') || event.target.closest('[data-language-pane]') || event.target.name === 'tags') markDirty(true);
        else if (event.target.form?.id === 'news-meta-form' || event.target.name === 'slug' || event.target.name === 'category_id' || event.target.name === 'author_name' || event.target.name === 'cover_path' || event.target.name === 'cover_media_id' || ['featured','pinned'].includes(event.target.name) || event.target.name.startsWith('seo_') || event.target.name.startsWith('og_') || event.target.name === 'canonical_url' || event.target.name.startsWith('robots_')) markDirty(false);
    }, { signal: listenerController.signal });
    root.addEventListener('click', async (event) => {
        const addAfter = event.target.closest('[data-add-after]');
        const add = event.target.closest('[data-add-block]');
        const remove = event.target.closest('[data-remove-block]');
        const pickMedia = event.target.closest('[data-news-media]');
        const pickBlockMedia = event.target.closest('[data-block-media]');
        if (pickMedia) { const field = root.querySelector(`[name="${pickMedia.dataset.newsMedia}"]`); if (field) await openMediaPicker(field); return; }
        if (pickBlockMedia) {
            const card = pickBlockMedia.closest('[data-block-card]'); const field = card?.querySelector('[data-block-field="src"]');
            if (field) await openMediaPicker(field, { storeAsPath: true });
            return;
        }
        if (addAfter || add) {
            const locale = add ? add.dataset.addBlock : addAfter.closest('[data-block-list]')?.dataset.blockList;
            const list = blockLists[locale];
            const doc = JSON.parse(list.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}');
            const type = add ? root.querySelector(`[data-add-type="${locale}"]`).value : root.querySelector(`[data-add-type="${locale}"]`).value;
            const block = newBlock(type);
            const index = addAfter ? Number(addAfter.dataset.addAfter) + 1 : doc.blocks.length;
            doc.blocks.splice(index, 0, block);
            renderBlockList(locale, doc.blocks); markDirty(); return;
        }
        if (remove) {
            const list = remove.closest('[data-block-list]');
            const doc = JSON.parse(list.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}');
            doc.blocks.splice(Number(remove.dataset.removeBlock), 1);
            if (!doc.blocks.length) doc.blocks.push(newBlock('paragraph'));
            renderBlockList(list.dataset.blockList, doc.blocks); markDirty(); return;
        }
        const inline = event.target.closest('[data-inline]');
        if (inline) await applyInline(inline);
        if (event.target.closest('[data-news-history]')) openRevisions(articleId);
        if (event.target.closest('[data-news-publish]')) await publishNow();
        if (event.target.closest('[data-news-schedule-button]')) await scheduleArticle();
        if (event.target.closest('[data-news-unpublish]')) await unpublishArticle();
        if (event.target.closest('[data-news-archive]')) await archiveArticle();
    }, { signal: listenerController.signal });
    root.addEventListener('dragstart', (event) => {
        const block = event.target.closest('[data-block-card]');
        if (!block) return;
        event.dataTransfer.setData('text/plain', block.dataset.blockCard);
        event.dataTransfer.effectAllowed = 'move';
        block.classList.add('is-dragging');
    }, { signal: listenerController.signal });
    root.addEventListener('dragend', (event) => event.target.closest('[data-block-card]')?.classList.remove('is-dragging'), { signal: listenerController.signal });
    root.addEventListener('dragover', (event) => { if (event.target.closest('[data-block-card]')) event.preventDefault(); }, { signal: listenerController.signal });
    root.addEventListener('drop', (event) => {
        const target = event.target.closest('[data-block-card]');
        if (!target) return;
        event.preventDefault();
        const list = target.closest('[data-block-list]');
        const from = Number(event.dataTransfer.getData('text/plain'));
        const to = Number(target.dataset.blockCard);
        if (from === to) return;
        const blocks = JSON.parse(list.dataset.document || '{"schema":"krai/doc/v1","blocks":[]}').blocks;
        const [moved] = blocks.splice(from, 1);
        blocks.splice(to, 0, moved);
        renderBlockList(list.dataset.blockList, blocks); markDirty();
    }, { signal: listenerController.signal });

    async function publishNow() {
        if (!articleId) { const saved = await save(); if (!saved?.id) return; }
        if (!hasPermission('news.publish')) { showToast('Потрібен дозвіл news.publish.', 'error'); return; }
        if (!await confirmDialog({ title: 'Опублікувати новину?', message: 'Матеріал стане доступним на публічному сайті.', confirmLabel: 'Опублікувати', danger: false })) return;
        const saved = dirty ? await save({ create: false }) : true;
        if (!saved) return;
        try { const response = await post(`news/${articleId}/publish`, {}); currentStatus = response.data?.status || 'published'; showToast('Новину опубліковано.', 'success'); setSaveState('Опубліковано', 'saved'); }
        catch (error) { showToast(error.message, 'error'); }
    }
    async function scheduleArticle() {
        if (!articleId) { const saved = await save(); if (!saved?.id) return; }
        if (!hasPermission('news.publish')) { showToast('Потрібен дозвіл news.publish.', 'error'); return; }
        const date = root.querySelector('[data-news-schedule]').value;
        if (!date) { showToast('Обери дату й час.', 'error'); return; }
        if (!await confirmDialog({ title: 'Запланувати публікацію?', message: `Матеріал буде заплановано на ${date.replace('T', ' ')}.`, confirmLabel: 'Запланувати', danger: false })) return;
        if (dirty && !await save({ create: false })) return;
        try { await post(`news/${articleId}/publish`, { scheduled_at: `${date.replace('T', ' ')}:00` }); currentStatus = 'scheduled'; showToast('Публікацію заплановано.', 'success'); }
        catch (error) { showToast(error.message, 'error'); }
    }
    async function unpublishArticle() {
        if (!articleId || !hasPermission('news.publish')) return;
        if (!await confirmDialog({ title: 'Зняти з публікації?', message: 'Новина стане чернеткою і зникне з публічного списку.', confirmLabel: 'Зняти з публікації' })) return;
        try { await post(`news/${articleId}/unpublish`, {}); currentStatus = 'draft'; showToast('Новину знято з публікації.', 'success'); }
        catch (error) { showToast(error.message, 'error'); }
    }
    async function archiveArticle() {
        if (!articleId || !hasPermission('news.archive')) return;
        const restore = currentStatus === 'archived';
        if (!await confirmDialog({ title: restore ? 'Відновити новину?' : 'Архівувати новину?', message: restore ? 'Матеріал повернеться до чернеток.' : 'Новина буде знята з публікації та перенесена в архів.', confirmLabel: restore ? 'Відновити' : 'Архівувати' })) return;
        try { await post(`news/${articleId}/${restore ? 'restore' : 'archive'}`, {}); currentStatus = restore ? 'draft' : 'archived'; showToast(restore ? 'Новину відновлено.' : 'Новину переміщено в архів.', 'success'); }
        catch (error) { showToast(error.message, 'error'); }
    }

    updateSeoPreview();
    blockLists.uk.dataset.document = JSON.stringify({ schema: 'krai/doc/v1', blocks: blocksUk });
    blockLists.en.dataset.document = JSON.stringify({ schema: 'krai/doc/v1', blocks: blocksEn });
}

async function applyInline(button) {
    const type = button.dataset.inline;
    const card = button.closest('[data-block-card]');
    const area = card?.querySelector('[data-block-field="text"]');
    if (!area) return;
    const start = area.selectionStart;
    const end = area.selectionEnd;
    if (start === end) { area.focus(); showToast('Спочатку виділи фрагмент тексту.'); return; }
    const before = area.value.slice(0, start);
    const selected = area.value.slice(start, end);
    const after = area.value.slice(end);
    let replacement;
    if (type === 'link') {
        const url = await askInlineLink();
        if (!url) return;
        replacement = `[${selected}](${url})`;
    } else {
        const mark = ({ bold: '**', italic: '*', underline: '__', strike: '~~' })[type];
        replacement = `${mark}${selected}${mark}`;
    }
    area.value = before + replacement + after;
    area.focus(); area.setSelectionRange(start, start + replacement.length);
    area.dispatchEvent(new Event('input', { bubbles: true }));
}

function askInlineLink() {
    return new Promise((resolve) => {
        const formId = `inline-link-${Math.random().toString(36).slice(2, 8)}`;
        const modal = dialog({ title: 'Додати посилання', body: `<form id="${formId}"><label class="admin-field"><span>URL або шлях сайту</span><input name="url" type="text" required placeholder="https://… або /сторінка"><small>Використай HTTPS-посилання або внутрішній шлях, що починається з /.</small></label></form>`, footer: `<button type="button" class="admin-button admin-button--ghost" data-dialog-close>Скасувати</button><button type="submit" form="${formId}" class="admin-button admin-button--primary">Додати посилання</button>` });
        let value = null;
        modal.querySelector(`#${formId}`)?.addEventListener('submit', (event) => {
            event.preventDefault();
            const candidate = new FormData(event.currentTarget).get('url')?.toString().trim() || '';
            if (!candidate.startsWith('/') && !/^https:\/\//i.test(candidate)) {
                showToast('Використай HTTPS-посилання або шлях, що починається з /.', 'error');
                return;
            }
            value = candidate;
            modal.close();
        });
        modal.addEventListener('close', () => resolve(value), { once: true });
        modal.querySelector('input')?.focus();
    });
}

async function openRevisions(id) {
    if (!id) return;
    try {
        const result = await get(`news/${id}/revisions`);
        const revisions = Array.isArray(result.data) ? result.data : [];
        const content = revisions.length ? `<div class="admin-history-list">${revisions.map((revision) => `<article class="admin-history-row"><span><strong>Версія ${escapeHtml(revision.revision_number)} · ${escapeHtml(revision.locale || 'UK')}</strong><small>${escapeHtml(revision.editor_name || 'Адміністратор')} · ${formatDate(revision.created_at)}</small></span><button class="admin-button admin-button--ghost admin-button--small" type="button" data-restore-revision="${escapeHtml(revision.revision_number)}">Відновити</button></article>`).join('')}</div>` : '<div class="admin-empty"><strong>Історії поки немає</strong><p>Версії з’являться після звичайного збереження.</p></div>';
        const modal = dialog({ title: 'Історія версій', description: 'Відновлення створює нову ревізію, поточні дані не видаляються.', body: content, wide: true });
        modal.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-restore-revision]');
            if (!button) return;
            if (!await confirmDialog({ title: 'Відновити цю версію?', message: `Вміст буде відновлено з версії ${button.dataset.restoreRevision}. Це створить нову ревізію.`, confirmLabel: 'Відновити' })) return;
            try { await post(`news/${id}/revisions/${button.dataset.restoreRevision}/restore`, {}); showToast('Версію відновлено. Перезавантаж редактор, щоб побачити результат.', 'success'); modal.close(); }
            catch (error) { showToast(error.message, 'error'); }
        });
    } catch (error) { showToast(error.message, 'error'); }
}
