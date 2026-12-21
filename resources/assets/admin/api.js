const shell = document.querySelector('[data-admin-shell]');
const apiBase = shell?.dataset.apiBase || '/admin/api';
let csrfToken = '';
let meta = null;

export class ApiError extends Error {
    constructor(message, { status = 0, code = 'request_failed', fields = [] } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
        this.fields = Array.isArray(fields) ? fields : [];
    }
}

export function getMeta() { return meta; }
export function hasPermission(permission) { return Boolean(meta?.permissions?.includes(permission)); }

function pathFor(path) {
    if (path === '') return apiBase;
    return `${apiBase.replace(/\/$/, '')}/${String(path).replace(/^\//, '')}`;
}

function queryString(params = {}) {
    const search = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value === undefined || value === null || value === '') return;
        if (Array.isArray(value)) value.forEach((entry) => search.append(key, entry));
        else search.set(key, String(value));
    });
    const text = search.toString();
    return text ? `?${text}` : '';
}

async function readResponse(response) {
    const type = response.headers.get('content-type') || '';
    let payload;
    if (type.includes('application/json')) {
        try { payload = await response.json(); } catch { payload = null; }
    } else {
        const raw = await response.text().catch(() => '');
        payload = raw ? { error: { code: response.status === 404 ? 'endpoint_missing' : 'invalid_response', message: response.status === 404 ? 'Цей API endpoint не знайдено у поточному backend.' : 'Backend повернув відповідь, яку інтерфейс не може прочитати.' } } : null;
    }
    if (!response.ok || payload?.error) {
        const error = payload?.error || {};
        const message = response.status === 401
            ? 'Сесію завершено. Увійди знову, щоб продовжити.'
            : response.status === 403 && error.code === '2fa_required'
                ? 'Потрібно підтвердити двофакторну автентифікацію.'
                : response.status === 403
                    ? (error.message || 'У тебе немає дозволу на цю дію.')
                    : response.status === 419
                        ? 'Запит відхилено: онови сторінку та повтори дію.'
                        : response.status === 422
                            ? (error.message || 'Перевір поля форми та виправ помилки.')
                            : response.status >= 500
                                ? 'Сервер тимчасово не зміг виконати запит. Спробуй ще раз.'
                                : (error.message || 'Не вдалося виконати запит.');
        throw new ApiError(message, { status: response.status, code: error.code || 'request_failed', fields: error.fields || [] });
    }
    return payload || {};
}

export async function request(path = '', { method = 'GET', params, body, formData, signal, headers = {} } = {}) {
    const verb = method.toUpperCase();
    const mutation = !['GET', 'HEAD'].includes(verb);
    const requestHeaders = { Accept: 'application/json', ...headers };
    let payload;
    if (formData) payload = formData;
    else if (body !== undefined) {
        requestHeaders['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }
    if (mutation) {
        if (!csrfToken) await refreshMeta();
        requestHeaders['X-CSRF-Token'] = csrfToken;
    }

    let response;
    try {
        response = await fetch(`${pathFor(path)}${queryString(params)}`, {
            method: verb,
            credentials: 'same-origin',
            headers: requestHeaders,
            body: payload,
            signal,
        });
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
        throw new ApiError('Не вдалося з’єднатися з API. Перевір з’єднання та спробуй ще раз.', { code: 'network_error' });
    }

    try {
        return await readResponse(response);
    } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
            const base = shell?.dataset.adminBase || '/admin';
            window.location.assign(`/login?next=${encodeURIComponent(base)}`);
        }
        if (error instanceof ApiError && error.code === '2fa_required') {
            const base = shell?.dataset.adminBase || '/admin';
            window.location.assign(`${base}/security?verify=1`);
        }
        if (error instanceof ApiError && error.status === 419) {
            // Refresh only; do not replay a mutation automatically.
            refreshMeta().catch(() => {});
        }
        throw error;
    }
}

export async function refreshMeta() {
    const result = await request('', { method: 'GET' });
    meta = result.data || {};
    csrfToken = String(meta.csrf_token || '');
    return meta;
}

export async function get(path, params) { return request(path, { params }); }
export async function post(path, body) { return request(path, { method: 'POST', body }); }
export async function patch(path, body) { return request(path, { method: 'PATCH', body }); }
export async function put(path, body) { return request(path, { method: 'PUT', body }); }
export async function remove(path) { return request(path, { method: 'DELETE' }); }
export async function upload(path, formData) { return request(path, { method: 'POST', formData }); }

export function apiErrorMessage(error) {
    if (error instanceof ApiError) return error.message;
    return 'Сталася неочікувана помилка. Спробуй ще раз.';
}

export function fieldErrors(error) {
    return error instanceof ApiError ? error.fields : [];
}
