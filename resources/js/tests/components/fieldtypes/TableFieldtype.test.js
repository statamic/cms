import { mount } from '@vue/test-utils';
import { expect, test } from 'vitest';
import { computed } from 'vue';
import * as Globals from '@/bootstrap/globals';
import TableFieldtype from '@/components/fieldtypes/TableFieldtype.vue';
import { containerContextKey } from '@/components/ui/Publish/Container.vue';
import { Input, Button } from '@/components/ui';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));

test('value cells get content direction while chrome does not', () => {
    document.documentElement.setAttribute('dir', 'ltr');

    const wrapper = mount(TableFieldtype, {
        props: {
            value: [{ cells: ['hello', 'world'] }],
            handle: 'table',
        },
        components: {
            'ui-input': Input,
            'ui-button': Button,
        },
        global: {
            provide: {
                [containerContextKey]: {
                    direction: computed(() => 'rtl'),
                },
            },
        },
    });

    const input = wrapper.find('input');
    expect(input.attributes('dir')).toBe('rtl');

    const deleteColumnButton = wrapper.find('[aria-label="Delete Column"]');
    expect(deleteColumnButton.attributes('dir')).toBeUndefined();
});

test('rich text cells render sanitized html without starting an editor', () => {
    const wrapper = mount(TableFieldtype, {
        props: {
            value: [
                {
                    cells: [
                        '<strong>Bold</strong> <a href="/x">link</a>',
                        '<img src=x onerror="alert(1)">Probe<script>alert(2)</script>',
                        '<em>Italic</em> <sup>2</sup>',
                    ],
                },
            ],
            handle: 'table',
            config: { rich_text: true, buttons: ['bold', 'anchor', 'superscript'] },
        },
        components: {
            'ui-input': Input,
            'ui-button': Button,
        },
    });

    const cells = wrapper.findAll('.table-rich-text');
    expect(cells[0].html()).toContain('<strong>Bold</strong> <a href="/x">link</a>');
    expect(cells[1].element.innerHTML).toBe('Probe');
    // Marks without an enabled button are dropped, as in Bard.
    expect(cells[2].element.innerHTML).toBe('Italic <sup>2</sup>');
    expect(wrapper.find('.ProseMirror').exists()).toBe(false);
});
