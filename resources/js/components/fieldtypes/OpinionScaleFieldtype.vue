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

// When the scale is too wide for one row (2.25rem buttons, 0.5rem gaps), split it into two even rows and list the labels against their values
const root = useTemplateRef('root');
const available = ref(Infinity);
const rowWidth = (count) => count * 36 + (count - 1) * 8;
const count = computed(() => props.meta.scaleValues?.length ?? 0);
const halfCount = computed(() => Math.ceil(count.value / 2));
const wrapped = computed(() => available.value < rowWidth(count.value));
const evenRows = computed(() => wrapped.value && available.value >= rowWidth(halfCount.value));
const middleValue = computed(() => props.meta.scaleValues?.[Math.floor((count.value - 1) / 2)]);
const lowValue = computed(() => props.meta.scaleValues?.[0]);
const highValue = computed(() => props.meta.scaleValues?.[count.value - 1]);
const legendItems = computed(() => [
    props.config.low_label && { key: 'low', value: lowValue.value, label: __(props.config.low_label) },
    props.config.middle_label && { key: 'middle', value: middleValue.value, label: __(props.config.middle_label) },
    props.config.high_label && { key: 'high', value: highValue.value, label: __(props.config.high_label) },
].filter(Boolean));

const measure = () => {
    frame = null;
    const parent = root.value?.parentElement;
    // In 16px units, so the maths below holds when the root font size changes
    const rem = (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16) / 16;
    if (!parent) return;
    // The parent's content width, without its padding
    const style = getComputedStyle(parent);
    const width = parent.clientWidth - (parseFloat(style.paddingInlineStart) || 0) - (parseFloat(style.paddingInlineEnd) || 0);
    available.value = width / rem;
};

// Measured on the next frame, so swapping layouts doesn't trigger a ResizeObserver loop error
let observer = null;
let frame = null;
onMounted(() => {
    const parent = root.value?.parentElement;
    if (!parent) return;
    observer = new ResizeObserver(() => (frame ??= requestAnimationFrame(measure)));
    observer.observe(parent);
    measure();
});
onBeforeUnmount(() => {
    observer?.disconnect();
    if (frame) cancelAnimationFrame(frame);
});
</script>

<template>
    <div ref="root" class="inline-flex w-fit max-w-full flex-col gap-2" data-opinion-scale>
        <!-- Two even rows when it doesn't fit on one, wrapping freely if two rows don't fit either -->
        <div
            :class="evenRows ? 'grid gap-2' : 'flex flex-wrap gap-2'"
            :style="evenRows ? { gridTemplateColumns: `repeat(${halfCount}, calc(var(--spacing) * 9))` } : null"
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
                <span>{{ item.label }}</span>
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
