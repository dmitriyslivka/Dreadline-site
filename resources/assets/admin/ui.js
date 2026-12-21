export const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

export function assetIcon(name) {
    const safe = String(name || 'info').replace(/[^a-z0-9-]/gi, '');
    return `<img class="ui-icon" src="/assets/icons/${safe}.svg" width="18" height="18" alt="" aria-hidden="true">`;
}

export function formatDate(value, withTime = true) {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return escapeHtml(value);
    return new Intl.DateTimeFormat('uk-UA', { dateStyle: 'medium', ...(withTime ? { timeStyle: 'short' } : {}) }).format(date);
}

export function formatNumber(value) {
    const number = Number(value);
    return Number.isFinite(number) ? new Intl.NumberFormat('uk-UA').format(number) : '—';
}

export const statusLabels = {
    unknown: 'Немає вимірювань', stale: 'Дані застаріли',
    online: 'Онлайн', offline: 'Офлайн', maintenance: 'Техроботи', development: 'Розробка', testing: 'Тестування', coming_soon: 'Незабаром', archived: 'Архів',
    info: 'Інформація', warning: 'Попередження', error: 'Помилка', critical: 'Критично',
    draft: 'Чернетка', review: 'На перевірці', scheduled: 'Заплановано', published: 'Опубліковано', pending: 'Очікує', pending_ticket: 'Очікує обробки', paid: 'Оплачено', fulfilled: 'Виконано', cancelled: 'Скасовано', refunded: 'Повернено', failed: 'Помилка', partial: 'Частково', none: 'Немає', unpaid: 'Не оплачено', reviewing: 'На розгляді', approved: 'Схвалено', rejected: 'Відхилено', active: 'Активний', banned: 'Заблокований', available: 'Доступний', preorder: 'Передзамовлення', unavailable: 'Недоступний',
};

export function statusBadge(value, extra = '') {
    const key = String(value || 'unknown').toLowerCase().replace(/[^a-z0-9_-]/g, '');
    const label = statusLabels[key] || String(value || 'Невідомо').replaceAll('_', ' ');
    return `<span class="admin-status admin-status--${escapeHtml(key)} ${extra}">${escapeHtml(label)}</span>`;
}

