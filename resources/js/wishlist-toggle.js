import { jsonRequest } from './cart';

/**
 * Heart button on product pages. Guests get a sign-in prompt (the server answers 401).
 */
export default ({ productId, saved, url }) => ({
    saved,
    busy: false,

    async toggle() {
        this.busy = true;

        try {
            const data = await jsonRequest('POST', url, { product_id: productId });
            this.saved = data.saved;
            window.toast(data.message, 'success');
        } catch (error) {
            if (error.status === 401 || error.status === 419) {
                this.$dispatch('open-modal', 'sign-in-prompt');
            } else {
                window.toast(error.message, 'error');
            }
        } finally {
            this.busy = false;
        }
    },
});
