import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { api } from '../resources/js/lib/api.ts';

const originalDocument = Object.getOwnPropertyDescriptor(
    globalThis,
    'document',
);

afterEach(() => {
    if (originalDocument) {
        Object.defineProperty(globalThis, 'document', originalDocument);
    } else {
        delete globalThis.document;
    }
});

test('mutation requests use the current decoded XSRF cookie', async (t) => {
    globalThis.document = {
        cookie: 'other=value; XSRF-TOKEN=first%2Btoken%3D',
    };
    const fetch = t.mock.method(globalThis, 'fetch', async () =>
        Response.json({ ok: true }),
    );

    await api('/posts', { method: 'POST', body: new FormData() });
    assert.equal(
        fetch.mock.calls[0].arguments[1].headers.get('X-XSRF-TOKEN'),
        'first+token=',
    );

    globalThis.document.cookie = 'XSRF-TOKEN=refreshed%2Ftoken';
    await api('/posts/one/like', { method: 'DELETE' });
    assert.equal(
        fetch.mock.calls[1].arguments[1].headers.get('X-XSRF-TOKEN'),
        'refreshed/token',
    );
});

test('mutations fail explicitly when the XSRF cookie is missing', async (t) => {
    globalThis.document = { cookie: 'other=value' };
    const fetch = t.mock.method(globalThis, 'fetch', async () =>
        Response.json({}),
    );

    await assert.rejects(
        api('/posts', { method: 'POST' }),
        /session has expired/i,
    );
    assert.equal(fetch.mock.callCount(), 0);
});

test('read requests do not require a CSRF cookie', async (t) => {
    globalThis.document = { cookie: '' };
    const fetch = t.mock.method(globalThis, 'fetch', async () =>
        Response.json({ data: [] }),
    );

    assert.deepEqual(await api('/feed/following'), { data: [] });
    assert.equal(
        fetch.mock.calls[0].arguments[1].headers.has('X-XSRF-TOKEN'),
        false,
    );
});
