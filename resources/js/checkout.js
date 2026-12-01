import { jsonRequest } from './cart';

/**
 * Multi-step checkout (contact → address → delivery → review & pay).
 * Steps are one native form, so the final submit works like any form post and
 * server validation errors come back with old input. Every amount on screen
 * comes from the server's quote endpoint; nothing is calculated here.
 */
export default ({ quoteUrl, initial, summary, savedAddresses = [], errorFields = [] }) => ({
    step: 1,
    steps: ['Contact', 'Address', 'Delivery', 'Review & pay'],
    form: initial,
    summary,
    savedAddresses,
    selectedAddressId: '',
    couponInput: initial.coupon_code ?? '',
    quoting: false,
    submitting: false,
    stepError: '',
    timer: null,

    init() {
        const stepOf = {
            first_name: 1, last_name: 1, email: 1, phone: 1,
            country_code: 2, state: 2, city: 2, postal_code: 2, street_address: 2, address_line_2: 2, delivery_instructions: 2, billing: 2,
            shipping_method_id: 3,
        };
        const firstErrorStep = errorFields.map((field) => stepOf[field.split('.')[0]] ?? 4).sort()[0];

        if (firstErrorStep) {
            this.step = firstErrorStep;
        } else if (!this.form.street_address && this.savedAddresses.length) {
            const preferred = this.savedAddresses.find((address) => address.is_default_shipping) ?? this.savedAddresses[0];
            this.useAddress(String(preferred.id));
        }

        if (this.form.country_code) {
            this.quote();
        }

        this.$watch('form.country_code', () => this.quoteSoon());
        this.$watch('form.state', () => this.quoteSoon(600));
    },

    useAddress(id) {
        this.selectedAddressId = id;
        const address = this.savedAddresses.find((candidate) => String(candidate.id) === String(id));

        if (!address) {
            return;
        }

        const [first, ...rest] = (address.recipient_name ?? '').split(' ');
        this.form.first_name ||= first ?? '';
        this.form.last_name ||= rest.join(' ');
        this.form.phone ||= address.phone ?? '';
        Object.assign(this.form, {
            country_code: address.country_code,
            state: address.state,
            city: address.city,
            postal_code: address.postal_code ?? '',
            street_address: address.street_address,
            address_line_2: address.address_line_2 ?? '',
        });
    },

    quoteSoon(delay = 250) {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.quote(), delay);
    },

    async quote() {
        this.quoting = true;

        try {
            const data = await jsonRequest('POST', quoteUrl, {
                country_code: this.form.country_code || null,
                state: this.form.state || null,
                shipping_method_id: this.form.shipping_method_id || null,
                coupon_code: this.form.coupon_code || null,
                email: this.form.email || null,
            });
            this.summary = data.summary;

            const options = this.summary.shipping_options;
            const stillOffered = options.some((option) => String(option.id) === String(this.form.shipping_method_id));

            if (!stillOffered) {
                this.form.shipping_method_id = options.length === 1 ? String(options[0].id) : '';

                if (this.form.shipping_method_id) {
                    return this.quote();
                }
            }

            if (this.form.coupon_code && this.summary.coupon_error) {
                window.toast(this.summary.coupon_error, 'warning');
                this.form.coupon_code = '';
            }
        } catch (error) {
            window.toast(error.message, 'error');
        } finally {
            this.quoting = false;
        }
    },

    chooseShipping(id) {
        this.form.shipping_method_id = String(id);
        this.quote().then(() => this.trackStep('add_shipping_info', { shipping_tier: this.summary.shipping_options.find((option) => String(option.id) === String(id))?.name }));
    },

    trackStep(event, extra = {}) {
        window.analytics?.track(event, {
            currency: this.summary.currency,
            items: this.summary.lines.map((line) => ({ item_id: line.sku, item_name: line.name, price: Number(line.unit_price), quantity: line.quantity })),
            ...extra,
        });
    },

    applyCoupon() {
        this.form.coupon_code = this.couponInput.trim().toUpperCase();
        this.quote().then(() => {
            if (this.form.coupon_code && !this.summary.coupon_error) {
                window.toast(`Coupon ${this.form.coupon_code} applied.`, 'success');
            }
        });
    },

    removeCoupon() {
        this.form.coupon_code = '';
        this.couponInput = '';
        this.quote();
    },

    /**
     * Light checks so customers see problems before the last step; the server validates everything again.
     */
    validate(step) {
        const required = {
            1: ['first_name', 'last_name', 'email', 'phone'],
            2: ['country_code', 'state', 'city', 'street_address'],
            3: ['shipping_method_id'],
        }[step] ?? [];
        const missing = required.filter((field) => !String(this.form[field] ?? '').trim());

        if (step === 1 && this.form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email)) {
            return 'Enter a valid email address.';
        }

        if (step === 3 && !this.summary.shipping_options.length) {
            return 'We do not deliver to this address yet. Contact us and we will arrange delivery.';
        }

        return missing.length ? (step === 3 ? 'Choose a delivery method.' : 'Please fill in all required fields.') : '';
    },

    go(target) {
        if (target > this.step) {
            for (let step = this.step; step < target; step++) {
                const problem = this.validate(step);

                if (problem) {
                    this.step = step;
                    this.stepError = problem;
                    return;
                }
            }
        }

        this.stepError = '';
        this.step = target;
        this.$nextTick(() => this.$refs.stepTop?.scrollIntoView({ behavior: 'smooth', block: 'start' }));

        if (target === 3 || target === 4) {
            this.quote();
        }
    },

    submit(event) {
        for (let step = 1; step <= 3; step++) {
            const problem = this.validate(step);

            if (problem) {
                event.preventDefault();
                this.step = step;
                this.stepError = problem;
                return;
            }
        }

        if (this.summary.has_blocking_issues) {
            event.preventDefault();
            this.stepError = 'Some items in your cart are no longer available in the quantity you chose.';
            return;
        }

        this.submitting = true;
        this.trackStep('add_payment_info', { payment_type: 'flutterwave' });
    },
});
