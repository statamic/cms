<script setup>
import Fieldtype from '@/components/fieldtypes/fieldtype';
import { Alert } from '@/components/ui';
import markdown from '@/util/markdown';
import { computed } from 'vue';

const props = defineProps(Fieldtype.props);

const variant = computed(() => {
    return {
        notice: 'default',
        tip: 'tip',
        warning: 'warning',
        important: 'error',
        success: 'success',
    }[props.config.state] ?? 'default';
});

const html = computed(() => markdown(__(props.config.content), { openLinksInNewTabs: true }));
</script>

<template>
    <!-- The text is trimmed to cap height top and bottom, and the icon's equal negative margins make it take up exactly 1cap too, so it's
         centred on the first line's capitals. The same padding with or without text keeps it centred in a banner with no text. -->
    <Alert
        :variant="variant"
        :icon="config.icon"
        :live="false"
        class="py-5! supports-[text-box:cap_alphabetic]:[&>svg]:my-[calc((1cap_-_1.25rem)/2)]"
    >
        <div
            class="st-text-trim-cap [&_a]:font-medium [&_a]:underline [&_ol]:list-decimal [&_ol]:ps-5 [&_ul]:list-disc [&_ul]:ps-5"
            v-html="html"
        />
    </Alert>
</template>
