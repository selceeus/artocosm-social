export async function api<T>(
    path: string,
    options: RequestInit = {},
): Promise<T> {
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');

    const method = (options.method ?? 'GET').toUpperCase();
    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        const cookie = document.cookie
            .split(';')
            .map((value) => value.trim())
            .find((value) => value.startsWith('XSRF-TOKEN='));

        if (!cookie) {
            throw new Error(
                'Your session has expired. Refresh the page and try again.',
            );
        }

        headers.set(
            'X-XSRF-TOKEN',
            decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)),
        );
    }

    const response = await fetch(`/api/v1${path}`, {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    if (!response.ok) {
        const body = await response.json().catch(() => null);
        throw new Error(body?.message ?? 'The request could not be completed.');
    }

    return response.json() as Promise<T>;
}
