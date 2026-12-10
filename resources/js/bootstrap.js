import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

/**
 * window.api — thin JSON fetch wrapper.
 *   api.get(url, params?) / api.post(url, body?) / api.put / api.patch / api.delete
 * Resolves with parsed JSON. Rejects with Error { status, data, message }.
 * 401 -> redirect to /login, 419 -> toast + reload hint, 422 -> first validation message in error.message.
 */
async function request(method, url, body, { silent = false } = {}) {
    const opts = {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
    };
    if (body instanceof FormData) {
        opts.body = body;
    } else if (body !== undefined && method !== 'GET') {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
    }
    let res;
    try {
        res = await fetch(url, opts);
    } catch (e) {
        if (!silent) window.toast?.('error', 'Network error. Please check your connection.');
        throw e;
    }
    let data = null;
    try { data = await res.json(); } catch (_) { /* empty body */ }
    if (!res.ok) {
        let message = data?.message || 'Something went wrong. Please try again.';
        if (res.status === 422 && data?.errors) message = Object.values(data.errors)[0]?.[0] || message;
        if (res.status === 401) {
            window.location.href = '/login?redirect=' + encodeURIComponent(location.pathname);
        } else if (res.status === 419) {
            message = 'Your session expired. Please refresh the page.';
        }
        if (!silent && res.status !== 401) window.toast?.('error', message);
        const err = new Error(message);
        err.status = res.status; err.data = data;
        throw err;
    }
    return data;
}

window.api = {
    get: (url, params, o) => request('GET', params ? url + (url.includes('?') ? '&' : '?') + new URLSearchParams(params) : url, undefined, o),
    post: (url, body = {}, o) => request('POST', url, body, o),
    put: (url, body = {}, o) => request('PUT', url, body, o),
    patch: (url, body = {}, o) => request('PATCH', url, body, o),
    delete: (url, body, o) => request('DELETE', url, body, o),
};
