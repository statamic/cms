import { expect, test } from 'vitest';
import Cell from '@/components/fieldtypes/grid/Cell.vue';

const hasSets = (type, value, component) => Cell.computed.hasSets.call({ field: { type, component }, value });

test('a bard cell has sets when its value holds a set node', () => {
    expect(hasSets('bard', [{ type: 'paragraph' }, { type: 'set', attrs: {} }])).toBe(true);
    expect(hasSets('bard', [{ type: 'paragraph' }])).toBe(false);
    expect(hasSets('bard', [])).toBe(false);
});

test('a replicator cell has sets when its value is not empty', () => {
    expect(hasSets('replicator', [{ type: 'quote' }])).toBe(true);
    expect(hasSets('replicator', [])).toBe(false);
});

test('other fieldtypes with array values never have sets', () => {
    expect(hasSets('table', [{ cells: ['a'] }])).toBe(false);
    expect(hasSets('assets', ['image.jpg'])).toBe(false);
    expect(hasSets('bard', null)).toBe(false);
});

test('fieldtypes built on the bard or replicator component count too', () => {
    expect(hasSets('custom_bard', [{ type: 'set', attrs: {} }], 'bard')).toBe(true);
    expect(hasSets('custom_replicator', [{ type: 'quote' }], 'replicator')).toBe(true);
});
