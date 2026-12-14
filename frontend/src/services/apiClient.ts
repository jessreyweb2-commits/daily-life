import axios from 'axios';

const apiBaseUrl = (
    import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000/api/v1'
).replace(/\/$/, '');

const csrfCookieUrl =
    import.meta.env.VITE_CSRF_COOKIE_URL ??
    'http://localhost:8000/sanctum/csrf-cookie';

/**
 * Centralized HTTP client for the independent Vue application. Feature
 * services call this instance; components must never call axios directly.
 */
export const http = axios.create({
    baseURL: apiBaseUrl,
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

let csrfCookieRequested = false;

async function ensureCsrfCookie(): Promise<void> {
    if (csrfCookieRequested) {
        return;
    }

    await axios.get(csrfCookieUrl, { withCredentials: true });
    csrfCookieRequested = true;
}

http.interceptors.request.use(async (config) => {
    const method = (config.method ?? 'get').toLowerCase();

    if (!['get', 'head', 'options'].includes(method)) {
        await ensureCsrfCookie();
    }

    return config;
});
