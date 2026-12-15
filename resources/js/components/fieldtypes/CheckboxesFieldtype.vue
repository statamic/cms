<template>
    <div>
        <CheckboxGroup v-model="values" :appearance="appearance" ref="checkboxes">
            <Checkbox
                v-for="(option, index) in options"
                :disabled="config.disabled"
                :id="`${id}_${index}`"
                :key="index"
                :label="option.label || option.value"
                :read-only="isReadOnly"
                :value="option.value"
            />
        </CheckboxGroup>
    </div>
</template>

<script>
import Fieldtype from './Fieldtype.vue';
import HasInputOptions from './HasInputOptions.js';
import { CheckboxGroup, Checkbox } from '@/components/ui';

export default {
    mixins: [Fieldtype, HasInputOptions],

    inject: {
        translateOptions: { default: true },
    },

    components: {
        CheckboxGroup,
        Checkbox,
    },

    data() {
        return {
            values: this.value || [],
        };
    },

    computed: {
        appearance() {
            if (this.config.appearance !== 'default') {
                return this.config.appearance;
            }

            return this.config.inline ? 'inline' : 'default';
        },

        options() {
            return this.normalizeInputOptions(this.meta.options || this.config.options, this.translateOptions);
        },

        replicatorPreview() {
            if (!this.showFieldPreviews) return;

            return this.values
                .map((value) => {
                    const option = this.options.find((o) => o.value === value);
                    return option ? option.label : value;
                })
                .join(', ');
        },
    },

    watch: {
        values(values, oldValues) {
            values = this.sortValues(values);

            if (JSON.stringify(values) === JSON.stringify(oldValues)) return;

            this.update(values);
        },

        value(value) {
            this.values = this.sortValues(value);
        },
    },

    methods: {
        focus() {
            this.$refs.checkboxes.focus();
        },

        sortValues(values) {
            if (!values) return [];

            return this.options.filter((opt) => values.includes(opt.value)).map((opt) => opt.value);
        },
    },
};
</script>
