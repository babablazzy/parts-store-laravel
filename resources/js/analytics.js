/**
 * Google Analytics 4 / Tag Manager, loaded only after the visitor accepts
 * analytics cookies (the choice is remembered in this browser).
 *
 * Ecommerce events never include names, emails, phone numbers, addresses or
 * payment details: only product ids (SKUs), names, prices and quantities.
 * Page-level events are rendered by the server as
 * <div data-analytics-event='{"name": ..., "params": ...}'> and sent once.
 */
const CONSENT_KEY = 'analytics-consent';

const config = (() => {
    const meta = document.querySelector('meta[name="analytics"]');

    return meta ? { ga4: meta.dataset.ga4 || null, gtm: meta.dataset.gtm || null } : null;
})();

let loaded = false;

function storedConsent() {
    try {
        return localStorage.getItem(CONSENT_KEY);
    } catch {
        return null;
    }
}

function loadScript(src) {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    document.head.appendChild(script);
}

function load() {
    if (loaded || !config) {
        return;
    }

    loaded = true;
    window.dataLayer = window.dataLayer || [];

    if (config.gtm) {
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
        loadScript(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(config.gtm)}`);
    } else if (config.ga4) {
        window.gtag = function gtag() {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('config', config.ga4, { anonymize_ip: true });
        loadScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(config.ga4)}`);
    }

    sendPageEvents();
}

function sendPageEvents() {
    document.querySelectorAll('[data-analytics-event]').forEach((element) => {
        if (element.dataset.analyticsSent) {
            return;
        }

        element.dataset.analyticsSent = '1';

        try {
            const { name, params } = JSON.parse(element.dataset.analyticsEvent);
            track(name, params);
        } catch {
            // Ignore malformed event markup.
        }
    });
}

export function hasConsent() {
    return storedConsent() === 'granted';
}

export function track(name, params = {}) {
    if (!config || !loaded || !hasConsent()) {
        return;
    }

    if (config.gtm) {
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({ event: name, ecommerce: params });
    } else if (window.gtag) {
        window.gtag('event', name, params);
    }
}

export function setConsent(granted) {
    try {
        localStorage.setItem(CONSENT_KEY, granted ? 'granted' : 'denied');
    } catch {
        // Private browsing: the choice lasts for this page only.
    }

    if (granted) {
        load();
    }
}

/**
 * Item in GA4 ecommerce format from a cart line (as returned by the cart API).
 */
export function cartItem(line, quantity = line.quantity) {
    return {
        item_id: line.sku,
        item_name: line.name,
        item_brand: line.brand ?? undefined,
        price: Number(line.unit_price),
        quantity,
    };
}

export function init() {
    if (config && hasConsent()) {
        load();
    }
}

export const consentBanner = () => ({
    visible: false,
    init() {
        this.visible = config !== null && storedConsent() === null;
    },
    accept() {
        setConsent(true);
        this.visible = false;
    },
    decline() {
        setConsent(false);
        this.visible = false;
    },
});
