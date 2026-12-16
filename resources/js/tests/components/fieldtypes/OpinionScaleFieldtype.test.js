import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, expect, test } from 'vitest';
import OpinionScaleFieldtype from '@/components/fieldtypes/OpinionScaleFieldtype.vue';

// Keeps each observer's callback so a test can report a resize
const observers = new Set();
window.ResizeObserver = class {
    constructor(callback) {
        this.callback = callback;
    }
    observe() {
        observers.add(this);
    }
    unobserve() {}
    disconnect() {
        observers.delete(this);
    }
};

let wrapper;
afterEach(() => wrapper?.unmount());

const range = (min, max) => Array.from({ length: max - min + 1 }, (_, i) => min + i);

// Mounts the scale, then gives its parent (the field wrapper) a width and reports the resize
const mountScale = async ({ width, scaleValues = range(0, 10), config = {} }) => {
    wrapper = mount(OpinionScaleFieldtype, {
        attachTo: document.body,
        props: {
            value: null,
            handle: 'rating',
            meta: { scaleValues },
            config: { low_label: 'Not likely', middle_label: 'Maybe', high_label: 'Very likely', ...config },
        },
    });

    Object.defineProperty(wrapper.element.parentElement, 'clientWidth', { value: width, configurable: true });
    observers.forEach((observer) => observer.callback());
    await new Promise((resolve) => requestAnimationFrame(resolve));
    await flushPromises();

    return wrapper;
};

const radiogroup = (wrapper) => wrapper.find('[role="radiogroup"]');
const legend = (wrapper) => wrapper.findAll('ul li').map((li) => li.findAll('span').map((span) => span.text()).join(' '));

test('a scale that fits stays on one row with its labels underneath', async () => {
    const wrapper = await mountScale({ width: 1000 });

    expect(radiogroup(wrapper).classes()).toContain('flex-wrap');
    expect(wrapper.find('ul').exists()).toBe(false);
    expect(wrapper.text()).toContain('Very likely');
});

test('a scale that does not fit splits into two even rows with a legend', async () => {
    const wrapper = await mountScale({ width: 300 });

    expect(radiogroup(wrapper).classes()).toContain('grid');
    expect(radiogroup(wrapper).attributes('style')).toContain('repeat(6,');
    expect(legend(wrapper)).toEqual(['0 Not likely', '5 Maybe', '10 Very likely']);
});

test('a scale too narrow for two rows wraps freely and keeps the legend', async () => {
    const wrapper = await mountScale({ width: 200 });

    expect(radiogroup(wrapper).classes()).toContain('flex-wrap');
    expect(legend(wrapper)).toHaveLength(3);
});

test('the legend only lists the labels that are set', async () => {
    const wrapper = await mountScale({ width: 300, config: { middle_label: null } });

    expect(legend(wrapper)).toEqual(['0 Not likely', '10 Very likely']);
});

test('labels that share a value each get a row', async () => {
    const wrapper = await mountScale({ width: 30, scaleValues: [0, 1] });

    expect(legend(wrapper)).toEqual(['0 Not likely', '0 Maybe', '1 Very likely']);
});

test('the radio group is described by its labels', async () => {
    for (const width of [1000, 300]) {
        const wrapper = await mountScale({ width });
        const id = radiogroup(wrapper).attributes('aria-describedby');

        expect(id).toBeTruthy();
        expect(wrapper.find(`[id="${id}"]`).text()).toContain('Very likely');
        wrapper.unmount();
    }
});
