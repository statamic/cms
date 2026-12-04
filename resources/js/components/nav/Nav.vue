<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Badge, Icon } from '@ui';
import useNavigation from './navigation.js';
import { onBeforeUnmount, onMounted, onUnmounted, ref, watch } from 'vue';
import DynamicHtmlRenderer from '@/components/DynamicHtmlRenderer.vue';
import WorkflowDemos from '@/components/workflow/WorkflowDemos.vue';
import { setCpNavToggleHandler, clearCpNavToggleHandler } from './nav-toggle-channel.js';

const { nav, setParentActive, setChildActive } = useNavigation();
const localStorageKey = 'statamic.nav';

function readInitialNavOpen() {
    const stored = localStorage.getItem(localStorageKey);
    const mobile = window.matchMedia('(width < 1024px)').matches;
    // Desktop: preserve legacy default (open unless user chose "closed").
    // Mobile: default to closed on load so the overlay does not cover the CP; only reopen if the user left it explicitly "open".
    if (mobile) {
        return stored === 'open';
    }
    return stored !== 'closed';
}

const isOpen = ref(readInitialNavOpen());
const navRef = ref(null);
const isMobile = ref(window.matchMedia('(width < 1024px)').matches);
const collapsedByViewport = ref(false);
let clickListenerActive = false;
let navigateEventListener = null;
let clickOutsideEnableTimer = null;
let navTransitionTimer = null;

function setOpen(open, { animate = false } = {}) {
    const main = navRef.value?.closest('#main');

    clearTimeout(navTransitionTimer);
    navTransitionTimer = null;
    main?.classList.toggle('nav-transitioning', animate);

    if (animate && main) {
        // Allow the 300ms CSS transition to finish before disabling it again.
        navTransitionTimer = setTimeout(() => {
            main.classList.remove('nav-transitioning');
            navTransitionTimer = null;
        }, 350);
    }

    isOpen.value = open;
}

function toggle({ persist = true, animate = true } = {}) {
    setOpen(!isOpen.value, { animate });
    // Reset viewport flag since user is explicitly toggling, so we should respect their preference
    // even when viewport size changes (don't auto-expand if user manually closed it)
    collapsedByViewport.value = false;
    if (persist) {
        localStorage.setItem(localStorageKey, isOpen.value ? 'open' : 'closed');
    }
}

setCpNavToggleHandler(toggle);

onBeforeUnmount(() => {
    clearCpNavToggleHandler(toggle);
    clearTimeout(navTransitionTimer);
    navRef.value?.closest('#main')?.classList.remove('nav-transitioning');
});

function applyOpenState(open) {
    const el = document.getElementById('main');
    el?.classList.toggle('nav-closed', !open);
    el?.classList.toggle('nav-open', open);

    if (clickOutsideEnableTimer !== null) {
        clearTimeout(clickOutsideEnableTimer);
        clickOutsideEnableTimer = null;
    }

    // Delay enabling the click-outside listener to avoid catching the toggle click.
    // Clear any pending timer so a fast close cannot leave clickListenerActive stuck true.
    if (open) {
        clickListenerActive = false;
        clickOutsideEnableTimer = setTimeout(() => {
            clickOutsideEnableTimer = null;
            clickListenerActive = true;
        }, 100);
    } else {
        clickListenerActive = false;
    }
}

watch(isOpen, applyOpenState, { flush: 'post' });

onMounted(() => {
    // #main isn't in the document until the layout finishes mounting, so an immediate
    // watcher run would silently miss it and leave the DOM out of sync with isOpen.
    applyOpenState(isOpen.value);

    const keyBinding = Statamic.$keys.bind(['command+\\', ['[']], (e) => {
        e.preventDefault();
        toggle();
    });

    // Check if screen is less than lg breakpoint (1024px)
    const mediaQuery = window.matchMedia('(width < 1024px)');
    isMobile.value = mediaQuery.matches;

    const handleMediaChange = (e) => {
        isMobile.value = e.matches;
        // Collapse nav when viewport shrinks to mobile size
        if (e.matches && isOpen.value) {
            setOpen(false);
            collapsedByViewport.value = true;
            localStorage.setItem(localStorageKey, 'closed');
        }
        // Expand nav when viewport grows back to desktop size (only if it was collapsed by viewport. If the user explicitly set the nav to collapse, we don't want to expand it.)
        if (!e.matches && !isOpen.value && collapsedByViewport.value) {
            setOpen(true);
            collapsedByViewport.value = false;
            localStorage.setItem(localStorageKey, 'open');
        }
        // Reset the flag if we're on desktop
        if (!e.matches) {
            collapsedByViewport.value = false;
        }
    };

    mediaQuery.addEventListener('change', handleMediaChange);

    // Close nav when clicking outside (only on mobile)
    document.addEventListener('click', handleClickOutside);

    // Close nav on mobile when navigating to a different page
    navigateEventListener = router.on('navigate', () => {
        if (isMobile.value && isOpen.value) {
            setOpen(false);
            localStorage.setItem(localStorageKey, 'closed');
        }
    });

    onUnmounted(() => {
        document.removeEventListener('click', handleClickOutside);
        mediaQuery.removeEventListener('change', handleMediaChange);
        if (navigateEventListener) {
            navigateEventListener();
        }
        if (clickOutsideEnableTimer !== null) {
            clearTimeout(clickOutsideEnableTimer);
            clickOutsideEnableTimer = null;
        }
        keyBinding.destroy();
    });
});

