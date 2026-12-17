import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Swiper from 'swiper/bundle';
import 'swiper/css/bundle';

gsap.registerPlugin(ScrollTrigger);
window.gsap = gsap;
window.Swiper = Swiper;

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const touch = window.matchMedia('(hover: none), (pointer: coarse)').matches;
const root = document.documentElement;
const qa = (s, c = document) => Array.from(c.querySelectorAll(s));

function revealAll() {
    root.classList.add('no-motion');
}

/* ---------- split text: [data-split] -> words in masked spans ---------- */
function splitWords(el) {
    if (el.dataset.splitDone) return [];
    el.dataset.splitDone = '1';
    const walk = (node, out) => {
        node.childNodes.forEach((n) => {
            if (n.nodeType === 3) {
                n.textContent.split(/(\s+)/).forEach((w) => {
                    if (!w) return;
                    if (/^\s+$/.test(w)) { out.appendChild(document.createTextNode(' ')); return; }
                    const wrap = document.createElement('span');
                    wrap.className = 'split-line'; wrap.style.display = 'inline-block';
                    const inner = document.createElement('span'); inner.textContent = w; inner.style.display = 'inline-block';
                    wrap.appendChild(inner); out.appendChild(wrap);
                });
            } else if (n.nodeType === 1 && n.tagName !== 'BR') {
                const clone = n.cloneNode(false); walk(n, clone); out.appendChild(clone);
            } else out.appendChild(n.cloneNode(true));
        });
    };
    const frag = document.createElement('div');
    walk(el, frag);
    el.setAttribute('aria-label', el.textContent.trim());
    el.innerHTML = frag.innerHTML;
    return qa('.split-line > span', el);
}

function initHero() {
    qa('[data-hero]').forEach((hero) => {
        const lines = qa('.split-line > span', hero);
        const fades = qa('[data-hero-fade]', hero);
        const tl = gsap.timeline({ defaults: { ease: 'expo.out' }, delay: 0.15 });
        const bg = hero.querySelector('[data-hero-bg]');
        if (bg) tl.fromTo(bg, { scale: 1.18 }, { scale: 1, duration: 2.2, ease: 'power2.out' }, 0);
        if (lines.length) tl.fromTo(lines, { yPercent: 115, opacity: 1 }, { yPercent: 0, opacity: 1, duration: 1.3, stagger: 0.12 }, 0.2);
        if (fades.length) tl.fromTo(fades, { y: 28, opacity: 0 }, { y: 0, opacity: 1, duration: 1, stagger: 0.12 }, 0.7);
    });
}

