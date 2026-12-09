<template>
    <td class="grid-cell" :class="classes" :width="width">
        <Field :config="field" :inline="false" />
    </td>
</template>

<script>
import { PublishField as Field } from '@ui';

export default {
    components: {
        Field,
    },

    props: {
        field: {
            type: Object,
            required: true,
        },
        value: {},
    },

    computed: {
        classes() {
            return [this.fieldtypeComponent, this.field.classes, { 'has-sets': this.hasSets }];
        },

        // From the saved value, so the column has room before the editor loads
        hasSets() {
            if (!Array.isArray(this.value)) return false;
            if (this.field.type === 'bard') return this.value.some((node) => node.type === 'set');

            return this.field.type === 'replicator' && this.value.length > 0;
        },

        fieldtypeComponent() {
            return `${this.field.component || this.field.type}-fieldtype`;
        },

        width() {
            if (this.field.width) {
                return this.field.width + '%';
            }
        },
    },
};
</script>
