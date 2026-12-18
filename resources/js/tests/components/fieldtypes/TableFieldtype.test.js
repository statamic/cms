import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, expect, onTestFinished, test, vi } from 'vitest';
import { Editor } from '@tiptap/core';
import { toast } from '@api';
import { extensions } from '@/components/fieldtypes/table/richText.js';
import { computed, nextTick } from 'vue';
import * as Globals from '@/bootstrap/globals';
import TableFieldtype from '@/components/fieldtypes/TableFieldtype.vue';
import { containerContextKey } from '@/components/ui/Publish/Container.vue';
import { Input, Button } from '@/components/ui';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));

enableAutoUnmount(afterEach);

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
                        '<a href="javascript:alert(1)">bad</a> <a href=" JavaScript:alert(1)">bad2</a>',
                        0,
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
    expect(cells[3].element.innerHTML).toBe('bad bad2');
    expect(cells[4].element.innerHTML).toBe('0');
    expect(wrapper.find('.ProseMirror').exists()).toBe(false);
});

test('a cell being edited stops editing when the field turns read-only', async () => {
    const wrapper = mount(TableFieldtype, {
        attachTo: document.body,
        props: {
            value: [{ cells: ['<strong>One</strong>', 'Two'] }],
            handle: 'table',
            config: { rich_text: true, buttons: ['bold'] },
        },
        components: {
            'ui-input': Input,
            'ui-button': Button,
        },
    });

    await wrapper.findAll('.table-rich-text')[0].trigger('focusin');
    await flushPromises();
    const editor = wrapper.find('.ProseMirror');
    expect(editor.exists()).toBe(true);
    expect(editor.attributes('contenteditable')).toBe('true');

    await wrapper.setProps({ readOnly: true });
    await nextTick();

    expect(wrapper.find('.ProseMirror').exists()).toBe(false);
    expect(editor.attributes('contenteditable')).toBe('false');
    expect(wrapper.findAll('.table-rich-text')[0].element.innerHTML).toBe('<strong>One</strong>');
});

test('a link with a disallowed protocol is refused and keeps the existing link', () => {
    const error = vi.spyOn(toast, 'error').mockImplementation(() => {});
    const editor = new Editor({
        extensions: extensions(['anchor'], { events: { on() {} } }),
        content: '<a href="https://statamic.com">docs</a>',
    });
    editor.commands.selectAll();

    expect(editor.commands.setLink({ href: 'ftp://example.com' })).toBe(false);
    expect(editor.getHTML()).toBe('<a href="https://statamic.com">docs</a>');
    expect(error).toHaveBeenCalledOnce();

    expect(editor.commands.setLink({ href: null })).toBe(true);
    expect(editor.getHTML()).toBe('docs');

    editor.destroy();
    error.mockRestore();
});

test('Esc leaves fullscreen and the action says how', async () => {
    window.Statamic = { $fieldActions: { get: () => [] } };
    onTestFinished(() => delete window.Statamic);
    const bindings = [];
    const wrapper = mount(TableFieldtype, {
        props: {
            value: [{ cells: ['hello'] }],
            handle: 'table',
            config: { fullscreen: true },
        },
        components: {
            'ui-input': Input,
            'ui-button': Button,
        },
        global: {
            provide: {
                [containerContextKey]: {
                    direction: computed(() => 'ltr'),
                },
            },
            mocks: {
                $keys: {
                    bindGlobal: (key, callback) => {
                        const binding = { key, callback, destroy: vi.fn() };
                        bindings.push(binding);
                        return binding;
                    },
                },
            },
            stubs: { portal: { template: '<div><slot /></div>' } },
        },
    });
    const title = () => wrapper.vm.internalFieldActions[0].title;

    expect(title()).toMatch(/^Fullscreen/);

    wrapper.vm.toggleFullscreen();
    await nextTick();

    expect(title()).toMatch(/^Exit Fullscreen .* or Esc\)$/);
    expect(bindings.map((b) => b.key)).toEqual(['esc']);

    bindings[0].callback();
    await nextTick();

    expect(wrapper.vm.fullScreenMode).toBe(false);
    expect(title()).toMatch(/^Fullscreen/);
    expect(bindings[0].destroy).toHaveBeenCalled();
});
