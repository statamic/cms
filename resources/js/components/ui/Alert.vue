<script setup>
import { computed } from 'vue';
import { cva } from 'cva';
import { Icon, Heading, Description } from '@ui';

const props = defineProps({
    /** The alert message to display */
    text: { type: [String, Number, Boolean, null], default: null },
    /** The alert heading to display */
    heading: { type: [String, null], default: null },
    /** Controls the appearance of the alert. <br><br> Options: `default`, `tip`, `warning`, `error`, `success` */
    variant: { type: String, default: 'default' },
    /** Icon name to display. [Browse available icons](/?path=/story/components-icon--all-icons) */
    icon: { type: String, default: null },
    /** When `false`, no icon is shown unless the `icon` prop is set. */
    iconFallback: { type: Boolean, default: true },
    /** Announce the alert to screen readers as a live region. Disable for static content that is present when the page loads. */
    live: { type: Boolean, default: true },
});

const alertRole = computed(() => {
    // Use 'alert' for urgent messages that need immediate attention
    // Use 'status' for informational messages
    return props.variant === 'error' || props.variant === 'warning' ? 'alert' : 'status';
});

const ariaLive = computed(() => {
    // 'assertive' for urgent, 'polite' for informational
    return props.variant === 'error' || props.variant === 'warning' ? 'assertive' : 'polite';
});

const alertClasses = computed(() => {
    return cva({
        base: [
            'relative flex items-start gap-3 rounded-xl border p-4 pb-3 [&:has(p)]:py-5 [&:has([data-ui-description])]:py-5 text-sm',
            '[&_h1:not(:last-of-type)]:mb-1 [&_h1]:font-bold',
            '[&_h2:not(:last-of-type)]:mb-1 [&_h2]:font-bold',
            '[&_h3:not(:last-of-type)]:mb-1 [&_h3]:font-bold',
            '[&_h4:not(:last-of-type)]:mb-1 [&_h4]:font-bold',
            '[&_h5:not(:last-of-type)]:mb-1 [&_h5]:font-bold',
            '[&_h6:not(:last-of-type)]:mb-1 [&_h6]:font-bold',
            '[&_[data-ui-heading]:not(:last-of-type)]:mb-1 [&_[data-ui-heading]]:font-bold',
            '[&_h1]:text-inherit! [&_h2]:text-inherit! [&_h3]:text-inherit! [&_h4]:text-inherit! [&_h5]:text-inherit! [&_h6]:text-inherit! [&_[data-ui-heading]]:text-inherit!',
            '[&_[data-ui-heading]]:-mt-0.5',
            '[&_[data-ui-heading].text-lg]:-mt-1',
            // :not(:last-child) so the 2xl heading's 8px outranks the 4px every heading gets above (it used to lose to it)
            '[&_[data-ui-heading].text-2xl]:mt-[-0.45rem] [&_[data-ui-heading].text-2xl:not(:last-child)]:mb-2',
            '[&_p:not(:last-child)]:mb-3',
            '[&_[data-ui-description]:not(:last-child)]:mb-3',
            '[&_[data-ui-description]]:text-inherit!',
            '[&_code]:px-0.75 [&_code]:mx-0.5 [&_code]:py-0.5 [&_code]:rounded-sm [&_code]:text-xs [&_code]:text-inherit!',
            // With text alone (no heading), the text is trimmed to cap height top and bottom and the icon's equal negative margins make it
            // take up exactly 1cap, so it's centred on the first line's capitals, and on a single line it's centred in the box too.
            // text-box-edge is inherited, but a text-box shorthand further in (like Description's st-text-trim-start) resets it to the
            // ascender, so the edge is set on everything inside as well. The icon only moves where text-box is supported.
            [
                '[&:not(:has([data-ui-heading],h1,h2,h3,h4,h5,h6))]:py-5!',
                '[&:not(:has([data-ui-heading],h1,h2,h3,h4,h5,h6))]:[&>div]:[text-box:cap_alphabetic]',
                '[&:not(:has([data-ui-heading],h1,h2,h3,h4,h5,h6))]:[&>div_*]:[text-box-edge:cap_alphabetic]',
                '[&:not(:has([data-ui-heading],h1,h2,h3,h4,h5,h6))]:supports-[text-box:cap_alphabetic]:[&>svg]:my-[calc((1cap_-_1.25rem)/2)]',
            ].join(' '),
        ].join(' '),
        variants: {
            variant: {
                default: [
                    'bg-gray-50 dark:bg-gray-900/50 border-gray-200 dark:border-gray-700/80 text-gray-800 dark:text-gray-100',
                    '[&_code]:bg-gray-200! dark:[&_code]:bg-gray-800!',
                    'dark:[&_svg]:text-gray-400',
                ],
                tip: [
                    'bg-blue-50 dark:bg-blue-300/6 border-blue-200 dark:border-blue-400/25 text-blue-800 dark:text-blue-200',
                    '[&_code]:bg-blue-200/50! dark:[&_code]:bg-blue-300/8!',
                    'dark:[&_svg]:text-blue-300',
                ],
                warning: [
                    'bg-amber-50 dark:bg-amber-300/6 border-amber-200 dark:border-amber-400/25 text-amber-800 dark:text-amber-200',
                    '[&_code]:bg-amber-200/50! dark:[&_code]:bg-amber-300/8!',
                    'dark:[&_svg]:text-amber-300',
                ],
                error: [
                    'bg-red-50 dark:bg-red-300/6 border-red-200 dark:border-red-400/25 text-red-800 dark:text-red-300',
                    '[&_code]:bg-red-200/50! dark:[&_code]:bg-red-300/8!',
                    'dark:[&_svg]:text-red-300',
                ],
                success: [
                    'bg-emerald-50 dark:bg-emerald-300/6 border-emerald-200 dark:border-emerald-400/25 text-emerald-800 dark:text-emerald-300',
                    '[&_code]:bg-emerald-200/50! dark:[&_code]:bg-emerald-300/8!',
                    'dark:[&_svg]:text-emerald-300',
                ],
            },
        },
    })({ variant: props.variant });
});

const resolvedIcon = computed(() => {
    if (props.icon) return props.icon;
    if (!props.iconFallback) return null;

    switch (props.variant) {
        case 'tip':
            return 'lightbulb-idea';
        case 'warning':
            return 'warning-diamond';
        case 'error':
            return 'alert-alarm-bell';
        case 'success':
            return 'checkmark';
        default:
            return 'info';
    }
});
</script>

<template>
    <div
        :class="alertClasses"
        :role="live ? alertRole : undefined"
        :aria-live="live ? ariaLive : undefined"
        data-ui-alert
        :data-variant="variant"
    >
        <Icon
            v-if="resolvedIcon"
            :name="resolvedIcon"
            class="size-5 shrink-0 opacity-70"
            aria-hidden="true"
        />
        <div class="flex-1 min-w-0">
            <slot>
                <Heading v-if="heading" :text="heading" />
                <Description :text="text" />
            </slot>
        </div>
    </div>
</template>
