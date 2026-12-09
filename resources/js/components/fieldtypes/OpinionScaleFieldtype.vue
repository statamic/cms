<script setup>
import Fieldtype from '@/components/fieldtypes/fieldtype.js';
import { __ } from '@/bootstrap/globals';
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef } from 'vue';

const emit = defineEmits(Fieldtype.emits);
const props = defineProps(Fieldtype.props);
const { expose, update, isReadOnly, name } = Fieldtype.use(emit, props);
defineExpose(expose);

const optionClasses = [
    'relative flex size-9 shrink-0 cursor-pointer items-center justify-center',
    'rounded-md border shadow-ui-xs text-xs font-medium',
    'border-gray-300 bg-white text-gray-800 hover:bg-gray-50',
    'dark:border-gray-700 dark:bg-gray-925 dark:text-gray-200 dark:hover:bg-gray-925',
    'peer-checked:border-primary peer-checked:ring-[1px] peer-checked:ring-primary',
    'peer-focus-visible:focus-outline peer-focus-visible:transition-none',
];

const min = computed(() => props.config.min ?? 0);
const max = computed(() => props.config.max ?? 10);
const selectedValue = computed(() => (props.value === null || props.value === undefined || props.value === '' ? null : Number(props.value)));
const isDisabled = computed(() => props.config.disabled || isReadOnly.value);
const ariaLabel = computed(() => __(props.config.display ?? 'Opinion scale'));
const hasLabels = computed(() => Boolean(props.config.low_label || props.config.middle_label || props.config.high_label));
const labelsId = useId();

// Too wide for one row? Then two even rows if they fit (else free wrapping), and the labels become a legend
const containerWidth = ref(Infinity);
const rem = (value) => value * (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16);
const rowWidth = (count) => rem(count * 2.25 + (count - 1) * 0.5); // size-9 buttons, gap-2
const count = computed(() => props.meta.scaleValues?.length ?? 0);
const wrapped = computed(() => containerWidth.value < rowWidth(count.value));
const columns = computed(() => {
    const half = Math.ceil(count.value / 2);
    return wrapped.value && containerWidth.value >= rowWidth(half) ? half : null;
});

const legendItems = computed(() => {
    const values = props.meta.scaleValues ?? [];
    return [
        { key: 'low', value: values[0], label: props.config.low_label },
        { key: 'middle', value: values[Math.floor((values.length - 1) / 2)], label: props.config.middle_label },
        { key: 'high', value: values.at(-1), label: props.config.high_label },
    ].filter((item) => item.label);
});

// Watches the field's content width. Measured straight away on mount so a narrow field never flashes one row,
// then on the next frame after a resize so swapping layouts doesn't set off a ResizeObserver loop error.
const root = useTemplateRef('root');
const measure = () => {
    const parent = root.value.parentElement;
    const { paddingInlineStart, paddingInlineEnd } = getComputedStyle(parent);
    containerWidth.value = parent.clientWidth - (parseFloat(paddingInlineStart) || 0) - (parseFloat(paddingInlineEnd) || 0);
};
let observer, frame;
onMounted(() => {
    measure();
    observer = new ResizeObserver(() => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(measure);
    });
    observer.observe(root.value.parentElement);
});
onBeforeUnmount(() => {
    observer?.disconnect();
    cancelAnimationFrame(frame);
});
</script>

<template>
    <div ref="root" class="inline-flex w-fit max-w-full flex-col gap-2" data-opinion-scale>
        <div
            :class="columns ? 'grid gap-2' : 'flex flex-wrap gap-2'"
            :style="columns ? { gridTemplateColumns: `repeat(${columns}, calc(var(--spacing) * 9))` } : null"
            role="radiogroup"
            :aria-label="ariaLabel"
            :aria-describedby="hasLabels ? labelsId : null"
        >
            <label
                v-for="scaleValue in meta.scaleValues"
                :key="scaleValue"
                class="cursor-pointer has-disabled:cursor-not-allowed has-disabled:opacity-60"
            >
                <input
                    type="radio"
                    class="peer sr-only"
                    :name="name"
                    :value="scaleValue"
                    :checked="selectedValue === scaleValue"
                    :disabled="isDisabled"
                    @change="update(scaleValue)"
                >
                <span :class="optionClasses">
                    <span class="leading-none">{{ scaleValue }}</span>
                </span>
            </label>
        </div>

        <!-- Each label against its value, the value in a small chip like the buttons -->
        <ul v-if="hasLabels && wrapped" :id="labelsId" class="mt-3 grid grid-cols-[auto_1fr] items-center gap-x-2 gap-y-1.5 px-0.75 text-xs text-gray-500 dark:text-gray-400">
            <li v-for="item in legendItems" :key="item.key" class="col-span-2 grid grid-cols-subgrid items-center">
                <span class="flex size-5 items-center justify-center rounded-sm border border-gray-300 bg-white font-mono text-[0.625rem] font-medium text-gray-950 tabular-nums shadow-ui-xs dark:border-gray-700 dark:bg-gray-925 dark:text-white">{{ item.value }}</span>
                <span>{{ __(item.label) }}</span>
            </li>
        </ul>
        <div
            v-else-if="hasLabels"
            :id="labelsId"
            class="grid w-full grid-cols-[1fr_auto_1fr] gap-2 px-0.75 text-xs text-gray-500 dark:text-gray-400"
        >
            <span v-if="config.low_label" class="col-start-1 justify-self-start text-start">
                {{ __(config.low_label) }}
            </span>
            <span v-if="config.middle_label" class="col-start-2 justify-self-center text-center">
                {{ __(config.middle_label) }}
            </span>
            <span v-if="config.high_label" class="col-start-3 justify-self-end text-end">
                {{ __(config.high_label) }}
            </span>
        </div>
    </div>
</template>
