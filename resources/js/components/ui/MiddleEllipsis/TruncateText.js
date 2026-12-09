import characterWidths from './TruncateTextCharacterMap.js';

const BASE_FONT_SIZE = 16;
const FALLBACK_FONT_FAMILY = 'inter';

// One observer for every truncated element. The browser hands all their resizes to a single callback, which measures every element before
// changing any. With an observer each, every change came between two measurements, so the browser restyled the page once per element: a
// grid of a few hundred files froze the tab for seconds.
const watched = new WeakMap();
let observer = null;

/**
 * Observes the parent element for resize events and truncates the text
 * with a middle ellipsis when it overflows.
 *
 * Returns a cleanup function to stop observing.
 */
export default function truncateOnResize(element, text, { ellipsis = '...' } = {}) {
    if (!element.offsetParent || !text) {
        return () => {};
    }

    const target = element.offsetParent;
    const item = { element, text, ellipsis };
    observer ??= new ResizeObserver(truncateAll);

    if (!watched.has(target)) watched.set(target, new Set());
    watched.get(target).add(item);

    // Observing (again) reports the target's current size, so the new text is truncated straight away
    observer.unobserve(target);
    observer.observe(target);

    return () => {
        const items = watched.get(target);
        items?.delete(item);
        if (items?.size) return;
        watched.delete(target);
        observer.unobserve(target);
    };
}

function truncateAll(entries) {
    const items = entries.flatMap((entry) => [...(watched.get(entry.target) ?? [])]);

    // Every measurement first, then every change, so the page is restyled once rather than once per element
    const truncated = items.map(({ element, text, ellipsis }) => middleTruncate(element, text, ellipsis));

    items.forEach(({ element }, i) => {
        if (element.textContent !== truncated[i]) element.textContent = truncated[i];
    });
}

/**
 * Truncates text from the middle when it's too wide for the element,
 * preserving the start and end of the string for readability.
 */
function middleTruncate(element, text, ellipsis) {
    const style = window.getComputedStyle(element);
    const fontSize = Number.parseFloat(style.fontSize);
    const fontFamily = resolveFontFamily(style.fontFamily);

    const availableWidth = measureAvailableWidth(element);

    if (measureTextWidth(text, fontFamily, fontSize) <= availableWidth) {
        return text;
    }

    let remainingWidth = availableWidth - measureTextWidth(ellipsis, fontFamily, fontSize);
    let start = '';
    let end = '';

    // Build the truncated string from both ends, one character at a time,
    // until we run out of space.
    for (let i = 0; i < Math.floor(text.length / 2); i++) {
        const startChar = text[i];
        remainingWidth -= measureCharWidth(startChar, fontFamily, fontSize);
        if (remainingWidth < 0) break;
        start += startChar;

        const endChar = text[text.length - i - 1];
        remainingWidth -= measureCharWidth(endChar, fontFamily, fontSize);
        if (remainingWidth < 0) break;
        end = endChar + end;
    }

    return start + ellipsis + end;
}

// -- Text width estimation ------------------------------------------------
// Uses a precomputed character width map (at 16px base size) to estimate
// text width without triggering DOM layout. Unmapped characters fall back
// to 'W' width (the widest common character) for a safe overestimate.
// Fonts without a map (e.g. system fonts) are estimated using the fallback map.

function measureCharWidth(char, fontFamily, fontSize) {
    const widths = characterWidths[fontFamily] ?? {};
    const baseWidth = widths[char] ?? widths.W ?? BASE_FONT_SIZE;
    return baseWidth * (fontSize / BASE_FONT_SIZE);
}

function normalizeFontFamily(fontFamily) {
    return fontFamily.replaceAll('"', '').replaceAll("'", '').trim().toLowerCase();
}

function resolveFontFamily(fontFamilies) {
    const mapped = fontFamilies
        .split(',')
        .map(normalizeFontFamily)
        .find((fontFamily) => characterWidths[fontFamily]);

    return mapped ?? FALLBACK_FONT_FAMILY;
}

function measureTextWidth(text, fontFamily, fontSize) {
    let width = 0;
    for (const char of text) {
        width += measureCharWidth(char, fontFamily, fontSize);
    }
    return width;
}

function measureAvailableWidth(element) {
    const parent = element.parentElement;
    if (!parent) return 0;

    return Number.parseFloat(window.getComputedStyle(parent).width);
}
