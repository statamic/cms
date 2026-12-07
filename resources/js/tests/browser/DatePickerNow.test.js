import { afterEach, expect, test } from 'vitest';
import { userEvent } from 'vitest/browser';
import { mount } from '@vue/test-utils';
import { h } from 'vue';
import { CalendarDateTime, toZoned } from '@internationalized/date';
import DatePicker from '@/components/ui/DatePicker/DatePicker.vue';
import { config } from '@api';
import '../../../css/app.css';

window.__ = (key) => key;
config.initialize({ translationLocale: 'en' });

let wrapper;
let host;
afterEach(() => {
    wrapper?.unmount();
    host?.remove();
});

const updates = [];

const mountDatePicker = async () => {
    updates.length = 0;
    host = document.createElement('div');
    document.body.appendChild(host);

    wrapper = mount(
        {
            render: () =>
                h(DatePicker, {
                    modelValue: toZoned(new CalendarDateTime(2024, 1, 20, 15, 30), 'Europe/London'),
                    granularity: 'minute',
                    'onUpdate:modelValue': (value) => updates.push(value),
                }),
        },
        { attachTo: host, global: { mocks: { __: (key) => key, $date: { locale: 'en-GB' } }, directives: { tooltip: {} } } },
    );

    await new Promise((resolve) => requestAnimationFrame(resolve));
};

const wait = (ms = 50) => new Promise((resolve) => setTimeout(resolve, ms));
const trigger = () => document.querySelector('[data-date-picker-trigger]');
const nowButton = () => document.querySelector('[data-date-picker-now]');

// Opens the calendar from its button with the keyboard, then tabs through it to the Now button
const tabToNow = async () => {
    trigger().focus();
    await userEvent.keyboard('{Enter}');
    await wait(200);

    for (let i = 0; i < 15 && document.activeElement !== nowButton(); i++) {
        await userEvent.keyboard('{Tab}');
    }

    expect(document.activeElement).toBe(nowButton());
};

test.each([['{Enter}'], [' ']])('pressing %s on Now sets the date, closes the calendar and focuses its button', async (key) => {
    await mountDatePicker();
    await tabToNow();

    await userEvent.keyboard(key);
    await wait(300);

    expect(updates).toHaveLength(1);
    expect(updates[0].timeZone).toBe('Europe/London');
    expect(nowButton()).toBeNull();
    expect(document.activeElement).toBe(trigger());
});

test('Esc from the Now button closes the calendar without setting it and focuses its button', async () => {
    await mountDatePicker();
    await tabToNow();

    await userEvent.keyboard('{Escape}');
    await wait(300);

    expect(updates).toHaveLength(0);
    expect(nowButton()).toBeNull();
    expect(document.activeElement).toBe(trigger());
});