export function showToast(message, kind = 'info') {
    const toast = document.querySelector('[data-admin-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.dataset.kind = kind;
    toast.classList.add('is-visible');
    clearTimeout(showToast.timer);
    showToast.timer = setTimeout(() => toast.classList.remove('is-visible'), 3400);
}

export function pageHeader({ eyebrow = 'KRAI NETWORK / CONTROL', title, description = '', actions = '' }) {
    return `<header class="admin-page-heading"><div class="admin-page-heading__copy"><span class="admin-kicker"><i></i>${escapeHtml(eyebrow)}</span><h1>${escapeHtml(title)}</h1>${description ? `<p>${escapeHtml(description)}</p>` : ''}</div>${actions ? `<div class="admin-heading-actions">${actions}</div>` : ''}</header>`;
}

export function panel(title, content, { subtitle = '', actions = '', className = '' } = {}) {
    return `<section class="admin-panel ${className}"><header class="admin-panel__header"><div><h2>${escapeHtml(title)}</h2>${subtitle ? `<p>${escapeHtml(subtitle)}</p>` : ''}</div>${actions ? `<div class="admin-heading-actions">${actions}</div>` : ''}</header><div class="admin-panel__body">${content}</div></section>`;
}

export function emptyState(title, message, icon = 'stack', action = '') {
    return `<div class="admin-empty"><span class="admin-empty__icon">${assetIcon(icon)}</span><strong>${escapeHtml(title)}</strong><p>${escapeHtml(message)}</p>${action}</div>`;
}

export function loadingState(message = 'Завантажуємо дані…') {
    return `<div class="admin-loading"><span class="admin-spinner" aria-hidden="true"></span><p>${escapeHtml(message)}</p></div>`;
}

export function errorState(message, retryAttr = 'data-retry-view') {
    return `<div class="admin-error">${assetIcon('warning-circle')}<strong>Не вдалося завантажити дані</strong><p>${escapeHtml(message)}</p><button class="admin-button admin-button--ghost admin-button--small" type="button" ${retryAttr}>Спробувати ще раз</button></div>`;
}

export function dialog({ title, description = '', body = '', footer = '', wide = false, labelledBy = '' } = {}) {
    const element = document.createElement('dialog');
    element.className = `admin-dialog${wide ? ' admin-dialog--wide' : ''}`;
    const titleId = labelledBy || `admin-dialog-${Math.random().toString(36).slice(2, 9)}`;
    element.setAttribute('aria-labelledby', titleId);
    element.innerHTML = `<div class="admin-dialog__surface"><header class="admin-dialog__header"><div><h2 id="${titleId}">${escapeHtml(title)}</h2>${description ? `<p>${escapeHtml(description)}</p>` : ''}</div><button class="admin-icon-button" type="button" data-dialog-close aria-label="Закрити вікно">${assetIcon('x')}</button></header><div class="admin-dialog__body" data-dialog-body>${body}</div>${footer ? `<footer class="admin-dialog__footer">${footer}</footer>` : ''}</div>`;
    document.body.append(element);
    element.addEventListener('click', (event) => { if (event.target === element) element.close(); });
    element.addEventListener('click', (event) => { if (event.target.closest('[data-dialog-close]')) element.close(); });
    element.addEventListener('close', () => element.remove(), { once: true });
    element.showModal();
    return element;
}

export function confirmDialog({ title = 'Підтвердити дію', message, confirmLabel = 'Підтвердити', danger = true } = {}) {
    return new Promise((resolve) => {
        const element = dialog({
            title,
            body: `<p class="admin-modal-copy">${escapeHtml(message)}</p>`,
            footer: `<button type="button" class="admin-button admin-button--ghost" data-cancel>Скасувати</button><button type="button" class="admin-button ${danger ? 'admin-button--danger' : 'admin-button--primary'}" data-confirm>${escapeHtml(confirmLabel)}</button>`,
        });
        let confirmed = false;
        element.querySelector('[data-cancel]').addEventListener('click', () => element.close());
        element.querySelector('[data-confirm]').addEventListener('click', () => { confirmed = true; element.close(); });
        element.addEventListener('close', () => resolve(confirmed), { once: true });
    });
}

export function renderFilterControls(filters = [], values = {}) {
    return filters.map((filter) => {
        if (filter.type === 'date') return `<label class="admin-field"><span class="sr-only">${escapeHtml(filter.label)}</span><input class="admin-input" type="date" name="${escapeHtml(filter.key)}" value="${escapeHtml(values[filter.key] || '')}" aria-label="${escapeHtml(filter.label)}"></label>`;
        if (filter.type === 'text') return `<label class="admin-field"><span class="sr-only">${escapeHtml(filter.label)}</span><input class="admin-input" type="search" name="${escapeHtml(filter.key)}" value="${escapeHtml(values[filter.key] || '')}" placeholder="${escapeHtml(filter.placeholder || filter.label)}" aria-label="${escapeHtml(filter.label)}"></label>`;
        const options = filter.options || [];
        return `<label class="admin-field"><span class="sr-only">${escapeHtml(filter.label)}</span><select class="admin-select" name="${escapeHtml(filter.key)}" aria-label="${escapeHtml(filter.label)}"><option value="">${escapeHtml(filter.placeholder || filter.label)}</option>${options.map((option) => `<option value="${escapeHtml(option.value)}"${String(values[filter.key] ?? '') === String(option.value) ? ' selected' : ''}>${escapeHtml(option.label)}</option>`).join('')}</select></label>`;
    }).join('');
}

function getCell(row, column) {
    const raw = typeof column.value === 'function' ? column.value(row) : row[column.key];
    if (column.render) return column.render(raw, row);
    if (column.type === 'date') return escapeHtml(formatDate(raw));
    if (column.type === 'number') return escapeHtml(formatNumber(raw));
    if (column.type === 'status') return statusBadge(raw);
    if (column.type === 'boolean') return raw === true || raw === 1 || raw === '1' ? statusBadge('active') : statusBadge('unavailable');
    if (column.type === 'code') return raw === undefined || raw === null || raw === '' ? '—' : `<code>${escapeHtml(raw)}</code>`;
    if (column.type === 'user') return raw ? `<span class="admin-user-cell"><span class="admin-avatar">${escapeHtml(String(raw).slice(0, 1).toUpperCase())}</span>${escapeHtml(raw)}</span>` : '—';
    return raw === undefined || raw === null || raw === '' ? '—' : escapeHtml(raw);
}

export function renderDataTable({
    key,
    rows = [],
    columns = [],
    meta = {},
    query = {},
    filters = [],
    selectable = false,
    selected = [],
    actionCell = null,
    emptyTitle = 'Записів ще немає',
    emptyMessage = 'Коли дані з’являться, вони відобразяться тут.',
    emptyAction = '',
    toolbarActions = '',
    bulkActions = false,
} = {}) {
    const allColumns = columns.map((column) => ({ ...column, visible: column.visible !== false }));
    const columnMenu = `<details class="admin-column-menu"><summary class="admin-button admin-button--ghost admin-button--small">Колонки</summary><div class="admin-column-menu__panel">${allColumns.map((column) => `<label><input type="checkbox" data-column-toggle="${escapeHtml(column.key)}"${column.visible ? ' checked' : ''}>${escapeHtml(column.label)}</label>`).join('')}</div></details>`;
    const filterMarkup = renderFilterControls(filters, query);
    const selectedSet = new Set(selected.map(String));
    const header = `<thead><tr>${selectable ? `<th><input class="admin-table__check" type="checkbox" data-select-all aria-label="Обрати всі записи"${rows.length && selectedSet.size === rows.length ? ' checked' : ''}></th>` : ''}${allColumns.map((column) => `<th data-column="${escapeHtml(column.key)}"${column.visible ? '' : ' hidden'}>${column.sort ? `<button class="admin-sort-button" type="button" data-sort="${escapeHtml(column.sort)}">${escapeHtml(column.label)}${query.sort === column.sort ? (query.direction === 'asc' ? ' ↑' : ' ↓') : ''}</button>` : escapeHtml(column.label)}</th>`).join('')}${actionCell ? '<th><span class="sr-only">Дії</span></th>' : ''}</tr></thead>`;
    const body = rows.map((row) => {
        const rowId = row.id ?? row.public_code ?? row.code ?? '';
        return `<tr data-row-id="${escapeHtml(rowId)}">${selectable ? `<td><input class="admin-table__check" type="checkbox" data-row-select="${escapeHtml(rowId)}"${selectedSet.has(String(rowId)) ? ' checked' : ''} aria-label="Обрати запис ${escapeHtml(rowId)}"></td>` : ''}${allColumns.map((column) => `<td data-column="${escapeHtml(column.key)}"${column.visible ? '' : ' hidden'}>${getCell(row, column)}</td>`).join('')}${actionCell ? `<td>${actionCell(row)}</td>` : ''}</tr>`;
    }).join('');
    const total = Number(meta.total ?? rows.length);
    const page = Math.max(1, Number(meta.page ?? query.page ?? 1));
    const pages = Math.max(1, Number(meta.pages ?? 1));
    const from = total ? ((page - 1) * Number(meta.limit || 20)) + 1 : 0;
    const to = Math.min(total, (page - 1) * Number(meta.limit || 20) + rows.length);
    const tableContent = rows.length
        ? `<div class="admin-table-wrap" tabindex="0" aria-label="Таблиця ${escapeHtml(key)}"><table class="admin-table" data-table="${escapeHtml(key)}">${header}<tbody>${body}</tbody></table></div><div class="admin-table-meta"><span>${formatNumber(from)}–${formatNumber(to)} з ${formatNumber(total)}</span><div class="admin-pagination"><button type="button" data-page="${page - 1}" aria-label="Попередня сторінка"${page <= 1 ? ' disabled' : ''}>‹</button><span>${page} / ${pages}</span><button type="button" data-page="${page + 1}" aria-label="Наступна сторінка"${page >= pages ? ' disabled' : ''}>›</button></div></div>`
        : emptyState(emptyTitle, emptyMessage, 'stack', emptyAction);
    return `<div class="admin-list-toolbar"><div class="admin-list-toolbar__filters">${filterMarkup}<button type="button" class="admin-button admin-button--ghost admin-button--small" data-clear-filters>Скинути</button></div><div class="admin-heading-actions">${selectable && bulkActions ? `<label class="admin-select-label"><span class="sr-only">Масова дія</span><select class="admin-select" data-bulk-action><option value="">Масова дія</option>${bulkActions.map((action) => `<option value="${escapeHtml(action.value)}">${escapeHtml(action.label)}</option>`).join('')}</select></label><button class="admin-button admin-button--small" type="button" data-run-bulk disabled>Застосувати</button>` : ''}${toolbarActions}${columnMenu}</div></div>${tableContent}`;
}

export function fillDialogFields(form, data = {}) {
    for (const [key, value] of Object.entries(data)) {
        const field = form.elements.namedItem(key);
        if (!field) continue;
        if (field instanceof RadioNodeList) continue;
        if (field.type === 'checkbox') field.checked = Boolean(Number(value) || value === true);
        else if (field.tagName === 'TEXTAREA' && typeof value === 'object' && value !== null) field.value = JSON.stringify(value, null, 2);
        else field.value = value === null || value === undefined ? '' : String(value);
    }
}

export function formObject(form) {
    const data = {};
    for (const [key, value] of new FormData(form).entries()) {
        if (key in data) data[key] = Array.isArray(data[key]) ? [...data[key], value] : [data[key], value];
        else data[key] = value;
    }
    form.querySelectorAll('input[type="checkbox"][name]').forEach((input) => { data[input.name] = input.checked; });
    form.querySelectorAll('input[type="number"][name]').forEach((input) => { if (input.value !== '') data[input.name] = Number(input.value); });
    form.querySelectorAll('input[data-json-field]').forEach((input) => {
        const raw = input.value.trim();
        try { data[input.name] = raw ? JSON.parse(raw) : {}; }
        catch { input.setCustomValidity('Введи коректний JSON.'); }
    });
    return data;
}

export function setInlineErrors(form, errors = []) {
    form.querySelectorAll('[data-field-error]').forEach((node) => node.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach((node) => node.removeAttribute('aria-invalid'));
    const summary = form.querySelector('[data-validation-summary]');
    if (summary) summary.remove();
    if (!errors.length) return;
    const parsed = [];
    errors.forEach((entry) => {
        const text = String(entry);
        const match = text.match(/^([a-zA-Z0-9_]+):\s*(.+)$/);
        if (match && form.elements.namedItem(match[1])) {
            const field = form.elements.namedItem(match[1]);
            if (!(field instanceof RadioNodeList)) {
                field.setAttribute('aria-invalid', 'true');
                const message = document.createElement('small');
                message.className = 'admin-field__error';
                message.dataset.fieldError = '';
                message.textContent = match[2];
                field.closest('.admin-field')?.append(message);
            }
        } else parsed.push(text);
    });
    if (parsed.length) {
        const list = document.createElement('ul');
        list.className = 'admin-validation-list';
        list.dataset.validationSummary = '';
        parsed.forEach((text) => { const item = document.createElement('li'); item.textContent = text; list.append(item); });
        form.prepend(list);
    }
}

export function normalizeListResponse(result) {
    const data = result?.data;
    if (Array.isArray(data)) return { rows: data, meta: result.meta || {} };
    if (Array.isArray(data?.rows)) return { rows: data.rows, meta: data.meta || result.meta || {} };
    return { rows: [], meta: result?.meta || {} };
}
