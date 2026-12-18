<script setup>
import { computed, useAttrs, useSlots } from 'vue';
import { cva } from 'cva';
import { twMerge } from 'tailwind-merge';
import Icon from '../Icon/Icon.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    /** The element or component this component should render as */
    as: { type: String, default: null },
	disabled: { type: Boolean, default: false },
    /** The URL to link to */
    href: { type: String, default: null },
    /** When `href` is provided, this prop controls the link's `target` attribute */
    target: { type: String, default: null },
    /** Icon name. [Browse available icons](/?path=/story/components-icon--all-icons) */
    icon: { type: String, default: null },
    /** Icon name. Will display after the text. [Browse available icons](/?path=/story/components-icon--all-icons) */
    iconAppend: { type: String, default: null },
    /** When `true`, the button's padding will be adjusted to account for no text */
    iconOnly: { type: Boolean, default: false },
    /**
     * Hides the text and shows only the icon below a breakpoint. A container size such as `@lg` measures the nearest `@container`;
     * a screen size such as `sm` measures the viewport. Options: `sm`, `md`, `lg`, `xl`, `2xl`, and `@xs` to `@4xl`.
     * Requires `icon` or `iconAppend`. The label stays available to screen readers.
     */
    iconOnlyBelow: {
        type: String,
        default: null,
        validator: (value) => /^(sm|md|lg|xl|2xl|@(xs|sm|md|lg|xl|2xl|3xl|4xl))$/.test(value),
    },
    /** When using `ghost` or `subtle` button variants, you can use the `inset` prop to remove any invisible padding for better alignment */
    inset: { type: Boolean, default: false },
    /** When `true`, the button shows an animated loading icon */
    loading: { type: Boolean, default: false },
    readOnly: { type: Boolean, default: false },
    /** When `true`, the button will be rounded */
    round: { type: Boolean, default: false },
    /** Controls the size of the button. Options: `2xs`, `xs`, `sm`, `base`, `lg` */
    size: { type: String, default: 'base' },
    /** Text to display in the button */
    text: { type: [String, Number, Boolean, null], default: null },
    /** Unless `href` is provided, this component defaults to a `<button>`. This prop controls the button's `type` attribute */
    type: { type: String, default: 'button' },
    /** Controls the appearance of the button. Options: `default`, `primary`, `danger`, `filled`, `ghost`, `ghost-pressed`, `subtle`, `pressed` */
    variant: { type: String, default: 'default' },
    /** Additional classes for the inner content wrapper around the default slot or text */
    contentClass: { type: String, default: null },
});

const attrs = useAttrs();
const slots = useSlots();
const hasDefaultSlot = !!slots.default;
const tag = computed(() => {
    if (props.as) return props.as;
    if (props.href && !props.disabled && !props.loading && !props.readOnly) {
        return props.target === '_blank' ? 'a' : Link;
    }
    return 'button';
});
const iconOnly = computed(() => (props.icon && !hasDefaultSlot && !props.text) || props.iconOnly);

const responsive = computed(() => {
    const breakpoint = props.iconOnlyBelow;
    if (!breakpoint || iconOnly.value || !(props.icon || props.iconAppend)) return;

    return breakpoint.startsWith('@') ? `@max-${breakpoint.slice(1)}` : `max-${breakpoint}`;
});

