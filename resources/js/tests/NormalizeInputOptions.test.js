import { it, expect } from 'vitest';
import hasInputOptions from '../components/fieldtypes/HasInputOptions';
import { setTranslations } from '@/translations/translator.js';
const normalizeInputOptions = hasInputOptions.methods.normalizeInputOptions;

setTranslations({
    '*.One': 'Uno',
});

it('normalizes input options with simple array', () => {
    expect(normalizeInputOptions(['one', 'two'])).toEqual([
        { value: 'one', label: 'one' },
        { value: 'two', label: 'two' },
    ]);

    expect(normalizeInputOptions(['One', 'Two'])).toEqual([
        { value: 'One', label: 'Uno' },
        { value: 'Two', label: 'Two' },
    ]);
});

it('normalizes input options with object', () => {
    expect(
        normalizeInputOptions({
            one: 'One',
            two: 'Two',
        }),
    ).toEqual([
        { value: 'one', label: 'Uno' },
        { value: 'two', label: 'Two' },
    ]);
});

it('normalizes input options with array of objects with value label keys', () => {
    expect(
        normalizeInputOptions([
            { value: 'one', label: 'One' },
            { value: 'two', label: 'Two' },
        ]),
    ).toEqual([
        { value: 'one', label: 'Uno' },
        { value: 'two', label: 'Two' },
    ]);
});

it('normalizes input options with array of objects with key value keys', () => {
    expect(
        normalizeInputOptions([
            { key: 'one', value: 'One' },
            { key: 'two', value: 'Two' },
        ]),
    ).toEqual([
        { value: 'one', label: 'Uno' },
        { value: 'two', label: 'Two' },
    ]);
});

it('normalizes input options with array of objects with key label keys', () => {
    expect(
        normalizeInputOptions([
            { key: 'one', label: 'One', image: 'one.jpg' },
            { key: 'two', label: 'Two', image: 'two.jpg' },
        ]),
    ).toEqual([
        { value: 'one', label: 'Uno' },
        { value: 'two', label: 'Two' },
    ]);
});

it('preserves icon when normalizing object options with value label keys', () => {
    expect(
        normalizeInputOptions([
            { value: 'one', label: 'One', icon: 'globe' },
            { value: 'two', label: 'Two' },
        ]),
    ).toEqual([
        { value: 'one', label: 'Uno', icon: 'globe' },
        { value: 'two', label: 'Two' },
    ]);
});

it('preserves icon when normalizing object options with key value keys', () => {
    expect(
        normalizeInputOptions([
            { key: 'one', value: 'One', icon: 'globe' },
            { key: 'two', value: 'Two' },
        ]),
    ).toEqual([
        { value: 'one', label: 'Uno', icon: 'globe' },
        { value: 'two', label: 'Two' },
    ]);
});

it('leaves labels untranslated when translation is disabled', () => {
    expect(normalizeInputOptions(['One', 'Two'], false)).toEqual([
        { value: 'One', label: 'One' },
        { value: 'Two', label: 'Two' },
    ]);

    expect(normalizeInputOptions({ one: 'One', two: null }, false)).toEqual([
        { value: 'one', label: 'One' },
        { value: 'two', label: 'two' },
    ]);

    expect(
        normalizeInputOptions(
            [
                { key: 'one', value: 'One' },
                { key: 'two', value: null },
            ],
            false,
        ),
    ).toEqual([
        { value: 'one', label: 'One' },
        { value: 'two', label: 'two' },
    ]);
});
