/**
 * Product type editor: add, remove and reorder specification field definitions.
 */
export default (config) => ({
    fields: (config.fields ?? []).map((field, index) => ({ key: index, ...field })),
    fieldTypes: config.fieldTypes ?? {},
    nextKey: (config.fields ?? []).length,

    addField() {
        this.fields.push({ key: this.nextKey++, id: null, label: '', field_type: 'text', unit: '', group: 'General', is_required: false, status: 'active', options: '' });
        this.$nextTick(() => this.$refs.fieldList?.querySelector('li:last-child input')?.focus());
    },

    removeField(index) {
        this.fields.splice(index, 1);
    },

    move(index, offset) {
        const target = index + offset;

        if (target < 0 || target >= this.fields.length) {
            return;
        }

        const [field] = this.fields.splice(index, 1);
        this.fields.splice(target, 0, field);
    },

    hasUnit(field) {
        return ['number', 'decimal', 'measurement'].includes(field.field_type);
    },

    hasOptions(field) {
        return ['select', 'multi_select'].includes(field.field_type);
    },
});
