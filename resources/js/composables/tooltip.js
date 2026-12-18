import { ref, shallowRef, readonly } from 'vue';

const isVisible = ref(false);
const content = ref('');
const html = ref(false);
const copyable = ref(false);
const targetEl = shallowRef(null);
const contentEl = shallowRef(null);

let showTimeout = null;
let hideTimeout = null;
let pendingEl = null;
let tracking = false;
let pointer = null;

const EDGE = 12;
const GAP_SLACK = 16;

function popperRect() {
    const el = contentEl.value;
    if (!el?.isConnected) return null;

    return (el.closest('.v-popper__popper') ?? el).getBoundingClientRect();
}

function triggerRect() {
    const el = targetEl.value;

    return el?.isConnected ? el.getBoundingClientRect() : null;
}

function contains(rect, x, y, pad = EDGE) {
    return (
        !!rect &&
        x >= rect.left - pad &&
        x <= rect.right + pad &&
        y >= rect.top - pad &&
        y <= rect.bottom + pad
    );
}

export function tooltipGapRect(trigger, popper) {
    if (!trigger || !popper) return null;

    if (popper.bottom <= trigger.top) {
        return {
            left: Math.min(trigger.left, popper.left) - GAP_SLACK,
            right: Math.max(trigger.right, popper.right) + GAP_SLACK,
            top: popper.bottom,
            bottom: trigger.top,
        };
    }

    if (popper.top >= trigger.bottom) {
        return {
            left: Math.min(trigger.left, popper.left) - GAP_SLACK,
            right: Math.max(trigger.right, popper.right) + GAP_SLACK,
            top: trigger.bottom,
            bottom: popper.top,
        };
    }

    if (popper.right <= trigger.left) {
        return {
            left: popper.right,
            right: trigger.left,
            top: Math.min(trigger.top, popper.top) - GAP_SLACK,
            bottom: Math.max(trigger.bottom, popper.bottom) + GAP_SLACK,
        };
    }

    if (popper.left >= trigger.right) {
        return {
            left: trigger.right,
            right: popper.left,
            top: Math.min(trigger.top, popper.top) - GAP_SLACK,
            bottom: Math.max(trigger.bottom, popper.bottom) + GAP_SLACK,
        };
    }

    return null;
}

export function isInTooltipHoverRegion(x, y, trigger, popper, edge = EDGE) {
    if (contains(trigger, x, y, edge) || contains(popper, x, y, edge)) return true;

    // Popper isn't measured yet — keep the tooltip so the pointer can cross the gap.
    if (trigger && !popper) return true;

    return !!trigger && !!popper && contains(tooltipGapRect(trigger, popper), x, y, 0);
}

function isTriggerEngaged() {
    const el = targetEl.value;
    if (!el?.isConnected) return false;

    return el.matches(':hover') || hasKeyboardFocus(el);
}

function hasKeyboardFocus(el) {
    const focused = document.activeElement;

    return el.matches(':focus-visible') || (el.contains(focused) && focused.matches(':focus-visible'));
}

function isPopperEngaged() {
    const el = contentEl.value;
    if (!el?.isConnected) return false;

    const popper = el.closest('.v-popper__popper') ?? el;

    return popper.matches(':hover') || popper.contains(document.activeElement);
}

function isOverTooltip() {
    if (isTriggerEngaged() || isPopperEngaged()) return true;

    return !!pointer && isInTooltipHoverRegion(pointer.x, pointer.y, triggerRect(), popperRect());
}

function onPointerMove(event) {
    pointer = { x: event.clientX, y: event.clientY };

    if (!isOverTooltip()) {
        dismiss();
        return;
    }

    if (hideTimeout) {
        clearTimeout(hideTimeout);
        hideTimeout = null;
    }
}

function onKeydown(event) {
    if (event.key !== 'Escape') return;

    if (isFocusOnTooltip()) event.stopImmediatePropagation();

    dismiss();
}