function initSplit() {
    qa('[data-split]').forEach((el) => {
        const words = splitWords(el);
        if (!words.length) return;
        gsap.from(words, {
            yPercent: 110, duration: 1, ease: 'expo.out', stagger: 0.04,
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });
}

function initReveal() {
    // Group siblings so a [data-reveal-group] container staggers its children.
    qa('[data-reveal-group]').forEach((g) => {
        const kids = Array.from(g.children);
        kids.forEach((k) => k.classList.add('reveal'));
        ScrollTrigger.create({
            trigger: g, start: 'top 85%', once: true,
            onEnter: () => gsap.to(kids, { opacity: 1, y: 0, duration: 0.9, ease: 'expo.out', stagger: Number(g.dataset.stagger || 0.08), clearProps: 'transform' , onComplete: () => kids.forEach((k) => k.classList.add('is-visible')) }),
        });
    });
    const singles = qa('.reveal, [data-reveal]').filter((el) => !el.closest('[data-reveal-group]') && !el.parentElement?.hasAttribute('data-reveal-group'));
    singles.forEach((el) => el.classList.add('reveal'));
    if (!singles.length) return;
    ScrollTrigger.batch(singles, {
        start: 'top 90%', once: true,
        onEnter: (batch) => gsap.to(batch, { opacity: 1, y: 0, duration: 0.9, ease: 'expo.out', stagger: 0.09, onComplete: () => batch.forEach((b) => { b.classList.add('is-visible'); b.style.transform = ''; }) }),
    });

    // Image clip-path reveal
    qa('.reveal-img').forEach((wrap) => {
        const img = wrap.querySelector('img');
        const tl = gsap.timeline({ scrollTrigger: { trigger: wrap, start: 'top 85%', once: true } });
        tl.to(wrap, { clipPath: 'inset(0% 0 0% 0)', duration: 1.3, ease: 'expo.inOut' });
        if (img) tl.fromTo(img, { scale: 1.25 }, { scale: 1, duration: 1.6, ease: 'expo.out' }, 0);
    });
}

function initParallax() {
    if (touch) return;
    qa('[data-parallax]').forEach((el) => {
        const speed = parseFloat(el.dataset.parallax) || 0.2;
        // Travel from -speed up to 0, never from 0 down to +speed. Parallax layers are
        // top-aligned with their extra height BELOW (e.g. h-[115%]), so any downward
        // shift bares a strip of page background at the top of the section — and the
        // hero, already on screen at load, starts this tween half-way through, which
        // left a ~60px black band under the navbar. Starting above and settling into
        // place keeps both edges covered for the whole scroll.
        gsap.fromTo(el, { yPercent: -speed * 100 }, {
            yPercent: 0, ease: 'none',
            scrollTrigger: { trigger: el.closest('section') || el, start: 'top bottom', end: 'bottom top', scrub: true },
        });
    });
}

function initCounters() {
    qa('[data-counter]').forEach((el) => {
        const target = parseFloat(el.dataset.counter) || 0;
        const dec = parseInt(el.dataset.decimals || '0', 10);
        const pre = el.dataset.prefix || '', suf = el.dataset.suffix || '';
        const fmt = (v) => pre + v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf;
        const obj = { v: 0 };
        el.textContent = fmt(0);
        ScrollTrigger.create({
            trigger: el, start: 'top 92%', once: true,
            onEnter: () => gsap.to(obj, { v: target, duration: 2.2, ease: 'power3.out', onUpdate: () => { el.textContent = fmt(obj.v); } }),
        });
    });
}

function initMicro() {
    // ripple on buttons
    document.addEventListener('pointerdown', (e) => {
        const b = e.target.closest('.btn-primary, .btn-ghost, .btn-dark');
        if (!b) return;
        const r = b.getBoundingClientRect(), size = Math.max(r.width, r.height);
        const dot = document.createElement('span');
        dot.className = 'btn-ripple-dot';
        dot.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - r.left - size / 2}px;top:${e.clientY - r.top - size / 2}px`;
        b.appendChild(dot); setTimeout(() => dot.remove(), 650);
    });
    if (touch) return;
    qa('[data-magnetic]').forEach((el) => {
        const xTo = gsap.quickTo(el, 'x', { duration: 0.5, ease: 'power3' });
        const yTo = gsap.quickTo(el, 'y', { duration: 0.5, ease: 'power3' });
        el.addEventListener('mousemove', (e) => {
            const r = el.getBoundingClientRect();
            xTo((e.clientX - (r.left + r.width / 2)) * 0.3);
            yTo((e.clientY - (r.top + r.height / 2)) * 0.3);
        });
        el.addEventListener('mouseleave', () => { xTo(0); yTo(0); });
    });
}

function initSwipers() {
    qa('[data-swiper]').forEach((el) => {
        if (el.swiper) return;
        let cfg = {};
        try { cfg = JSON.parse(el.dataset.swiper || '{}'); } catch (_) { /* ignore */ }
        const wrap = el.closest('[data-swiper-wrap]') || el.parentElement;
        const opts = { speed: 700, grabCursor: true, watchOverflow: true, ...cfg };
        if (cfg.pagination === true) opts.pagination = { el: wrap.querySelector('.swiper-pagination'), clickable: true };
        if (cfg.navigation === true) opts.navigation = { nextEl: wrap.querySelector('.swiper-button-next'), prevEl: wrap.querySelector('.swiper-button-prev') };
        if (cfg.autoplay === true && !reduced) opts.autoplay = { delay: 5500, disableOnInteraction: false, pauseOnMouseEnter: true };
        else if (cfg.autoplay === true || reduced) delete opts.autoplay;
        new Swiper(el, opts);
    });
}

function initPageTransitions() {
    if (reduced || document.body.dataset.noTransition !== undefined) return;
    window.addEventListener('pageshow', () => document.body.classList.remove('page-leaving'));
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
        if (/^(mailto|tel|javascript):/.test(a.getAttribute('href'))) return;
        e.preventDefault();
        document.body.classList.add('page-leaving');
        setTimeout(() => { window.location.href = a.href; }, 200);
    });
}

/* Skeleton helper: window.withSkeleton(container, asyncFn, {count, height, cls}) */
window.withSkeleton = async (container, fn, { count = 3, height = 'h-24', cls = '' } = {}) => {
    const prev = container.innerHTML;
    container.innerHTML = Array.from({ length: count }, () => `<div class="skeleton ${height} ${cls}"></div>`).join('');
    try { return await fn(); } finally { if (container.querySelector('.skeleton')) container.innerHTML = prev; }
};

export function initAnimations() {
    initSwipers();
    initMicro();
    initPageTransitions();
    if (reduced) {
        revealAll();
        qa('[data-counter]').forEach((el) => { el.textContent = (el.dataset.prefix || '') + Number(el.dataset.counter).toLocaleString('en-US') + (el.dataset.suffix || ''); });
        return;
    }
    initHero();
    initSplit();
    initReveal();
    initParallax();
    initCounters();
    window.addEventListener('load', () => ScrollTrigger.refresh());
}
export { gsap, ScrollTrigger };
