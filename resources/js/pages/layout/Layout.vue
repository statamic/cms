<script setup>
import Header from '@/components/global-header/Header.vue';
import Nav from '@/components/nav/Nav.vue';
import { ConfigProvider } from 'reka-ui';
import SessionExpiry from '@/components/SessionExpiry.vue';
import LicensingAlert from '@/components/LicensingAlert.vue';
import PortalTargets from '@/components/portals/PortalTargets.vue';
import Tooltips from '@/components/Tooltips.vue';
import PanelLayout from './PanelLayout.vue';
import { provide, watch, ref, onMounted, onUnmounted, nextTick, useTemplateRef } from 'vue';
import { router } from '@inertiajs/vue3';
import useBodyClasses from './body-classes.js';
import useMaxWidthToggle from '@/composables/use-max-width-toggle.js';

useBodyClasses('bg-global-header-bg font-sans leading-normal text-gray-900 dark:text-white');

const props = defineProps({
    additionalBreadcrumbs: { type: Array, default: () => [] },
});

const additionalBreadcrumbs = ref(props.additionalBreadcrumbs);
watch(() => props.additionalBreadcrumbs, (newVal) => additionalBreadcrumbs.value = newVal);

const { isMaxWidthEnabled, toggle } = useMaxWidthToggle();

// Whether the page is no wider than the layout anyway, so the expand layout control would do nothing. It's checked whenever the page's
// content is swapped, rather than with a :has() on the body in CSS, which made every text change on a page restyle all of it.
// [class*="max-["] covers arbitrary max-width classes such as a blank dashboard page with a wizard.
const narrowContent = '[data-max-width-wrapper] > :is(.max-w-page, .max-w-5xl, .max-w-4xl, .max-w-3xl, [class*="max-["])';
const contentIsNarrow = ref(false);
const maxWidthWrapper = useTemplateRef('maxWidthWrapper');
const checkContentWidth = () => (contentIsNarrow.value = !!document.querySelector(narrowContent));
const contentObserver = new MutationObserver(checkContentWidth);

provide('layout', {
    additionalBreadcrumbs,
    isMaxWidthEnabled,
    toggleMaxWidth: toggle,
    contentIsNarrow,
});

// Focus management: focus main element if no input has auto-focus
let navigationListener = null;

function focusMain() {
    nextTick(() => {
        requestAnimationFrame(() => {
            setTimeout(() => {
                if (document.activeElement?.matches('input, textarea, select, [contenteditable]')) {
                    return;
                }

                const autofocusInput = document.querySelector('input[autofocus], textarea[autofocus], select[autofocus]') ||
                    document.querySelector('[data-ui-input] input[autofocus]');

                if (autofocusInput && document.activeElement !== autofocusInput) {
                    autofocusInput.focus();
                    return;
                }

                if (!autofocusInput) {
                    document.querySelector('#content-card')?.focus({ preventScroll: true });
                }
            }, 100);
        });
    });
}

onMounted(() => {
    navigationListener = router.on('success', focusMain);
    focusMain();
    checkContentWidth();
    contentObserver.observe(maxWidthWrapper.value, { childList: true });
});

onUnmounted(() => {
    if (navigationListener) {
        navigationListener();
    }
    contentObserver.disconnect();
});
</script>

<template>
    <ConfigProvider>
        <SessionExpiry />
        <LicensingAlert />
        <Header />

        <main id="main" class="flex bg-body-bg dark:border-t dark:border-body-border rounded-t-2xl fixed top-14 inset-x-0 bottom-0 min-h-[calc(100vh-3.5rem)]">
            <Nav />
            <div
                id="main-content"
                class="main-content scroll-smooth relative py-0! sm:p-2 h-full flex-1 flex-wrap overflow-y-auto focus:outline-none rounded-t-2xl"
                :data-max-width-enabled="isMaxWidthEnabled"
                scroll-region
            >
                <!-- Fills any gaps Safari hasn't painted yet during a fast scroll. See .main-content-backing in app.css. -->
                <div class="main-content-backing" aria-hidden="true"></div>
                <div id="content-card" tabindex="-1" class="focus:outline-none relative grid sm:py-2 min-h-full mx-auto">
                    <!-- Relative so the architectural lines (a ::before filling this card) stay inside it, rather than filling #content-card with its padding -->
                    <div class="content-card relative">
                        <div
                            ref="maxWidthWrapper"
                            class="w-full min-w-0 mx-auto max-w-page max-[1220px]:mb-18"
                            data-max-width-wrapper
                        >
                            <!-- Left/right panels (page inspectors and the AI chat) are teleported alongside #content-card. -->
                            <PanelLayout>
                                <slot />
                            </PanelLayout>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <Component
            v-for="component in $root.appendedComponents"
            :key="component.id"
            :is="component.name"
            v-bind="component.props"
            v-on="component.events"
        />

        <confirmation-modal
            :open="$root.copyToClipboardModalUrl !== null"
            :cancellable="false"
            :button-text="__('OK')"
            :title="__('Copy to clipboard')"
            @confirm="$root.copyToClipboardModalUrl = null"
        >
            <div class="prose">
                <ui-input :model-value="$root.copyToClipboardModalUrl" readonly copyable class="font-mono text-sm" />
            </div>
        </confirmation-modal>

        <PortalTargets />
        <Tooltips />
    </ConfigProvider>
</template>

<style>
/*
    Max-width override CSS:
    When max-width is disabled (data-max-width-enabled="false"),
    this rule removes the max-width constraint from elements tagged with data-max-width-wrapper.

    This allows the content to expand to full width when the toggle is disabled,
    overriding Tailwind max-width class constraints.
*/
[data-max-width-enabled="false"] [data-max-width-wrapper] {
    width: 100%;
    max-width: none;
}
</style>
