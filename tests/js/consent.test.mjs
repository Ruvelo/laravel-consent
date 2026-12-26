// The consent store (resources/js/consent.js) in a minimal fake browser.
// Run with: composer test:js (node --test tests/js/*.test.mjs)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../resources/js/consent.js', import.meta.url), 'utf8');

const config = {
    version: '1',
    cookie: { name: 'cookie_consent', days: 180, domain: null, sameSite: 'Lax' },
    categories: {
        necessary: { required: true, consentMode: ['security_storage'] },
        analytics: { required: false, consentMode: ['analytics_storage'] },
        marketing: { required: false, consentMode: ['ad_storage', 'ad_user_data', 'ad_personalization'] },
        preferences: { required: false, consentMode: ['functionality_storage', 'personalization_storage'] },
    },
    gpc: [],
    consentMode: true,
};

function browser({ cookie = '', gpc = false, overrides = {}, scripts = [] } = {}) {
    const jar = new Map();
    for (const pair of cookie ? cookie.split('; ') : []) {
        const at = pair.indexOf('=');
        jar.set(pair.slice(0, at), pair.slice(at + 1));
    }
    const written = [];
    const events = [];
    const document = {
        readyState: 'complete',
        get cookie() { return [...jar].map(([k, v]) => `${k}=${v}`).join('; '); },
        set cookie(value) {
            written.push(value);
            const [pair] = value.split('; ');
            const at = pair.indexOf('=');
            jar.set(pair.slice(0, at), pair.slice(at + 1));
        },
        dispatchEvent(event) { events.push(event); return true; },
        addEventListener() {},
        querySelectorAll: () => scripts,
        createElement: () => ({ attributes: {}, setAttribute(k, v) { this.attributes[k] = v; } }),
    };
    // The context's global object plays window, as in a browser.
    const window = vm.createContext({
        document,
        navigator: { globalPrivacyControl: gpc },
        location: { protocol: 'https:' },
        crypto: { randomUUID: () => '11111111-2222-4333-8444-555555555555' },
        CustomEvent,
    });
    window.window = window;
    const context = window;

    // What <x-consent::head /> renders before the store.
    vm.runInContext(`
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () { dataLayer.push(arguments); };
        gtag('consent', 'default', { security_storage: 'granted', analytics_storage: 'denied', wait_for_update: 500 });
    `, context);
    vm.runInContext(`${source}(${JSON.stringify({ ...config, ...overrides })});`, context);

    // JSON round trip: objects from the vm realm have other prototypes.
    const pushed = () => JSON.parse(JSON.stringify(window.dataLayer.map((args) => Array.from(args))));
    return { window, Consent: window.Consent, pushed, written, events, jar };
}

const stored = (categories, version = '1') => `cookie_consent=${encodeURIComponent(`${version}|${categories}|1764806400|abc-123`)}`;

test('a new visitor gets the default and no update', () => {
    const { Consent, pushed } = browser();

    assert.equal(Consent.hasChoice(), false);
    assert.deepEqual(pushed(), [['consent', 'default', { security_storage: 'granted', analytics_storage: 'denied', wait_for_update: 500 }]]);
    assert.equal(Consent.allows('necessary'), true);
    assert.equal(Consent.allows('analytics'), false);
});

test('gtag receives an Arguments object, as gtag.js expects', () => {
    const { window } = browser();

    assert.equal(Object.prototype.toString.call(window.dataLayer[0]), '[object Arguments]');
});

test('a returning visitor\'s choice is replayed right after the default', () => {
    const { Consent, pushed } = browser({ cookie: stored('analytics,preferences') });

    assert.equal(Consent.hasChoice(), true);
    assert.deepEqual(Array.from(Consent.allowed()), ['necessary', 'analytics', 'preferences']);
    assert.deepEqual(pushed()[1], ['consent', 'update', {
        security_storage: 'granted',
        analytics_storage: 'granted',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        functionality_storage: 'granted',
        personalization_storage: 'granted',
    }]);
});

test('a choice made under an older version is ignored', () => {
    const { Consent, pushed } = browser({ cookie: stored('analytics', '0') });

    assert.equal(Consent.hasChoice(), false);
    assert.equal(pushed().length, 1);
});

test('malformed cookies are ignored', () => {
    for (const value of ['1|analytics', '1|analytics|soon|abc', 'cookie_consent=%E0%A4%A']) {
        const cookie = value.startsWith('cookie_consent=') ? value : `cookie_consent=${encodeURIComponent(value)}`;
        assert.equal(browser({ cookie }).Consent.hasChoice(), false, value);
    }
});

