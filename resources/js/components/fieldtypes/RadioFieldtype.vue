<template>
    <RadioGroup :appearance="appearance" :model-value="value" @update:model-value="update" ref="radio">
        <Radio
            v-for="(option, index) in options"
            :disabled="config.disabled"
            :id="`${id}_${index}`"
            :key="index"
            :label="option.label || option.value"
            :read-only="isReadOnly"
            :value="option.value"
        />
    </RadioGroup>
</template>

<script>
import Fieldtype from './Fieldtype.vue';
import HasInputOptions from './HasInputOptions.js';
import { RadioGroup, Radio } from '@/components/ui';

export default {
    mixins: [Fieldtype, HasInputOptions],

    inject: {
        translateOptions: { default: true },
    },

    components: {
        RadioGroup,
        Radio,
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

            var option = this.options.find((o) => o.value === this.value);
            return option ? option.label : this.value;
        },
    },

    methods: {
        focus() {
            this.$refs.radio.focus();
        },
    },
};
</script>
