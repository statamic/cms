import { expect, test } from 'vitest';
import Grid from '@/components/fieldtypes/grid/Grid.vue';

const component = (state) =>
    Grid.computed.component.call({
        config: { mode: 'table' },
        fields: [{}, {}],
        minTableWidth: null,
        ...state,
    });

const overflowed = (state, clientWidth, overflow) => {
    Grid.methods.tableOverflowed.call(
        Object.assign(state, { $refs: { container: { clientWidth } } }),
        overflow,
    );
    return state;
};

test('a grid that fits stays a table', () => {
    expect(component({ containerWidth: 800 })).toBe('GridTable');
});

test('a grid stacks once its table spills past it', () => {
    const state = overflowed(
        { containerWidth: 600, minTableWidth: null },
        594,
        140,
    );

    expect(state.minTableWidth).toBe(734);
    expect(component(state)).toBe('GridStacked');
});

test('a stacked grid goes back to a table once it is wide enough', () => {
    expect(component({ containerWidth: 733, minTableWidth: 734 })).toBe(
        'GridStacked',
    );
    expect(component({ containerWidth: 734, minTableWidth: 734 })).toBe(
        'GridTable',
    );
});

test('a single column grid that spills also stacks', () => {
    expect(
        component({ fields: [{}], containerWidth: 300, minTableWidth: 400 }),
    ).toBe('GridStacked');
});