const buttonClasses = computed(() => {
    const classes = cva({
        base: 'relative inline-flex items-center justify-center whitespace-nowrap shrink-0 font-medium antialiased cursor-pointer no-underline disabled:text-gray-400 dark:disabled:text-gray-600 disabled:[&_svg]:opacity-30 disabled:cursor-not-allowed [&_svg]:shrink-0 [&_svg]:text-gray-925 [&_svg]:opacity-60 dark:[&_svg]:text-white',
        variants: {
            variant: {
                default: [
                    'bg-linear-to-b from-white to-gray-50 hover:to-gray-100 hover:bg-gray-50 text-gray-900 border border-gray-300 with-contrast:border-gray-500 shadow-ui-sm',
                    'dark:from-gray-850 dark:to-gray-900 dark:hover:to-gray-850 dark:hover:bg-gray-900 dark:border-gray-700/80 dark:text-gray-300 dark:shadow-ui-md',
                ],
                primary: [
                    'bg-linear-to-b from-primary/90 to-primary hover:bg-primary-hover text-white disabled:opacity-60 disabled:text-white dark:disabled:text-white border border-primary-border shadow-ui-md inset-shadow-2xs inset-shadow-white/25 disabled:inset-shadow-none dark:disabled:inset-shadow-none [&_svg]:text-white [&_svg]:opacity-60',
                ],
                danger: 'bg-linear-to-b from-red-600/90 to-red-600 hover:bg-red-600/90 text-white border border-red-600 inset-shadow-xs inset-shadow-red-300 [&_svg]:text-red-200 disabled:text-white! disabled:opacity-60 disabled:inset-shadow-none',
                filled: 'bg-gray-950/5 hover:bg-gray-950/10 hover:text-gray-900 dark:hover:text-white dark:bg-white/4 dark:hover:bg-white/20 [&_svg]:opacity-70',
                ghost: 'bg-transparent hover:bg-gray-400/10 text-gray-900 dark:text-gray-300 dark:hover:bg-white/7 dark:hover:text-gray-200',
                'ghost-pressed': 'bg-transparent hover:bg-gray-400/10 text-gray-925 dark:text-white dark:hover:bg-white/7 dark:hover:text-white [&_svg]:opacity-100',
                subtle: 'bg-transparent hover:bg-gray-400/10 text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:bg-white/7 dark:hover:text-gray-200 [&_svg]:opacity-35',
                pressed: [
                    'bg-linear-to-b from-gray-200 to-gray-150 text-gray-900 border border-gray-300 inset-shadow-sm/10',
                    'dark:from-gray-950 dark:to-gray-900 dark:text-white dark:border-gray-700/80',
                ],
            },
            size: {
                lg: 'px-6 h-12 text-base gap-2 rounded-lg text-base',
                base: 'px-4 h-10 text-sm gap-2 rounded-lg',
                sm: 'px-3 h-8 text-[0.8125rem] leading-tight gap-2 rounded-lg [&_svg]:size-3',
                xs: 'px-2 h-6 text-xs gap-1.5 rounded-md [&_svg]:size-2.5',
                '2xs': 'px-1.5 h-5 text-xs gap-1 rounded-md [&_svg]:size-2',
            },
            groupBorder: {
                danger: [
                    'in-data-ui-button-group:text-red-600 in-data-ui-button-group:bg-linear-to-b in-data-ui-button-group:from-white in-data-ui-button-group:to-red-50 in-data-ui-button-group:hover:to-gray-100 in-data-ui-button-group:hover:bg-gray-50 in-data-ui-button-group:border in-data-ui-button-group:border-gray-300 in-data-ui-button-group:shadow-ui-sm in-data-ui-button-group:inset-shadow-none',
                    'dark:in-data-ui-button-group:text-red-600 dark:in-data-ui-button-group:from-gray-850 dark:in-data-ui-button-group:to-red-900/10 dark:in-data-ui-button-group:hover:to-gray-850 dark:in-data-ui-button-group:hover:bg-gray-900 dark:in-data-ui-button-group:border-gray-700/80 dark:in-data-ui-button-group:shadow-ui-md',
                ],
                ghost: '',
                pressed: 'in-data-ui-button-group:border-s-0 [:is([data-ui-button-group]>&:first-child,_[data-ui-button-group]_:first-child>&)]:border-s-[1px]',
            },
            iconOnly: { true: 'px-0 gap-0 hover:[&_svg]:opacity-70' },
            round: { true: 'rounded-full' },
        },
        compoundVariants: [
            { iconOnly: true, size: 'lg', class: 'w-12 [&_svg]:size-5' },
            { iconOnly: true, size: 'base', class: 'w-10 [&_svg]:size-4.5' },
            { iconOnly: true, size: 'sm', class: 'w-8 [&_svg]:size-3.5' },
            { iconOnly: true, size: 'xs', class: 'size-6.5 [&_svg]:size-3' },
            { iconOnly: true, size: '2xs', class: 'size-5 [&_svg]:size-2.5' },
            { iconOnly: true, variant: 'pressed', class: '[&_svg]:!opacity-70 dark:[&_svg]:!opacity-100' },
            { iconOnly: false, iconAppend: true, class: '[&_svg]:-me-1' },
            { iconOnly: false, iconPrepend: true, class: '[&_svg]:-ms-0.5' },
            { inset: true, size: 'lg', class: '-m-1.5' },
            { inset: true, size: 'base', class: '-m-1' },
            { inset: true, size: 'sm', class: '-m-0.75' },
            { inset: true, size: 'xs', class: '-m-0.25' },
            { inset: true, size: '2xs', class: '-m-0.125' },
        ],
    })({
        ...props,
        groupBorder: props.variant,
        iconAppend: !!props.iconAppend,
        iconPrepend: !!props.icon && !iconOnly.value,
        iconOnly: iconOnly.value,
    });

    return twMerge(classes, responsive.value && `${responsive.value}:button-icon-only`, attrs.class);
});

const contentClasses = computed(() => twMerge(
    'flex content-center items-center',
    props.size !== 'xs' && props.size !== 'sm' ? 'st-text-trim-start' : null,
    props.contentClass,
    responsive.value && `${responsive.value}:sr-only`,
));

const restAttrs = computed(() => {
    const { class: _, ...rest } = attrs;
    return rest;
});
</script>

<template>
    <component
        :is="tag"
        :data-responsive-button="responsive ? size : undefined"
        v-bind="restAttrs"
        :class="buttonClasses"
        :disabled="disabled || loading || readOnly"
        :data-ui-group-target="['subtle', 'ghost'].includes(props.variant) ? null : true"
        :href
        :target
        :type="props.href ? null : type"
    >
        <Icon v-if="icon" :name="icon" />
        <Icon v-if="loading" name="loading" :size />

        <div :class="contentClasses">
            <slot v-if="hasDefaultSlot" />
            <template v-else>{{ text }}</template>
        </div>

        <Icon v-if="iconAppend" :name="iconAppend" />
    </component>
</template>
