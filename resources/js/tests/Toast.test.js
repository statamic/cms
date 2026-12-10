import Vue from 'vue';

let Toast;

beforeAll(() => {
    global.Vue = Vue;
    Toast = require('../mixins/Toast.js').default;
});

const makeInstance = () => {
    const vm = {
        $toasted: {
            show: jest.fn(),
            success: jest.fn(),
            error: jest.fn(),
        },
    };
    Object.entries(Toast.methods).forEach(([name, method]) => vm[name] = method.bind(vm));
    return vm;
};

test.each([
    ['setFlashInfo', 'show'],
    ['setFlashSuccess', 'success'],
    ['setFlashError', 'error'],
])('%s passes the message as a text-only element', (method, toastedMethod) => {
    const vm = makeInstance();

    vm[method]('<b>Hello</b> <img src="x">');

    const message = vm.$toasted[toastedMethod].mock.calls[0][0];

    expect(message).toBeInstanceOf(HTMLElement);
    expect(message.children).toHaveLength(0);
    expect(message.textContent).toBe('<b>Hello</b> <img src="x">');
});

test('it passes element messages through untouched', () => {
    const vm = makeInstance();
    const el = document.createElement('strong');

    vm.setFlashSuccess(el);

    expect(vm.$toasted.success.mock.calls[0][0]).toBe(el);
});
