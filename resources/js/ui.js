/* Alpine stores/components shared by every layout. */
export function registerUi(Alpine) {
    // ---- Toasts: window.toast('success'|'error'|'info'|'warning', message, timeoutMs?) ----
    Alpine.store('toasts', {
        items: [],
        _id: 0,
        push(type, message, timeout = 4500) {
            const id = ++this._id;
            this.items.push({ id, type, message });
            if (this.items.length > 4) this.items.shift();
            if (timeout) setTimeout(() => this.dismiss(id), timeout);
            return id;
        },
        dismiss(id) { this.items = this.items.filter((t) => t.id !== id); },
    });
    window.toast = (type, message, timeout) => {
        if (message === undefined) { message = type; type = 'info'; }
        return Alpine.store('toasts').push(type, message, timeout);
    };

    // ---- Cart store + drawer data ----
    Alpine.store('cart', {
        open: false,
        loading: false,
        loaded: false,
        items: [],
        subtotal: null,
        count: Number(document.querySelector('[data-cart-count]')?.dataset.cartCount || 0),
        async refresh() {
            this.loading = true;
            try {
                const d = await window.api.get('/cart/mini', null, { silent: true });
                this.items = d.items || [];
                this.subtotal = d.subtotal_formatted ?? d.subtotal ?? null;
                this.count = Number(d.count ?? this.items.reduce((s, i) => s + Number(i.qty || 1), 0));
            } catch (_) {
                this.items = [];
            } finally {
                this.loading = false; this.loaded = true;
            }
        },
        async show() { this.open = true; await this.refresh(); },
        setCount(n) { this.count = Number(n) || 0; },
    });
    // Public helper: window.cart.added(count?) after an add-to-cart request
    window.cart = {
        added(count) { const s = Alpine.store('cart'); if (count !== undefined) s.setCount(count); s.show(); },
        refresh: () => Alpine.store('cart').refresh(),
    };
    Alpine.store('wishlist', { count: Number(document.querySelector('[data-wishlist-count]')?.dataset.wishlistCount || 0) });

    // ---- Wishlist heart: <button data-wishlist data-type="bike|product" data-id="1"> ----
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-wishlist]');
        if (!btn) return;
        e.preventDefault(); e.stopPropagation();
        if (btn.dataset.busy) return;
        btn.dataset.busy = '1';
        try {
            const d = await window.api.post(btn.dataset.url || '/wishlist/toggle', { type: btn.dataset.type, id: Number(btn.dataset.id) });
            const on = !!(d.wishlisted ?? d.active);
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            if (d.count !== undefined) Alpine.store('wishlist').count = d.count;
            window.toast(on ? 'success' : 'info', d.message || (on ? 'Added to wishlist' : 'Removed from wishlist'));
        } catch (_) { /* api already toasted */ } finally { delete btn.dataset.busy; }
    });

    // ---- Generic AJAX add-to-cart: <button data-add-to-cart data-url="/cart/add" data-type="product" data-id="1" data-qty="1"> ----
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-add-to-cart]');
        if (!btn) return;
        e.preventDefault();
        btn.classList.add('is-loading');
        try {
            const d = await window.api.post(btn.dataset.url || '/cart/add', { id: Number(btn.dataset.id), type: btn.dataset.type || 'product', qty: Number(btn.dataset.qty || 1) });
            window.toast('success', d.message || 'Added to cart');
            window.cart.added(d.count);
        } catch (_) { /* toasted */ } finally { btn.classList.remove('is-loading'); }
    });

    // ---- Confirm-delete helper component: x-data="confirmDelete" ----
    Alpine.data('navbar', () => ({
        scrolled: false, mobile: false, userMenu: false, search: false, mega: null,
        init() {
            const on = () => { this.scrolled = window.scrollY > 24; };
            on(); window.addEventListener('scroll', on, { passive: true });
            this.$watch('mobile', (v) => document.documentElement.classList.toggle('overflow-hidden', v));
        },
    }));
    Alpine.data('adminShell', () => ({
        sidebar: false, collapsed: localStorage.getItem('admin.collapsed') === '1',
        toggleCollapse() { this.collapsed = !this.collapsed; localStorage.setItem('admin.collapsed', this.collapsed ? '1' : '0'); },
    }));
    Alpine.data('notificationCenter', (unread = 0) => ({
        open: false, unread,
        async markAll(url) {
            try { await window.api.post(url, {}, { silent: true }); this.unread = 0; document.querySelectorAll('[data-notif-unread]').forEach((e) => e.remove()); } catch (_) {}
        },
    }));
}