function handleClickOutside(event) {
    // Only handle click-outside on mobile (less than lg breakpoint)
    if (!isOpen.value || !clickListenerActive || !isMobile.value) return;
    // Never treat the global header burger as an "outside" click — same gesture can race
    // with document bubble listeners and cancel the toggle.
    const target = event.target;
    if (target instanceof Element && target.closest('[data-cp-global-nav-toggle]')) return;
    if (navRef.value && !navRef.value.contains(event.target)) {
        setOpen(false);
        localStorage.setItem(localStorageKey, 'closed');
    }
}

function handleParentClick(event, item) {
    if (event.defaultPrevented) return;

    // Prevent opening in a new tab from updating the active state.
    if (event.ctrlKey || event.metaKey || event.which === 2) return;

    setParentActive(item);

    // Close nav on mobile when clicking a nav item
    if (isMobile.value) {
        setOpen(false);
        localStorage.setItem(localStorageKey, 'closed');
    }
}

function handleChildClick(event, item, child) {
    if (event.defaultPrevented) return;

    // Prevent opening in a new tab from updating the active state.
    if (event.ctrlKey || event.metaKey || event.which === 2) return;

    setChildActive(item, child);

    // Close nav on mobile when clicking a child nav item
    if (isMobile.value) {
        setOpen(false);
        localStorage.setItem(localStorageKey, 'closed');
    }
}

const cpBaseUrl = Statamic.$config.get('cpUrl');

function isUrlWithinControlPanel(url) {
    return url && (url === cpBaseUrl || url.startsWith(cpBaseUrl + '/'));
}

function shouldRenderAsInertiaLink(item) {
    if (item.attributes?.target === '_blank') return false;
    return isUrlWithinControlPanel(item.url);
}

Statamic.$events.$on('nav.open', (options) => {
    if (isOpen.value) return;
    toggle({ ...options, animate: false });
});

Statamic.$events.$on('nav.close', (options) => {
    if (!isOpen.value) return;
    toggle({ ...options, animate: false });
});
</script>

<template>
    <nav ref="navRef" class="nav-main">
        <div v-for="(section, i) in nav" :key="i">
            <div
                class="section-title"
                v-if="section.display !== 'Top Level'"
                v-text="__(section.display)"
            />
            <ul>
                <li v-for="(item, i) in section.items" :key="i">
                    <DynamicHtmlRenderer v-if="item.view" :html="item.view" />
                    <template v-else>
                        <component
                            :is="shouldRenderAsInertiaLink(item) ? Link : 'a'"
                            :href="item.url"
                            v-bind="item.attributes"
                            :class="{ 'active': item.active }"
                            @click="handleParentClick($event, item)"
                        >
                            <Icon :name="item.icon ?? 'fieldtype-spacer'" />
                            <span v-text="__(item.display)" />
                        </component>
                        <ul v-if="item.children.length && item.active">
                            <li v-for="(child, i) in item.children" :key="i">
                                <component
                                    :is="shouldRenderAsInertiaLink(child) ? Link : 'a'"
                                    :href="child.url"
                                    v-bind="child.attributes"
                                    v-text="__(child.display)"
                                    :class="{ 'active': child.active }"
                                    @click="handleChildClick($event, item, child)"
                                />
                            </li>
                        </ul>
                    </template>
                </li>
            </ul>
        </div>
        <!-- Prototype: buttons for demoing the content workflow -->
        <WorkflowDemos />
    </nav>
</template>
