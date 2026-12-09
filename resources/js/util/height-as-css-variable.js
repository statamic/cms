// Keeps an element's height in a CSS variable on another element, so sticky offsets can use it.
// Written straight onto the element rather than through Vue, so a resize doesn't re-render anything.
// `target` is a function, as Vue runs refs before the parent element exists. Returns a function that stops watching.
export default function heightAsCssVariable(el, target, property) {
    const observer = new ResizeObserver(([entry]) => {
        target()?.style.setProperty(property, `${Math.round(entry.borderBoxSize[0].blockSize)}px`);
    });

    observer.observe(el);

    return () => observer.disconnect();
}
