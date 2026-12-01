/**
 * Live search suggestions for the storefront search bars.
 * Fetches from the server after a short pause in typing; Enter still submits the form.
 */
export default (config) => ({
    query: config.query ?? '',
    endpoint: config.endpoint,
    open: false,
    loading: false,
    products: [],
    categories: [],
    active: -1,
    controller: null,

    get items() {
        return [...this.products, ...this.categories];
    },

    async fetchSuggestions() {
        const term = this.query.trim();

        if (term.length < 2) {
            this.products = [];
            this.categories = [];
            this.open = false;

            return;
        }

        this.controller?.abort();
        this.controller = new AbortController();
        this.loading = true;

        try {
            const response = await fetch(`${this.endpoint}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: this.controller.signal,
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.products = data.products;
            this.categories = data.categories;
            this.active = -1;
            this.open = true;
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.open = false;
            }
        } finally {
            this.loading = false;
        }
    },

    move(offset) {
        if (!this.open || !this.items.length) {
            return;
        }

        this.active = (this.active + offset + this.items.length) % this.items.length;
    },

    choose(event) {
        if (this.open && this.active >= 0 && this.items[this.active]) {
            event.preventDefault();
            window.location.href = this.items[this.active].url;
        }
    },

    close() {
        this.open = false;
        this.active = -1;
    },
});
