import { expect, test } from 'vitest';
import diffWords from '@/components/ai-suggest/diff-words.js';

test('neighbouring words changed the same way come as one part', () => {
    expect(diffWords('Volunteer evenings carry on.', 'evenings carry on. This is an edit')).toEqual([
        { text: 'Volunteer', type: 'removed' },
        { text: 'evenings carry on.', type: 'same' },
        { text: 'This is an edit', type: 'added' },
    ]);
});
