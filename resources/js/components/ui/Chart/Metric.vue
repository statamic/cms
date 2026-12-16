<script setup lang="ts">
import { computed } from 'vue';
import { numberFormatter } from '@api';

const props = withDefaults(
    defineProps<{
        count?: number;
        metric?: 'percent' | 'count';
        percent?: number;
    }>(),
    {
        count: 0,
        metric: 'percent',
        percent: 0,
    },
);

const value = computed<string>(() => {
    return props.metric === 'count'
        ? numberFormatter.format(props.count)
        : __(':count%', { count: numberFormatter.format(props.percent) });
});
</script>

<template>
    <span data-ui-chart-metric>{{ value }}</span>
</template>
