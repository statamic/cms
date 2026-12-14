import { afterEach, beforeEach, expect, test, vi } from 'vitest';

// A stand-in for ResizeObserver, which jsdom doesn't have: it records what's observed, and `fire` reports a size for every target
let observers = [];
class FakeResizeObserver {
    constructor(callback) {
        this.callback = callback;
        this.targets = new Set();
        observers.push(this);
    }
    observe(target) {
        this.targets.add(target);
    }
    unobserve(target) {
        this.targets.delete(target);
    }
    fire() {
        this.callback([...this.targets].map((target) => ({ target })));
    }
}

let truncateOnResize;
let events;

beforeEach(async () => {
    observers = [];
    events = [];
    vi.stubGlobal('ResizeObserver', FakeResizeObserver);
    vi.resetModules();
    truncateOnResize = (await import('@/components/ui/MiddleEllipsis/TruncateText.js')).default;

    // Log every style read, so the test can see they all come before any change
    const getComputedStyle = window.getComputedStyle.bind(window);
    vi.spyOn(window, 'getComputedStyle').mockImplementation((element) => {
        events.push('read');
        const style = getComputedStyle(element);
        return { fontSize: '16px', fontFamily: 'Inter', width: element.dataset.width ?? style.width };
    });
});

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    document.body.innerHTML = '';
});

// A truncated element as MiddleEllipsis renders it: a narrow parent, with the text inside
function tile(text) {
    const wrapper = document.createElement('div');
    wrapper.dataset.width = '60';
    const element = document.createElement('div');
    element.textContent = text;
    wrapper.append(element);
    document.body.append(wrapper);
    Object.defineProperty(element, 'offsetParent', { value: wrapper });

    const set = Object.getOwnPropertyDescriptor(Node.prototype, 'textContent').set;
    Object.defineProperty(element, 'textContent', {
        get: () => element.firstChild?.data ?? '',
        set: (value) => {
            events.push('write');
            set.call(element, value);
        },
    });

    return element;
}

test('every element shares one observer, and is measured before any is changed', () => {
    const elements = ['a-very-long-file-name-number-one.jpg', 'a-very-long-file-name-number-two.jpg', 'a-very-long-file-name-number-three.jpg'].map(
        (text) => [tile(text), text],
    );
    elements.forEach(([element, text]) => truncateOnResize(element, text));

    expect(observers).toHaveLength(1);

    events = [];
    observers[0].fire();

    expect(events.filter((e) => e === 'write')).toHaveLength(3);
    expect(events.lastIndexOf('read')).toBeLessThan(events.indexOf('write'));
    elements.forEach(([element]) => expect(element.textContent).toContain('...'));
});

test('cleaning up stops watching that element only', () => {
    const [first, second] = ['first-long-file-name.jpg', 'second-long-file-name.jpg'].map((text) => [tile(text), text]);
    const stop = truncateOnResize(...first);
    truncateOnResize(...second);

    stop();

    expect([...observers[0].targets]).toEqual([second[0].offsetParent]);
});

test('two elements in one parent: cleaning up one keeps the parent observed for the other', () => {
    const first = tile('first-long-file-name.jpg');
    const second = document.createElement('div');
    second.textContent = 'second-long-file-name.jpg';
    first.offsetParent.append(second);
    Object.defineProperty(second, 'offsetParent', { value: first.offsetParent });

    const stop = truncateOnResize(first, 'first-long-file-name.jpg');
    truncateOnResize(second, 'second-long-file-name.jpg');
    stop();

    expect([...observers[0].targets]).toEqual([first.offsetParent]);
    observers[0].fire();
    expect(second.textContent).toContain('...');
});

test('binding new text to the same element truncates the new text', () => {
    const element = tile('the-first-very-long-file-name.jpg');
    const stop = truncateOnResize(element, 'the-first-very-long-file-name.jpg');
    observers[0].fire();
    stop();

    truncateOnResize(element, 'a-replacement-very-long-file-name.jpg');
    observers[0].fire();

    expect(element.textContent).toMatch(/^a-r.*\.\.\..*jpg$/);
});
