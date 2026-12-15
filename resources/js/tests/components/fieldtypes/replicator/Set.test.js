import { mount } from '@vue/test-utils';
import { expect, test, vi } from 'vitest';
import { ref } from 'vue';
import * as Globals from '@/bootstrap/globals';
import Set from '@/components/fieldtypes/replicator/Set.vue';
import { containerContextKey } from '@/components/ui/Publish/Container.vue';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));
window.Statamic = { $fieldActions: { get: () => [] } };

test('the preview leaves out fields whose conditions fail', async () => {
    const hiddenFields = ref({
        'blocks.0.size': { hidden: true, omitValue: true },
        'blocks.0.height': { hidden: false, omitValue: false },
    });

    const wrapper = mount(Set, {
        shallow: true,
        props: {
            config: { handle: 'image', fields: [{ handle: 'layout' }, { handle: 'size' }, { handle: 'height' }] },
            id: 'set-1',
            fieldPath: 'blocks',
            metaPath: 'blocks',
            index: 0,
            collapsed: true,
            values: {},
            enabled: true,
            showFieldPreviews: true,
        },
        global: {
            provide: {
                replicatorSets: [],
                [containerContextKey]: {
                    previews: ref({ blocks: [{ layout_: 'carousel', size_: 'xl', height_: 'lg' }] }),
                    hiddenFields,
                    setFieldValue: vi.fn(),
                    setFieldMeta: vi.fn(),
                },
            },
        },
    });

    expect(wrapper.vm.previewText.replace(/<[^>]+>/g, '')).toBe('carousel / lg');

    hiddenFields.value['blocks.0.size'].omitValue = false;
    hiddenFields.value['blocks.0.height'].omitValue = true;
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.previewText.replace(/<[^>]+>/g, '')).toBe('carousel / xl');
});
