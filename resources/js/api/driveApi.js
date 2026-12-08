import api, { apiUrl } from '../services/api-client.js';
import { getCsrfToken } from '../utils/csrf.js';

export const driveApi = {
    getGoogleStatus() {
        return api.get('/google/status');
    },

    disconnectGoogle() {
        return api.post('/google/disconnect');
    },

    getCategories() {
        return api.get('/drive/categories');
    },

    search({ domains, type = 'all', status = 'all', category = null }) {
        return api.post('/drive/search', {
            domains,
            type,
            status,
            category: category || null,
        });
    },

    streamZipDownload({ domains, type = 'all', status = 'all', category = null }) {
        const frameName = `drive-zip-frame-${Date.now()}`;
        const iframe = document.createElement('iframe');
        iframe.name = frameName;
        iframe.style.display = 'none';
        document.body.appendChild(iframe);

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = apiUrl('/drive/export/stream');
        form.target = frameName;
        form.style.display = 'none';

        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const fields = {
            _token: getCsrfToken(),
            domains: Array.isArray(domains) ? domains.join('\n') : String(domains || ''),
            type,
            status,
            ...(category ? { category } : {}),
            ...(timezone ? { timezone } : {}),
        };

        for (const [name, value] of Object.entries(fields)) {
            if (value === undefined || value === null) continue;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(value);
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        form.remove();

        window.setTimeout(() => {
            iframe.remove();
        }, 5 * 60_000);
    },
};

export default driveApi;
