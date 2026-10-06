export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

export function firstError(error) {
    const messages = Object.values(error?.errors || {});
    if (messages.length && messages[0]?.[0]) {
        return messages[0][0];
    }

    return error?.message || 'Something went wrong.';
}

export function flagErrors(target, error) {
    Object.keys(target).forEach((key) => delete target[key]);
    Object.keys(error?.errors || {}).forEach((key) => {
        target[key] = true;
    });
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function storeCsrf(token) {
    if (!token) return;
    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
}

export async function request(method, url, body) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
    };
    const options = { method, headers, credentials: 'same-origin' };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => ({}));
    storeCsrf(payload.csrf_token);

    if (!response.ok) {
        throw new ApiError(payload.message || 'Request failed.', response.status, payload.errors || {});
    }

    return payload;
}

export async function download(url, filename) {
    const response = await fetch(url, {
        headers: {
            Accept: 'text/csv',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new ApiError(payload.message || 'Export failed.', response.status, payload.errors || {});
    }

    const blob = await response.blob();
    const link = document.createElement('a');
    const objectUrl = URL.createObjectURL(blob);
    link.href = objectUrl;
    link.download = filename;
    link.click();
    URL.revokeObjectURL(objectUrl);
}
