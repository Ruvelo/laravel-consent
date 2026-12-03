/*
 * ruvelo/laravel-consent: the banner and the "Choose" dialog.
 * Inlined by <x-consent::banner /> right after its markup.
 */
(function (root) {
    var w = window, d = document, C = w.Consent;
    if (!root || !C || root.getAttribute('data-ready')) return;
    root.setAttribute('data-ready', '');

    var banner = root.querySelector('[data-consent-banner]');
    var dialog = root.querySelector('[data-consent-dialog]');
    var boxes = root.querySelectorAll('input[data-consent-category]');
    var opener = null;

    function sync() {
        for (var i = 0; i < boxes.length; i++) {
            var b = boxes[i], k = b.value;
            if (C.config.categories[k] && C.config.categories[k].required) continue;
            var off = C.blocked(k);
            b.checked = !off && C.allows(k);
            b.disabled = off;
            var note = root.querySelector('[data-consent-gpc-note="' + k + '"]');
            if (note) note.hidden = !off;
        }
    }

    function open() {
        sync();
        opener = d.activeElement;
        if (dialog.showModal) { if (!dialog.open) dialog.showModal(); } else dialog.setAttribute('open', '');
        var first = dialog.querySelector('input:not([disabled]), button');
        if (first) first.focus();
    }

    function close() {
        if (dialog.close) dialog.close(); else dialog.removeAttribute('open');
    }

    function done() {
        close();
        banner.hidden = true;
    }

    dialog.addEventListener('close', function () {
        if (opener && opener.focus && d.contains(opener) && !opener.closest('[hidden]')) opener.focus();
        opener = null;
    });

    // Keep Tab inside the dialog: wrap from the last control to the first and back.
    dialog.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab') return;
        var f = Array.prototype.filter.call(
            dialog.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])'),
            function (el) { return !el.disabled && !el.closest('[hidden]'); }
        );
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
    });

    root.addEventListener('click', function (e) {
        var t = e.target.closest('[data-consent-action]');
        if (!t) return;
        e.preventDefault();
        var a = t.getAttribute('data-consent-action');
        if (a === 'accept') { C.acceptAll(); done(); }
        else if (a === 'reject') { C.rejectAll(); done(); }
        else if (a === 'choose') open();
        else if (a === 'close') close();
        else if (a === 'save') {
            var on = [];
            for (var i = 0; i < boxes.length; i++) if (boxes[i].checked) on.push(boxes[i].value);
            C.save(on);
            done();
        }
    });

    d.addEventListener('consent:open', open);
    d.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-consent-open]');
        if (t) { e.preventDefault(); open(); }
    });

    var links = d.querySelectorAll('[data-consent-open][hidden]');
    for (var i = 0; i < links.length; i++) links[i].hidden = false;
    d.addEventListener('DOMContentLoaded', function () {
        var later = d.querySelectorAll('[data-consent-open][hidden]');
        for (var j = 0; j < later.length; j++) later[j].hidden = false;
    });

    sync();
    banner.hidden = C.hasChoice();
})
