import { test, expect, beforeEach, vi } from 'vitest';

const toasted = { success: vi.fn(), show: vi.fn(), error: vi.fn() };

vi.mock('@inertiajs/vue3', () => ({ router: { on: () => {} } }));
vi.mock('@hoppscotch/vue-toasted', () => ({ default: {}, useToasted: () => toasted }));
vi.mock('@hoppscotch/vue-toasted/style.css', () => ({}));

let toasts;

beforeEach(async () => {
    Object.values(toasted).forEach((fn) => fn.mockReset());
    const { default: Toasts } = await import('../components/Toasts.js');
    toasts = new Toasts();
    toasts.initialize({ use: () => {} });
});

test.each([
    ['success', 'success'],
    ['info', 'show'],
    ['error', 'error'],
])('%s renders string messages as text', async (method, toastedMethod) => {
    await toasts[method]('<img src=x onerror="alert(1)">');

    const message = toasted[toastedMethod].mock.calls[0][0];

    expect(message).toBeInstanceOf(HTMLElement);
    expect(message.textContent).toBe('<img src=x onerror="alert(1)">');
    expect(message.querySelector('img')).toBeNull();
});

test('element messages are passed through', async () => {
    const el = document.createElement('div');
    el.innerHTML = '<strong>Saved</strong>';

    await toasts.success(el);

    expect(toasted.success.mock.calls[0][0]).toBe(el);
});