function isFocusOnTooltip() {
    const focused = document.activeElement;

    return !!targetEl.value?.contains(focused) || !!popperEl()?.contains(focused);
}

function popperEl() {
    return contentEl.value?.closest?.('.v-popper__popper') ?? contentEl.value;
}

function onScroll(event) {
    if (popperEl()?.contains(event.target)) return;

    if (targetEl.value && hasKeyboardFocus(targetEl.value)) return;

    dismiss();
}

function startTracking() {
    if (tracking) return;
    tracking = true;
    window.addEventListener('keydown', onKeydown, true);
    document.addEventListener('mousemove', onPointerMove, true);
    document.addEventListener('scroll', onScroll, true);
    document.addEventListener('mouseleave', dismiss);
    window.addEventListener('blur', dismiss);
}

function stopTracking() {
    if (!tracking) return;
    tracking = false;
    pointer = null;
    window.removeEventListener('keydown', onKeydown, true);
    document.removeEventListener('mousemove', onPointerMove, true);
    document.removeEventListener('scroll', onScroll, true);
    document.removeEventListener('mouseleave', dismiss);
    window.removeEventListener('blur', dismiss);
}

function setContent(el, options) {
    targetEl.value = el;

    if (typeof options === 'string') {
        content.value = options;
        html.value = false;
        copyable.value = false;
    } else if (options && typeof options === 'object') {
        content.value = options.content || '';
        html.value = options.html || false;
        copyable.value = options.copyable || false;
    } else {
        content.value = '';
        html.value = false;
        copyable.value = false;
    }

    content.value ? startTracking() : stopTracking();
}

function dismiss() {
    stopTracking();

    if (showTimeout) {
        clearTimeout(showTimeout);
        showTimeout = null;
    }

    if (hideTimeout) {
        clearTimeout(hideTimeout);
        hideTimeout = null;
    }

    pendingEl = null;

    isVisible.value = false;
    targetEl.value = null;
    contentEl.value = null;
    content.value = '';
    html.value = false;
    copyable.value = false;
}

function show(el, options) {
    // Cancel a pending hide so hopping to an adjacent trigger can keep the tooltip up.
    if (hideTimeout) {
        clearTimeout(hideTimeout);
        hideTimeout = null;
    }

    if (showTimeout) {
        clearTimeout(showTimeout);
    }

    // Already visible: swap content immediately instead of blinking through the show delay.
    if (isVisible.value) {
        setContent(el, options);
        return;
    }

    pendingEl = el;

    showTimeout = setTimeout(() => {
        pendingEl = null;
        setContent(el, options);

        if (content.value) {
            isVisible.value = true;
        }
    }, 200);
}

function hide() {
    if (showTimeout) {
        clearTimeout(showTimeout);
        showTimeout = null;
        pendingEl = null;
    }

    if (!isVisible.value) return;

    if (isOverTooltip()) return;

    // Brief grace so mouseleave on A + mouseenter on B (e.g. Bard toolbar)
    // still sees isVisible and takes the instant-swap path in show().
    if (hideTimeout) {
        clearTimeout(hideTimeout);
    }

    hideTimeout = setTimeout(() => {
        hideTimeout = null;
        dismiss();
    }, 50);
}

function dismissFor(el, event) {
    const next = event?.relatedTarget;

    if (next && popperEl()?.contains(next)) return;

    if (targetEl.value === el || pendingEl === el) dismiss();
}

function registerContentEl(el) {
    contentEl.value = el ?? null;

    if (el && isVisible.value && !isOverTooltip()) {
        dismiss();
    }
}

export function useTooltip() {
    return {
        isVisible: readonly(isVisible),
        content: readonly(content),
        html: readonly(html),
        copyable: readonly(copyable),
        targetEl: readonly(targetEl),
        show,
        hide,
        dismissFor,
        registerContentEl,
    };
}
