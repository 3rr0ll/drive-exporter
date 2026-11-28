import { getCsrfToken } from '../utils/csrf.js';

export const API_BASE_URL = '/api';

export function apiUrl(path = '') {
    const cleanPath = path.startsWith('/') ? path : `/${path}`;
    return `${API_BASE_URL}${cleanPath}`;
}

export function getApiHeaders(customHeaders = {}) {
    const token = localStorage.getItem('auth_token');
    const csrfToken = getCsrfToken();
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    return {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        ...(timezone ? { 'X-Timezone': timezone } : {}),
        ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...customHeaders,
    };
}

export async function apiRequest(endpoint, { method = 'GET', body, headers = {}, ...options } = {}) {
    const url = apiUrl(endpoint);
    const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
    const requestHeaders = getApiHeaders(headers);

    if (isFormData) {
        delete requestHeaders['Content-Type'];
    }

    const response = await fetch(url, {
        method,
        headers: requestHeaders,
        credentials: 'same-origin',
        body: body !== undefined ? (isFormData ? body : JSON.stringify(body)) : undefined,
        ...options,
    });

    const isJson = response.headers.get('content-type')?.includes('application/json');
    const data = isJson ? await response.json().catch(() => ({})) : null;

    if (!response.ok) {
        const message = data?.message || `Request failed with status ${response.status}`;
        const error = new Error(message);
        error.status = response.status;
        error.errors = data?.errors || {};
        error.data = data;
        throw error;
    }

    return data;
}

export const api = {
    get: (endpoint, options) => apiRequest(endpoint, { ...options, method: 'GET' }),
    post: (endpoint, body, options) => apiRequest(endpoint, { ...options, method: 'POST', body }),
    put: (endpoint, body, options) => apiRequest(endpoint, { ...options, method: 'PUT', body }),
    patch: (endpoint, body, options) => apiRequest(endpoint, { ...options, method: 'PATCH', body }),
    delete: (endpoint, options) => apiRequest(endpoint, { ...options, method: 'DELETE' }),
};

export default api;
