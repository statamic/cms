import { afterEach, expect, test, vi } from 'vitest';
import { userEvent } from 'vitest/browser';
import { mount } from '@vue/test-utils';
import { Combobox } from '@/components/ui';
import { __, __n } from '@/bootstrap/globals';

Object.assign(window, { __, __n });

const options = [{ label: '<span title="2:1"><svg viewBox="0 0 28 20"></svg>\n    <span>2:1</span></span>', value: '2/1' }];

let wrapper;
afterEach(() => wrapper?.unmount());

function render(props) {
    wrapper = mount(Combobox, {
        attachTo: document.body,
        props: { options, labelHtml: true, searchable: false, ...props },
        global: { mocks: { __ } },
    });
}

test('html option labels are plain text in the option title and typeahead value', async () => {
    render({ modelValue: null });

    await wrapper.get('[data-ui-combobox-trigger]').trigger('keydown', { key: 'Enter' });

    const option = await vi.waitFor(() => {
        const renderedOption = document.querySelector('[data-ui-combobox-item="2/1"]');
        expect(renderedOption).not.toBeNull();

        return renderedOption;
    });

    expect(option.getAttribute('title')).toBe('2:1');
    expect(option.getAttribute('textvalue')).toBe('2:1');
});

test('html option labels are plain text in the remove button label', () => {
    render({ modelValue: ['2/1'], multiple: true });

    expect(wrapper.get('[data-ui-combobox-selected-options] button').attributes('aria-label')).toBe('Remove 2:1');
});

/** @see https://github.com/statamic/cms/issues/16273 */
test('selecting an option with enter in a taggable combobox does not also add the search text', async () => {
    render({
        options: [{ label: 'Email', value: 'email' }],
        modelValue: [],
        labelHtml: false,
        searchable: true,
        taggable: true,
        multiple: true,
        closeOnSelect: true,
    });

    await userEvent.click(wrapper.get('input').element);
    await userEvent.keyboard('mail');
    await vi.waitFor(() => expect(document.querySelector('[data-ui-combobox-item="email"]')).not.toBeNull());
    await userEvent.keyboard('{ArrowDown}{Enter}');

    expect(wrapper.emitted('added')).toBeUndefined();
    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual([['email']]);
});

const colourOptions = [
    { label: 'Red', value: 'red' },
    { label: 'Green', value: 'green' },
    { label: 'Blue', value: 'blue' },
];

async function selectAll() {
    await userEvent.click(wrapper.get('[data-ui-combobox-trigger]').element);
    await vi.waitFor(() => expect(document.activeElement.getAttribute('role')).toBe('option'));
    await userEvent.keyboard('{Control>}a{/Control}');
}

test('selecting all options with the keyboard selects their values', async () => {
    render({ options: colourOptions, modelValue: [], labelHtml: false, multiple: true });

    await selectAll();

    expect(wrapper.emitted('update:modelValue').at(-1)).toEqual([['red', 'green', 'blue']]);
});

test('selecting all options with the keyboard does not go past the max selections', async () => {
    render({ options: colourOptions, modelValue: ['red'], labelHtml: false, multiple: true, maxSelections: 2 });

    await selectAll();

    expect(wrapper.emitted('update:modelValue')).toBeUndefined();
});
