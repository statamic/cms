<script setup lang="ts">
import { computed } from 'vue';
import { numberFormatter } from '@api';
import type { ChartMetric } from '../types';

const props = defineProps<{
    min: number;
    max: number;
    precision: number;
    currency?: string;
    prefix?: string;
    suffix?: string;
    metric?: ChartMetric;
}>();

const options = computed(() => ({
    style: props.currency ? 'currency' : 'decimal',
    currency: props.currency,
    minimumFractionDigits: props.precision,
    maximumFractionDigits: props.precision,
}));
</script>

<template>
    <div class="inline-flex items-center gap-2 px-2 py-1 rounded-md border border-gray-200 dark:border-gray-700">
        <span class="text-xs font-semibold st-text-trim-cap tabular-nums">
            {{ prefix }}{{ numberFormatter.format(min, options) }}{{ suffix }}–{{ prefix }}{{ numberFormatter.format(max, options) }}{{ suffix }}
        </span>
        <span class="text-[0.75rem] text-gray-500 dark:text-gray-300">{{ __('Min–Max') }}</span>
    </div>
</template>
