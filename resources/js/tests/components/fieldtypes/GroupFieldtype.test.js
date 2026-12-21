import { mount } from '@vue/test-utils';
import { expect, test } from 'vitest';
import { ref } from 'vue';
import * as Globals from '@/bootstrap/globals';
import GroupFieldtype from '@/components/fieldtypes/GroupFieldtype.vue';
import { containerContextKey } from '@/components/ui/Publish/Container.vue';

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));
window.Statamic = { $fieldActions: { get: () => [] } };

test('the preview leaves out fields whose conditions fail', () => {
    const wrapper = mount(GroupFieldtype, {
        shallow: true,
        props: {
            handle: 'video',
            fieldPathPrefix: 'blocks.0',
            value: {},
            config: { fields: [{ handle: 'source' }, { handle: 'youtube' }, { handle: 'vimeo' }] },
            showFieldPreviews: true,
        },
        global: {
            provide: {
                [containerContextKey]: {
                    previews: ref({ blocks: [{ video: { source_: 'Vimeo', youtube_: 'old', vimeo_: 'new' } }] }),
                    hiddenFields: ref({ 'blocks.0.video.youtube': { hidden: true, omitValue: true } }),
                },
            },
        },
    });

    expect(wrapper.vm.previewText).toBe('Vimeo / new');
});
