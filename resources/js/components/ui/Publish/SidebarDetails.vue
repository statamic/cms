<script setup>
import { ref } from 'vue';
import { reveal } from '@api';
import TabProvider from './TabProvider.vue';
import Sections from './Sections.vue';

defineProps({ tab: Object });
const emit = defineEmits(['revealed']);
const wrapper = ref();

// Keep these fields mounted across tab changes, but reveal their tab on validation errors.
reveal.use(wrapper, () => emit('revealed'));
</script>

<template>
    <div ref="wrapper" class="space-y-6" data-publish-sidebar-below>
        <TabProvider v-if="tab" :tab="tab">
            <Sections />
        </TabProvider>
        <slot />
    </div>
</template>
