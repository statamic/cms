import { afterEach, expect, test } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import * as Globals from '@/bootstrap/globals';
import LogicTree from '@/components/forms/logic/LogicTree.vue';
import '../../../css/app.css';

Object.assign(window, Globals);
window.__ = key => key ?? '';

let wrapper;
let host;
afterEach(() => {
    wrapper?.unmount();
    host?.remove();
});

// Each page is a list of sections, given as a number of fields or { fields, display }.
// Rules map a field (page index, field index) to the index of the page it skips to.
function form(pages, rules = {}) {
    return pages.map((sections, page) => {
        let count = 0;

        return {
            _id: `page-${page}`,
            display: `Page ${page}`,
            sections: sections.map((section, index) => {
                const { fields, display } = typeof section === 'number' ? { fields: section } : section;

                return {
                    _id: `section-${page}-${index}`,
                    display: display ?? 'Section',
                    fields: Array.from({ length: fields }, () => {
                        const handle = `${page}-${count++}`;
                        return { _id: handle, handle, type: 'inline', fieldtype: 'text', icon: 'page', config: { display: handle } };
                    }),
                };
            }),
            rules: Object.entries(rules)
                .filter(([handle]) => handle.startsWith(`${page}-`))
                .map(([handle, destination]) => ({
                    _id: `rule-${handle}`,
                    destination: `page-${destination}`,
                    conditions: [{ _id: `condition-${handle}`, field: handle, operator: 'equals', value: 'x' }],
                })),
        };
    });
}

async function settle() {
    await nextTick();
    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
}

async function render(pages, density = 'compressed') {
    host = document.createElement('div');
    document.body.append(host);
    wrapper = mount(LogicTree, {
        attachTo: host,
        props: { pages, density },
        global: { directives: { tooltip: () => {} }, mocks: { __: window.__ } },
    });
    await settle();
}

const bends = handle => host.querySelector(`[data-field-id="${handle}"]`).classList.contains('has-adjacent-cell');

const longName = 'A section name long enough to wrap on to a second line';

// Page 0's fourth field skips ahead. Rows line up across pages, so a page with
// four fields has one level with the line, and one with three has its button there.
const scenarios = [
    ['a field in a crossed page', [[5], [4], [1]], 2, true],
    ['a page button in a crossed page', [[5], [3], [1]], 2, true],
    ['an obstacle in the second of two crossed pages', [[5], [1], [3], [1]], 3, true],
    ['an empty section in a crossed page', [[5], [2, 0], [1]], 2, true],
    ['a two-line section name in a crossed page', [[5], [3, { fields: 1, display: longName }], [1]], 2, true],
    ['nothing level with the line', [[5], [1], [1]], 2, false],
    ['a button just above the line', [[5], [2], [1]], 2, false],
    ['a one-line section name just below the line', [[5], [3, 1], [1]], 2, false],
    ['a field in the destination', [[5], [1], [6]], 2, false],
    ['a page button in the destination', [[5], [1], [3], [1]], 2, false],
    ['a field after the destination', [[5], [1], [1], [6]], 2, false],
    ['a page button after the destination', [[5], [1], [1], [3], [1]], 2, false],
];

test.each(['compressed', 'expanded'].flatMap(density => scenarios.map(scenario => [density, ...scenario])))(
    '%s: a skip line with %s',
    async (density, name, pages, destination, expected) => {
        await render(form(pages, { '0-3': destination }), density);
        expect(bends('0-3')).toBe(expected);
    },
);

test('a line to the next page never bends', async () => {
    await render(form([[5], [5], [5]], { '0-3': 1 }));
    expect(bends('0-3')).toBe(false);
});

test('each line only looks at the pages it crosses', async () => {
    await render(form([[5], [1], [5], [1]], { '0-3': 2, '0-4': 3 }));
    expect(bends('0-3')).toBe(false);
    expect(bends('0-4')).toBe(true);
});

test('lines are checked again when the form changes', async () => {
    const rules = { '0-3': 2 };
    await render(form([[5], [1], [1]], rules));
    expect(bends('0-3')).toBe(false);

    await wrapper.setProps({ pages: form([[5], [3], [1]], rules) });
    await settle();
    expect(bends('0-3')).toBe(true);

    await wrapper.setProps({ pages: form([[5], [1], [3], [1]], { '0-3': 3 }) });
    await settle();
    expect(bends('0-3')).toBe(true);
    await wrapper.setProps({ pages: form([[5], [1], [3], [1]], { '0-3': 2 }) });
    await settle();
    expect(bends('0-3')).toBe(false);
});
