import { describe, test, expect, vi, beforeEach, afterEach } from 'vitest';

async function loadHelpers() {
    await import('../../frontend/helpers.js');
}

describe('Alpine $statamic magic', () => {
    beforeEach(() => {
        vi.resetModules();
    });

    afterEach(() => {
        delete window.Alpine;
        delete window.Statamic;
    });

    test('it registers when helpers load after Alpine', async () => {
        window.Alpine = { magic: vi.fn() };

        await loadHelpers();

        expect(window.Alpine.magic).toHaveBeenCalledWith('statamic', expect.any(Function));
    });

    test('it registers on alpine:init when helpers load before Alpine', async () => {
        await loadHelpers();

        window.Alpine = { magic: vi.fn() };
        document.dispatchEvent(new CustomEvent('alpine:init'));

        expect(window.Alpine.magic).toHaveBeenCalledWith('statamic', expect.any(Function));
    });

    test('it exposes the same helpers as the global without exposing the global itself', async () => {
        window.Alpine = { magic: vi.fn() };

        await loadHelpers();

        const magic = window.Alpine.magic.mock.calls[0][1]();

        expect(magic).not.toBe(window.Statamic);
        expect(magic.$conditions).toBe(window.Statamic.$conditions);
        expect(magic.$passkeys).toBe(window.Statamic.$passkeys);
    });

    test('it toggles fields using the magic', async () => {
        const { default: Alpine } = await import('alpinejs');
        window.Alpine = Alpine;

        await loadHelpers();

        document.body.innerHTML = `
            <form x-data="{ name: '' }">
                <p x-show="$statamic.$conditions.showField({ if: { name: 'not empty' } }, $data, 'greeting')">Hello</p>
            </form>
        `;

        Alpine.start();

        const greeting = document.querySelector('p');

        expect(greeting.style.display).toBe('none');

        Alpine.$data(document.querySelector('form')).name = 'Bilbo';

        // x-show reveals elements in a setTimeout.
        await vi.waitFor(() => expect(greeting.style.display).toBe(''));
    });
});
