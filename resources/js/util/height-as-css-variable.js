// Keeps an element's height in a CSS variable on another element, without re-rendering anything.
// `target` is a getter, as Vue runs refs before parent refs exist. Returns a function that stops watching.
export default function heightAsCssVariable(el, target, property) {
    const observer = new ResizeObserver(([entry]) => {
        target()?.style.setProperty(property, `${Math.round(entry.borderBoxSize[0].blockSize)}px`);
    });

    observer.observe(el);

    return () => observer.disconnect();
}
