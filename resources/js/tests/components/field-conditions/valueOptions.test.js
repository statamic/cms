import { expect, test } from 'vitest';
import { valueOptions } from '@/components/field-conditions/valueOptions.js';
import { setTranslations } from '@/translations/translator.js';

setTranslations({
    '*.Free': 'Gratuit',
});

test('image choice option labels are not translated', () => {
    const options = valueOptions(
        {
            config: {
                type: 'image_choice',
                options: [
                    { key: 'free', label: 'Free' },
                    { key: 'paid', label: 'Paid' },
                ],
            },
        },
        'equals',
    );

    expect(options).toEqual([
        { value: 'free', label: 'Free' },
        { value: 'paid', label: 'Paid' },
    ]);
});