test('accept all stores every category and grants everything', () => {
    const { Consent, pushed, written, events } = browser();

    const state = Consent.acceptAll();

    assert.deepEqual(Array.from(state.categories), ['analytics', 'marketing', 'preferences']);
    assert.match(written[0], /^cookie_consent=1%7Canalytics%2Cmarketing%2Cpreferences%7C\d+%7C11111111-2222-4333-8444-555555555555; Path=\/; Max-Age=15552000; SameSite=Lax; Secure$/);
    assert.deepEqual(Object.values(pushed().at(-1)[2]).every((v) => v === 'granted'), true);
    assert.equal(events.at(-1).type, 'consent:change');
    assert.deepEqual(Array.from(events.at(-1).detail.categories), ['necessary', 'analytics', 'marketing', 'preferences']);
    assert.equal(Consent.allows('marketing'), true);
});

test('reject all is stored as a choice and denies everything optional', () => {
    const { Consent, pushed } = browser({ cookie: stored('analytics') });

    Consent.rejectAll();

    assert.equal(Consent.hasChoice(), true);
    assert.equal(Consent.allows('analytics'), false);
    const update = pushed().at(-1)[2];
    assert.equal(update.security_storage, 'granted');
    assert.equal(update.analytics_storage, 'denied');
    assert.equal(update.ad_storage, 'denied');
});

test('changing a choice keeps the same id', () => {
    const { Consent } = browser({ cookie: stored('analytics') });

    assert.equal(Consent.save(['marketing']).id, 'abc-123');
    assert.deepEqual(Array.from(Consent.state().categories), ['marketing']);
});

test('required and unknown categories are never written to the cookie', () => {
    const { Consent } = browser();

    assert.deepEqual(Array.from(Consent.save(['necessary', 'tracking', 'analytics']).categories), ['analytics']);
});

test('the domain is added when configured', () => {
    const { Consent, written } = browser({ overrides: { cookie: { ...config.cookie, domain: '.example.com' } } });

    Consent.rejectAll();

    assert.match(written[0], /; Domain=\.example\.com/);
});

test('Global Privacy Control keeps its categories off', () => {
    const { Consent, pushed } = browser({ gpc: true, overrides: { gpc: ['marketing'] } });

    assert.equal(Consent.gpc(), true);
    assert.deepEqual(Array.from(Consent.acceptAll().categories), ['analytics', 'preferences']);
    assert.equal(pushed().at(-1)[2].ad_storage, 'denied');
    assert.equal(Consent.allows('marketing'), false);
});

test('Global Privacy Control is ignored unless the site respects it', () => {
    const { Consent } = browser({ gpc: true });

    assert.equal(Consent.gpc(), false);
    assert.equal(Array.from(Consent.acceptAll().categories).includes('marketing'), true);
});

test('with Consent Mode off, nothing is pushed', () => {
    const { Consent, pushed } = browser({ cookie: stored('analytics'), overrides: { consentMode: false } });

    Consent.acceptAll();

    assert.equal(pushed().length, 1);
});

test('blocked scripts run once their category is allowed', () => {
    const replaced = [];
    const script = (category) => ({
        text: 'track()',
        attributes: [{ name: 'type', value: 'text/plain' }, { name: 'data-consent', value: category }, { name: 'src', value: `/${category}.js` }],
        getAttribute(name) { return name === 'data-consent' ? category : null; },
        parentNode: { replaceChild(next, old) { replaced.push([next, old]); } },
    });
    const { Consent } = browser({ scripts: [script('analytics'), script('marketing')] });

    assert.equal(replaced.length, 0);

    Consent.save(['analytics']);

    assert.equal(replaced.length, 1);
    assert.deepEqual(replaced[0][0].attributes, { src: '/analytics.js' });
    assert.equal(replaced[0][0].text, 'track()');
});

test('choices are posted only when recording is on', async () => {
    const calls = [];
    const { window, Consent } = browser({ cookie: 'XSRF-TOKEN=eyJpdiI6%3D%3D', overrides: { record: { url: '/consent' } } });
    window.fetch = (url, options) => { calls.push([url, options]); return Promise.resolve(); };

    Consent.save(['analytics']);

    assert.equal(calls.length, 1);
    assert.equal(calls[0][0], '/consent');
    // The visitor's own XSRF cookie, never a token baked into a (cacheable) page.
    assert.equal(calls[0][1].headers['X-XSRF-TOKEN'], 'eyJpdiI6==');
    assert.equal(calls[0][1].headers['X-CSRF-TOKEN'], undefined);
    assert.deepEqual(JSON.parse(calls[0][1].body), { version: '1', categories: ['analytics'], id: '11111111-2222-4333-8444-555555555555' });

    const quiet = browser();
    quiet.window.fetch = () => { throw new Error('should not post'); };
    quiet.Consent.save(['analytics']);
});

test('types no category maps are still denied', () => {
    const categories = { necessary: config.categories.necessary, analytics: config.categories.analytics };
    const { Consent, pushed } = browser({ overrides: { categories } });

    Consent.acceptAll();

    assert.deepEqual(pushed().at(-1), ['consent', 'update', {
        security_storage: 'granted',
        analytics_storage: 'granted',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        functionality_storage: 'denied',
        personalization_storage: 'denied',
    }]);
});
