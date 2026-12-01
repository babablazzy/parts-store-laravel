/**
 * Product create/edit form.
 * - Renders only the specification fields of the selected product type.
 * - Manages compatibility rows.
 * - Manages existing images (order, alt text, removal, primary) and previews new uploads.
 * All values are re-validated on the server.
 */
export default (config) => ({
    typeId: config.typeId ? String(config.typeId) : '',
    definitions: config.definitions ?? {},
    values: config.values ?? {},
    errors: config.errors ?? {},
    compatibilities: config.compatibilities ?? [],
    images: config.images ?? [],
    newImages: [],
    primary: config.primary ?? null,
    name: config.name ?? '',
    slug: config.slug ?? '',
    slugTouched: Boolean(config.slug),

    init() {
        if (!this.primary && this.images.length) {
            this.primary = `existing-${this.images[0].id}`;
        }
    },

    get fields() {
        return this.definitions[this.typeId] ?? [];
    },

    get groupedFields() {
        const groups = {};

        for (const field of this.fields) {
            (groups[field.group] ??= []).push(field);
        }

        return Object.entries(groups).map(([name, fields]) => ({ name, fields }));
    },

    valueFor(field) {
        const value = this.values[field.id]?.value;

        if (field.type === 'multi_select') {
            return Array.isArray(value) ? value : [];
        }

        return value ?? '';
    },

    unitFor(field) {
        return this.values[field.id]?.unit ?? field.unit ?? '';
    },

    errorFor(field) {
        return this.errors[`specifications.${field.id}.value`]?.[0] ?? null;
    },

    isChecked(field, option) {
        return this.valueFor(field).includes(option);
    },

    suggestSlug() {
        if (this.slugTouched) {
            return;
        }

        this.slug = this.name
            .toLowerCase()
            .replace(/µ/g, 'u')
            .normalize('NFKD')
            .replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    },

    addCompatibility() {
        this.compatibilities.push({ manufacturer: '', equipment_type: '', model_number: '', panel_model: '', chassis_number: '', board_number: '', notes: '' });
    },

    removeCompatibility(index) {
        this.compatibilities.splice(index, 1);
    },

    moveImage(index, offset) {
        const target = index + offset;

        if (target < 0 || target >= this.images.length) {
            return;
        }

        const [image] = this.images.splice(index, 1);
        this.images.splice(target, 0, image);
    },

    toggleRemove(image) {
        image.remove = !image.remove;

        if (image.remove && this.primary === `existing-${image.id}`) {
            const next = this.images.find((candidate) => !candidate.remove);
            this.primary = next ? `existing-${next.id}` : (this.newImages.length ? 'new-0' : null);
        }
    },

    previewNewImages(event) {
        this.newImages.forEach((image) => URL.revokeObjectURL(image.url));
        this.newImages = Array.from(event.target.files).map((file) => ({ name: file.name, url: URL.createObjectURL(file), alt: '' }));

        if (!this.primary && this.newImages.length) {
            this.primary = 'new-0';
        }
    },

    removeNewImage(index) {
        const input = this.$refs.newImagesInput;
        const transfer = new DataTransfer();

        Array.from(input.files).forEach((file, position) => {
            if (position !== index) {
                transfer.items.add(file);
            }
        });

        input.files = transfer.files;
        URL.revokeObjectURL(this.newImages[index].url);
        this.newImages.splice(index, 1);

        if (this.primary?.startsWith('new-')) {
            this.primary = this.images.find((image) => !image.remove) ? `existing-${this.images.find((image) => !image.remove).id}` : (this.newImages.length ? 'new-0' : null);
        }
    },
});
