import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { registerUi } from './ui';
import { initAnimations } from './animations';

window.Alpine = Alpine;
Alpine.plugin(collapse);
registerUi(Alpine);

/* ---- lucide (lazy chunk, re-run when new <i data-lucide> nodes appear) ---- */
let lucideMod = null, iconTimer = null;
window.refreshIcons = () => {
    clearTimeout(iconTimer);
    iconTimer = setTimeout(async () => {
        lucideMod ??= await import('lucide');
        lucideMod.createIcons({ icons: lucideMod.icons, attrs: { 'stroke-width': 1.75 } });
    }, 16);
};

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    window.refreshIcons();
    new MutationObserver((muts) => {
        for (const m of muts) for (const n of m.addedNodes) {
            if (n.nodeType === 1 && (n.matches?.('i[data-lucide]') || n.querySelector?.('i[data-lucide]'))) return window.refreshIcons();
        }
    }).observe(document.body, { childList: true, subtree: true });

    try { initAnimations(); } catch (e) { console.error(e); document.documentElement.classList.add('no-motion'); }

    // flash messages -> toasts: <div data-flash data-type="success" data-message="..."></div>
    document.querySelectorAll('[data-flash]').forEach((el, i) => setTimeout(() => window.toast(el.dataset.type, el.dataset.message), 400 + i * 250));

    // loading state on submit buttons
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (f.hasAttribute('data-no-loading')) return;
        setTimeout(() => {
            if (e.defaultPrevented) return;
            f.querySelectorAll('button[type=submit]:not([data-no-loading]), input[type=submit]').forEach((b) => b.classList.add('is-loading'));
        }, 0);
    });
    window.addEventListener('pageshow', (e) => { if (e.persisted) document.querySelectorAll('.is-loading').forEach((b) => b.classList.remove('is-loading')); });
});

// Safety net: never leave content hidden if animations failed to boot.
setTimeout(() => { if (!document.body.dataset.motionReady) document.documentElement.classList.add('no-motion'); }, 5000);
document.addEventListener('DOMContentLoaded', () => { document.body.dataset.motionReady = '1'; });
