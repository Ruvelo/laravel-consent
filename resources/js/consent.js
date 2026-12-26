/*
 * ruvelo/laravel-consent: the consent store and Google Consent Mode updates.
 * Inlined by <x-consent::head /> (or the banner) and called with the config.
 * Exposes window.Consent; dispatches "consent:change" on document.
 */
(function (c) {
    var w = window, d = document;
    if (w.Consent) return;

    w.dataLayer = w.dataLayer || [];
    var gtag = function () { (w.gtag || function () { w.dataLayer.push(arguments); }).apply(w, arguments); };

    function keys(filter) {
        return Object.keys(c.categories).filter(function (k) { return filter(c.categories[k]); });
    }
    var required = keys(function (x) { return x.required; });
    var optional = keys(function (x) { return !x.required; });

    function gpc() {
        return c.gpc.length > 0 && w.navigator && w.navigator.globalPrivacyControl === true;
    }
    function blocked(k) { return gpc() && c.gpc.indexOf(k) !== -1; }

    function readCookie() {
        var all = d.cookie ? d.cookie.split('; ') : [];
        for (var i = 0; i < all.length; i++) {
            var at = all[i].indexOf('=');
            if (all[i].slice(0, at) === c.cookie.name) {
                try { return decodeURIComponent(all[i].slice(at + 1)); } catch (e) { return null; }
            }
        }
        return null;
    }

    // "version|category,category|unix time|id"; null unless valid for the current version.
    function parse(value) {
        var p = value ? value.split('|') : [];
        if (p.length !== 4 || p[0] !== c.version || !/^\d+$/.test(p[2]) || !/^[A-Za-z0-9-]{1,64}$/.test(p[3])) return null;
        var cats = p[1] === '' ? [] : p[1].split(',');
        return {
            version: p[0],
            categories: cats.filter(function (k) { return optional.indexOf(k) !== -1; }),
            time: parseInt(p[2], 10),
            id: p[3]
        };
    }

    function state() { return parse(readCookie()); }

    function allows(k) {
        if (!c.categories[k]) return false;
        if (c.categories[k].required) return true;
        var s = state();
        return !!s && !blocked(k) && s.categories.indexOf(k) !== -1;
    }

    // Every Consent Mode v2 type, denied unless a category grants it.
    var types = ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage', 'security_storage'];

    function consentModeFor(allowed) {
        var out = {};
        Object.keys(c.categories).forEach(function (k) {
            c.categories[k].consentMode.forEach(function (type) {
                out[type] = out[type] === 'granted' || allowed.indexOf(k) !== -1 ? 'granted' : 'denied';
            });
        });
        types.forEach(function (type) {
            if (!out[type]) out[type] = 'denied';
        });
        return out;
    }

    function allowed() {
        return required.concat(optional.filter(allows));
    }

    function newId() {
        if (w.crypto && w.crypto.randomUUID) return w.crypto.randomUUID();
        var s = '';
        for (var i = 0; i < 32; i++) s += Math.floor(Math.random() * 16).toString(16);
        return s;
    }

    // Scripts with type="text/plain" and data-consent="analytics" run once their category is allowed.
    function activate() {
        var list = d.querySelectorAll('script[type="text/plain"][data-consent]');
        for (var i = 0; i < list.length; i++) {
            var old = list[i];
            if (!allows(old.getAttribute('data-consent'))) continue;
            var s = d.createElement('script');
            for (var j = 0; j < old.attributes.length; j++) {
                var a = old.attributes[j];
                if (a.name !== 'type' && a.name !== 'data-consent') s.setAttribute(a.name, a.value);
            }
            var type = old.getAttribute('data-type');
            if (type) s.setAttribute('type', type);
            s.text = old.text;
            old.parentNode.replaceChild(s, old);
        }
    }

    function record(s) {
        if (!c.record || !w.fetch) return;
        var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        // The XSRF-TOKEN cookie is this visitor's own, so cached pages work.
        var xsrf = (d.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/) || [])[1];
        if (xsrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf);
        w.fetch(c.record.url, {
            method: 'POST', credentials: 'same-origin', keepalive: true, headers: headers,
            body: JSON.stringify({ version: s.version, categories: s.categories, id: s.id })
        }).catch(function () {});
    }

    function save(categories) {
        var previous = state();
        var cats = optional.filter(function (k) { return categories.indexOf(k) !== -1 && !blocked(k); });
        var s = { version: c.version, categories: cats, time: Math.floor(Date.now() / 1000), id: previous ? previous.id : newId() };
        var cookie = [
            c.cookie.name + '=' + encodeURIComponent([s.version, cats.join(','), s.time, s.id].join('|')),
            'Path=/', 'Max-Age=' + c.cookie.days * 86400, 'SameSite=' + c.cookie.sameSite
        ];
        if (c.cookie.domain) cookie.push('Domain=' + c.cookie.domain);
        if (w.location && w.location.protocol === 'https:') cookie.push('Secure');
        d.cookie = cookie.join('; ');

        if (c.consentMode) gtag('consent', 'update', consentModeFor(required.concat(cats)));
        activate();
        record(s);
        d.dispatchEvent(new CustomEvent('consent:change', { detail: { version: s.version, categories: required.concat(cats), id: s.id } }));
        return s;
    }

    w.Consent = {
        config: c,
        state: state,
        hasChoice: function () { return state() !== null; },
        allows: allows,
        allowed: allowed,
        gpc: gpc,
        blocked: blocked,
        consentModeFor: consentModeFor,
        save: save,
        acceptAll: function () { return save(optional); },
        rejectAll: function () { return save([]); },
        open: function () { d.dispatchEvent(new CustomEvent('consent:open')); }
    };

    // A returning visitor's choice reaches Google tags before they fire.
    if (c.consentMode && state()) gtag('consent', 'update', consentModeFor(allowed()));

    if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', activate); else activate();
})
