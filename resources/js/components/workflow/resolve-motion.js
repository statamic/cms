// Prototype: resolving a thread. Its tick pops, then the thread sinks away into the "resolved" fold below.
const ease = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const still = () => !Element.prototype.animate || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

// change() makes the thread leave the list and waits for the page to update
export async function resolveWithMotion(thread, change) {
    if (still()) return change();
    thread.querySelector(':scope > .c-resolve-corner')?.animate([{ scale: 1 }, { scale: 1.45, offset: 0.45 }, { scale: 1 }], { duration: 340, easing: ease, fill: 'forwards' });
    await wait(340);
    const s = getComputedStyle(thread);
    thread.style.overflow = 'hidden';
    const timing = { duration: 420, easing: ease, fill: 'forwards' };
    // Resolving the top thread makes the next one the top, which has no line or space above it: ease into that as well,
    // rather than letting it jump when the list updates
    const next = !thread.previousElementSibling && thread.nextElementSibling?.matches('[data-workflow-thread]') ? thread.nextElementSibling : null;
    const tick = next?.querySelector(':scope > .c-resolve-corner');
    if (next) {
        const look = () => ({ paddingTop: getComputedStyle(next).paddingTop, boxShadow: getComputedStyle(next).boxShadow, top: tick && getComputedStyle(tick).top });
        const from = look();
        next.dataset.first = '';
        const to = look();
        delete next.dataset.first;
        next.animate([{ paddingTop: from.paddingTop, boxShadow: from.boxShadow }, { paddingTop: to.paddingTop, boxShadow: to.boxShadow }], { ...timing, delay: 120 });
        tick?.animate([{ top: from.top }, { top: to.top }], { ...timing, delay: 120 });
    }
    await Promise.all([
        thread.animate([{ scale: 1, opacity: 1 }, { scale: 0.85, opacity: 0, translate: '0 24px' }], { ...timing, duration: 360 }).finished,
        thread.animate(
            [
                { height: `${thread.offsetHeight}px`, paddingTop: s.paddingTop, marginBlockEnd: s.marginBlockEnd },
                { height: '0px', paddingTop: '0px', marginBlockEnd: '0px' },
            ],
            { ...timing, delay: 120 },
        ).finished,
    ]);
    await change();
    next?.getAnimations().forEach((a) => a.cancel());
    tick?.getAnimations().forEach((a) => a.cancel());
}

// Set while focus lands on the next thread's tick, so it doesn't light that thread up
export const quietFocus = { id: null };
// Once the thread has gone, focus goes to the tick of the thread that took its place, so nothing scrolls.
// It arrives quietly: no lighting up the thread or showing the tick's tooltip, as each restyles the page mid-motion
export function focusAfterResolve(fold, next) {
    const target = next ?? fold;
    if (!target) return;
    quietFocus.id = next?.closest('[data-thread-id]')?.dataset.threadId;
    target.focus({ preventScroll: true });
    quietFocus.id = null;
    target.dispatchEvent(new FocusEvent('blur'));
    // Checked on the next frame, rather than forcing the page to lay out now
    requestAnimationFrame(() => {
        const scroller = target.closest('.c-comments-scroll');
        const r = target.getBoundingClientRect(), box = scroller?.getBoundingClientRect();
        if (box && (r.top < box.top || r.bottom > box.bottom)) target.scrollIntoView({ block: 'nearest', behavior: still() ? 'instant' : 'smooth' });
    });
    // A blue ring pulses out of the tick twice, to show where focus went; a layer that only scales and fades, so it runs off the main thread
    if (!next || still()) return;
    const ring = Object.assign(document.createElement('span'), { className: 'c-tick-ring' });
    // Drawn on the card over the tick, rather than inside the list, which would clip it at the top
    const card = next.closest('.c-comments-card');
    if (card) {
        const t = next.getBoundingClientRect(), c = card.getBoundingClientRect();
        Object.assign(ring.style, { inset: 'auto', zIndex: 2, top: `${t.top - c.top - card.clientTop}px`, left: `${t.left - c.left - card.clientLeft}px`, width: `${t.width}px`, height: `${t.height}px` });
        card.append(ring);
    } else next.append(ring);
    ring.animate([{ scale: 1, opacity: 1 }, { scale: 1.7, opacity: 0 }], { duration: 1000, easing: 'ease-out', iterations: 2 }).finished.then(() => ring.remove());
}

// The fold's line gives a little nod as the thread lands in it
export function bumpFold(scope) {
    if (still()) return;
    scope?.querySelector('[data-resolved-summary]')?.animate([{ scale: 1 }, { scale: 1.06, offset: 0.35 }, { scale: 1 }], { duration: 520, easing: ease });
}

// Call before a reopened thread leaves the fold; the function it returns, once it has gone, slides the rest of the fold
// up into its gap on transforms only, rather than letting it snap
export function closeGap(thread) {
    if (still() || !thread) return () => {};
    const els = [];
    for (let e = thread.nextElementSibling; e; e = e.nextElementSibling) els.push(e);
    const before = els.map((e) => e.getBoundingClientRect().top);
    return () => {
        const after = els.map((e) => e.getBoundingClientRect().top);
        const timing = { duration: 320, easing: 'cubic-bezier(0.45, 0, 0.2, 1)' };
        els.forEach((e, i) => before[i] - after[i] && e.animate([{ translate: `0 ${before[i] - after[i]}px` }, { translate: '0 0' }], timing));
    };
}

// Set while a reopened thread is being brought into view, so lighting it up doesn't scroll the card a second time
export const reopening = { id: null };

// Reopening glides the card to the top of the thread, then outlines it in blue for a moment
export function revealReopened(thread) {
    const scroller = thread?.closest('.c-comments-scroll');
    if (!scroller) return;
    const top = scroller.scrollTop + thread.getBoundingClientRect().top - scroller.getBoundingClientRect().top - 12;
    scroller.scrollTo({ top, behavior: still() ? 'instant' : 'smooth' });
    if (still()) return;
    // Already there, no scrollend comes
    const landed = Math.abs(scroller.scrollTop - Math.max(0, Math.min(top, scroller.scrollHeight - scroller.clientHeight))) < 1
        ? Promise.resolve()
        : new Promise((r) => {
              scroller.addEventListener('scrollend', r, { once: true });
              setTimeout(r, 2500);
          });
    landed.then(() => {
        const ring = Object.assign(document.createElement('span'), { className: 'c-reopen-ring' });
        thread.append(ring);
        const timing = { duration: 3200, easing: 'ease-out' };
        ring.animate([{ opacity: 1 }, { opacity: 1, offset: 0.55 }, { opacity: 0 }], timing).finished.then(() => ring.remove());
        // The card's arrow joins the outline, so it isn't a grey break in its edge
        const blue = { borderLeftColor: 'var(--color-blue-400)', borderBottomColor: 'var(--color-blue-400)', borderLeftWidth: '2px', borderBottomWidth: '2px' };
        document.querySelector('.c-comments-notch')?.animate([blue, { ...blue, offset: 0.55 }, {}], { ...timing, pseudoElement: '::before' });
    });
}
