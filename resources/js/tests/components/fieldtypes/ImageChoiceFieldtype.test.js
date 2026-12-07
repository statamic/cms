import { mount } from '@vue/test-utils';
import { expect, test } from 'vitest';
import ImageChoiceFieldtype from '@/components/fieldtypes/ImageChoiceFieldtype.vue';
import { ChoiceGrid } from '@/components/ui';
import { setTranslations } from '@/translations/translator.js';

setTranslations({
    '*.Free': 'Gratuit',
});

test('option labels are not translated', () => {
    const wrapper = mount(ImageChoiceFieldtype, {
        props: {
            value: [],
            handle: 'choice',
            config: {},
            meta: {
                options: [
                    { key: 'free', label: 'Free', image: 'https://example.com/free.jpg', letter: 'A' },
                    { key: 'paid', label: 'Paid', image: 'https://example.com/paid.jpg', letter: 'B' },
                ],
            },
        },
    });

    expect(wrapper.getComponent(ChoiceGrid).props('options')).toEqual([
        { value: 'free', label: 'Free', image: 'https://example.com/free.jpg', badge: 'A' },
        { value: 'paid', label: 'Paid', image: 'https://example.com/paid.jpg', badge: 'B' },
    ]);
    expect(wrapper.text()).toContain('Free');
    expect(wrapper.text()).not.toContain('Gratuit');
});
