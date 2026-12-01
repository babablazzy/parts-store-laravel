import Alpine from 'alpinejs';
import * as analytics from './analytics';
import productForm from './admin/product-form';
import productTypeForm from './admin/product-type-form';
import cartStore from './cart';
import checkoutForm from './checkout';
import searchSuggestions from './search-suggestions';
import supportChat from './support-chat';
import wishlistToggle from './wishlist-toggle';

/**
 * Show a toast from anywhere: window.toast('Saved', 'success')
 * or from Alpine: $dispatch('toast', { message: 'Saved', type: 'success' })
 */
window.toast = (message, type = 'info') => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
};

window.analytics = analytics;
analytics.init();

Alpine.store('cart', cartStore);
Alpine.data('consentBanner', analytics.consentBanner);
Alpine.data('checkoutForm', checkoutForm);
Alpine.data('productForm', productForm);
Alpine.data('productTypeForm', productTypeForm);
Alpine.data('searchSuggestions', searchSuggestions);
Alpine.data('supportChat', supportChat);
Alpine.data('wishlistToggle', wishlistToggle);

window.Alpine = Alpine;

Alpine.start();

// Echo (live chat) is loaded on demand by support-chat.js, so other pages don't download it.
