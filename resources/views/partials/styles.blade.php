@once
{{-- Scoped to .consent so nothing leaks into the host app. Override any --consent-* variable to re-theme,
     or set the --ruvelo-* ones shared by every Ruvelo package. Without them it is the Ruvelo house style. --}}
<style{!! \Ruvelo\Consent\Consent::nonce($scriptNonce ?? null) !!} data-consent-styles>
.consent {
    /* Shades worked out from your --ruvelo-* colours. Each is only set when the colour it needs is,
       otherwise the house shade below is used. */
    --consent-from-subtle: color-mix(in srgb, var(--consent-ink) 3%, var(--ruvelo-bg));
    --consent-from-line: color-mix(in srgb, var(--consent-ink) 12%, var(--ruvelo-bg));
    --consent-from-switch-off: color-mix(in srgb, var(--consent-ink) 22%, var(--ruvelo-bg));
    --consent-from-text-2: color-mix(in srgb, var(--ruvelo-ink) 72%, var(--consent-bg));
    --consent-from-accent-ink: color-mix(in srgb, var(--ruvelo-accent) 80%, var(--consent-ink));
    --consent-from-accent-soft: color-mix(in srgb, var(--ruvelo-accent) 12%, var(--consent-bg));
    --consent-bg: var(--ruvelo-bg, #ffffff);
    --consent-subtle: var(--consent-from-subtle, #f8f8fc);
    --consent-line: var(--ruvelo-line, var(--consent-from-line, #e4e4ef));
    --consent-ink: var(--ruvelo-ink, #16162a);
    --consent-text-2: var(--ruvelo-muted, var(--consent-from-text-2, #4b4b63));
    --consent-accent: var(--ruvelo-accent, #3d4eff);
    --consent-accent-ink: var(--consent-from-accent-ink, #2b38d6);
    --consent-accent-soft: var(--consent-from-accent-soft, #eef0ff);
    --consent-on-accent: var(--ruvelo-on-accent, #ffffff);
    --consent-switch-off: var(--consent-from-switch-off, #c9c9d9);
    --consent-radius: var(--ruvelo-radius, 8px);
    --consent-radius-lg: calc(var(--consent-radius) * 1.75);
    --consent-font: var(--ruvelo-font, "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif);
    --consent-z: 2147483000;
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]):not(.light) .consent {
        --consent-bg: var(--ruvelo-bg, #11111c); --consent-subtle: var(--consent-from-subtle, #171725); --consent-line: var(--ruvelo-line, var(--consent-from-line, #2a2a3f));
        --consent-ink: var(--ruvelo-ink, #f1f1f8); --consent-text-2: var(--ruvelo-muted, var(--consent-from-text-2, #b6b6cc));
        --consent-accent: var(--ruvelo-accent, #8f9bff); --consent-accent-ink: var(--consent-from-accent-ink, #b3bbff); --consent-accent-soft: var(--consent-from-accent-soft, #1e2150);
        --consent-on-accent: var(--ruvelo-on-accent, #0b0b1a); --consent-switch-off: var(--consent-from-switch-off, #3a3a52);
    }
}
:root[data-theme="dark"] .consent, :root.dark .consent {
    --consent-bg: var(--ruvelo-bg, #11111c); --consent-subtle: var(--consent-from-subtle, #171725); --consent-line: var(--ruvelo-line, var(--consent-from-line, #2a2a3f));
    --consent-ink: var(--ruvelo-ink, #f1f1f8); --consent-text-2: var(--ruvelo-muted, var(--consent-from-text-2, #b6b6cc));
    --consent-accent: var(--ruvelo-accent, #8f9bff); --consent-accent-ink: var(--consent-from-accent-ink, #b3bbff); --consent-accent-soft: var(--consent-from-accent-soft, #1e2150);
    --consent-on-accent: var(--ruvelo-on-accent, #0b0b1a); --consent-switch-off: var(--consent-from-switch-off, #3a3a52);
}
.consent-banner, .consent-dialog { box-sizing: border-box; color: var(--consent-ink); background: var(--consent-bg); border: 1px solid var(--consent-line); font: 400 15px/1.6 var(--consent-font); text-align: left; }
.consent *, .consent *::before, .consent *::after { box-sizing: border-box; }
.consent [hidden] { display: none !important; }
.consent-banner { position: fixed; z-index: var(--consent-z); left: 16px; right: 16px; bottom: 16px; max-width: 40rem; margin: 0 auto; padding: 1.25rem; border-radius: var(--consent-radius-lg); box-shadow: 0 12px 40px -12px rgba(22, 22, 42, .35); }
.consent-title { margin: 0 0 .35rem; font: 600 1.05rem/1.3 var(--consent-font); letter-spacing: -.02em; color: var(--consent-ink); }
.consent-text { margin: 0; color: var(--consent-text-2); font-size: .9rem; }
.consent a { color: var(--consent-accent); text-decoration: underline; text-underline-offset: 3px; }
.consent-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
.consent-btn { flex: 1 1 8rem; display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: .6rem 1rem; font: 500 .9rem/1 var(--consent-font); color: var(--consent-on-accent); background: var(--consent-accent); border: 1px solid var(--consent-accent); border-radius: var(--consent-radius); cursor: pointer; }
.consent-btn:hover { background: var(--consent-accent-ink); border-color: var(--consent-accent-ink); }
.consent :focus-visible { outline: 2px solid var(--consent-accent); outline-offset: 2px; }
.consent-dialog { width: calc(100% - 32px); max-width: 34rem; max-height: calc(100% - 32px); padding: 0; border-radius: var(--consent-radius-lg); overflow: auto; }
.consent-dialog::backdrop { background: rgba(11, 11, 26, .5); }
.consent-form { margin: 0; padding: 1.25rem; }
.consent-dialog-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.consent-close { display: inline-grid; place-items: center; flex: none; width: 2.75rem; height: 2.75rem; margin: -.6rem -.6rem 0 0; padding: 0; color: var(--consent-text-2); background: none; border: 0; border-radius: var(--consent-radius); cursor: pointer; }
.consent-close:hover { background: var(--consent-subtle); color: var(--consent-ink); }
.consent-list { list-style: none; margin: 1rem 0 0; padding: 0; border-top: 1px solid var(--consent-line); }
.consent-item { padding: .85rem 0; border-bottom: 1px solid var(--consent-line); }
.consent-item-head { display: flex; align-items: center; gap: .6rem; }
.consent-label { font-weight: 600; color: var(--consent-ink); cursor: pointer; }
.consent-badge { padding: .1rem .55rem; border-radius: 999px; background: var(--consent-accent-soft); color: var(--consent-accent-ink); font-size: .75rem; font-weight: 500; }
.consent-item-text { margin: .25rem 0 0; color: var(--consent-text-2); font-size: .85rem; }
.consent-gpc { color: var(--consent-ink); }
.consent-switch { appearance: none; -webkit-appearance: none; flex: none; position: relative; width: 2.5rem; height: 1.5rem; margin: 0 0 0 auto; border-radius: 999px; background: var(--consent-switch-off); cursor: pointer; transition: background .15s; }
.consent-switch::after { content: ""; position: absolute; top: .1875rem; left: .1875rem; width: 1.125rem; height: 1.125rem; border-radius: 50%; background: #fff; transition: transform .15s; }
.consent-switch:checked { background: var(--consent-accent); }
.consent-switch:checked::after { transform: translateX(1rem); }
.consent-switch:disabled { opacity: .55; cursor: not-allowed; }
.consent-settings-link { padding: 0; font: inherit; color: inherit; background: none; border: 0; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
@media (prefers-reduced-motion: reduce) { .consent-switch, .consent-switch::after { transition: none; } }
</style>
@endonce
