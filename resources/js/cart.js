/**
 * Global cart store ($store.cart). Every change is sent to the server, and the
 * server's recalculated cart (prices, totals, stock problems) replaces local state.
 * JavaScript never calculates the authoritative total.
 */
export const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function jsonRequest(method, url, body = null) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body ? JSON.stringify(body) : null,
        credentials: 'same-origin',
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        const error = new Error(firstError ?? data.message ?? 'Something went wrong. Please try again.');
        error.status = response.status;
        throw error;
    }

    return data;
}

export default {
    count: 0,
    items: [],
    subtotal: '',
    hasIssues: false,
    loaded: false,
    loading: false,
    busyItem: null,
    open: false,
    endpoints: {},

    boot(count, endpoints) {
        this.count = count;
        this.endpoints = endpoints;
    },

    apply(cart) {
        this.count = cart.count;
        this.items = cart.items;
        this.subtotal = cart.formatted_subtotal;
        this.hasIssues = cart.has_issues;
        this.loaded = true;
    },

    async load() {
        this.loading = true;

        try {
            this.apply((await jsonRequest('GET', this.endpoints.summary)).cart);
        } catch (error) {
            window.toast(error.message, 'error');
        } finally {
            this.loading = false;
        }
    },

    async openDrawer() {
        this.open = true;
        await this.load();
    },

    async add(productId, quantity = 1, { openDrawer = true } = {}) {
        this.loading = true;

        try {
            const data = await jsonRequest('POST', this.endpoints.items, { product_id: productId, quantity });
            this.apply(data.cart);
            this.trackCart('add_to_cart', data.cart.items.find((line) => line.product_id === productId), quantity);
            window.toast(data.message, 'success');

            if (openDrawer) {
                this.open = true;
            }

            return true;
        } catch (error) {
            window.toast(error.message, 'error');

            return false;
        } finally {
            this.loading = false;
        }
    },

    async update(itemId, quantity) {
        this.busyItem = itemId;

        try {
            this.apply((await jsonRequest('PATCH', `${this.endpoints.items}/${itemId}`, { quantity })).cart);
        } catch (error) {
            window.toast(error.message, 'error');
            await this.load();
        } finally {
            this.busyItem = null;
        }
    },

    async remove(itemId) {
        this.busyItem = itemId;
        const removed = this.items.find((line) => line.id === itemId);

        try {
            const data = await jsonRequest('DELETE', `${this.endpoints.items}/${itemId}`);
            this.trackCart('remove_from_cart', removed, removed?.quantity);
            this.apply(data.cart);
            window.toast(data.message, 'success');
        } catch (error) {
            window.toast(error.message, 'error');
        } finally {
            this.busyItem = null;
        }
    },

    trackCart(event, line, quantity) {
        if (line && window.analytics) {
            window.analytics.track(event, { currency: 'NGN', value: Number(line.unit_price) * quantity, items: [window.analytics.cartItem(line, quantity)] });
        }
    },

    async clear() {
        if (!window.confirm('Remove every item from your cart?')) {
            return;
        }

        this.loading = true;

        try {
            const data = await jsonRequest('DELETE', this.endpoints.clear);
            this.apply(data.cart);
            window.toast(data.message, 'success');
        } catch (error) {
            window.toast(error.message, 'error');
        } finally {
            this.loading = false;
        }
    },
};
