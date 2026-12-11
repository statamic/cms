import { mount } from '@vue/test-utils';
import { afterEach, expect, test, vi } from 'vitest';
import { CalendarDate, CalendarDateTime, toZoned } from '@internationalized/date';
import DatePicker from '@/components/ui/DatePicker/DatePicker.vue';
import TimezoneHoverCard from '@/components/ui/TimezoneHoverCard.vue';
import { config } from '@api';
import { setDefaultLocale } from '@/components/FormattingLocale.js';

window.__ = (key) => key;

config.initialize({ translationLocale: 'en' });

const makeDatePicker = (modelValue, granularity = 'minute', props = {}) => {
    return mount(DatePicker, {
        props: { modelValue, granularity, ...props },
        global: {
            mocks: {
                $date: { locale: 'en-US' },
            },
        },
    });
};

test('day period reflects the zoned date rather than the browser timezone', () => {
    process.env.TZ = 'America/New_York';

    const datePicker = makeDatePicker(toZoned(new CalendarDateTime(2024, 1, 20, 15, 30), 'Europe/London'));

    expect(datePicker.get('[data-reka-date-field-segment="hour"]').text()).toBe('3');
    expect(datePicker.get('[data-reka-date-field-segment="dayPeriod"]').text()).toBe('PM');
});

test('typing an hour keeps the day period of the zoned date', async () => {
    process.env.TZ = 'America/New_York';

    const modelValue = toZoned(new CalendarDateTime(2024, 1, 20, 15, 30), 'Europe/London');
    const datePicker = makeDatePicker(modelValue);

    await datePicker.get('[data-reka-date-field-segment="hour"]').trigger('keydown', { key: '5' });

    expect(datePicker.emitted('update:modelValue')[0][0].toString()).toBe(modelValue.set({ hour: 17 }).toString());
});

test.each([
    ['minute', false],
    ['second', true],
])('the timezone hover card with %s granularity shows seconds: %s', (granularity, showSeconds) => {
    const datePicker = makeDatePicker(toZoned(new CalendarDateTime(2024, 1, 20, 15, 30, 27), 'Europe/London'), granularity);

    expect(datePicker.findComponent(TimezoneHoverCard).props('showSeconds')).toBe(showSeconds);
});

const originalTimeZone = process.env.TZ;

afterEach(() => {
    vi.useRealTimers();
    setDefaultLocale(null);
    if (originalTimeZone === undefined) delete process.env.TZ;
    else process.env.TZ = originalTimeZone;
});

test('the Now button shows the current time in the date\'s timezone and sets it', async () => {
    process.env.TZ = 'America/New_York';
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2025-12-25T10:42:30.500Z'));

    const datePicker = makeDatePicker(toZoned(new CalendarDateTime(2024, 1, 20, 15, 30), 'Europe/London'), 'minute', { inline: true });
    const button = datePicker.get('[data-date-picker-now]');

    expect(button.text()).toBe('Now · 10:42 AM');

    await button.trigger('click');

    expect(datePicker.emitted('update:modelValue')[0][0].toString()).toBe('2025-12-25T10:42:00+00:00[Europe/London]');
});

test('without a time, the button sets today', async () => {
    process.env.TZ = 'America/New_York';
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2025-12-25T03:00:00Z'));

    const datePicker = makeDatePicker(new CalendarDate(2024, 1, 20), 'day', { inline: true });
    const button = datePicker.get('[data-date-picker-now]');

    expect(button.text()).toBe('Today · Dec 24');

    await button.trigger('click');

    expect(datePicker.emitted('update:modelValue')[0][0].toString()).toBe('2025-12-24');
});

test('with no date yet, the button uses the timezone it is given', async () => {
    // 11pm Dec 24 in New York is already Dec 25 in London
    process.env.TZ = 'America/New_York';
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2025-12-25T04:00:00Z'));

    const datePicker = makeDatePicker(null, 'minute', { inline: true, timezone: 'Europe/London' });
    const button = datePicker.get('[data-date-picker-now]');

    expect(button.text()).toBe('Now · 4:00 AM');

    await button.trigger('click');

    expect(datePicker.emitted('update:modelValue')[0][0].toString()).toBe('2025-12-25T04:00:00+00:00[Europe/London]');
});

test.each([
    ['minute', '2025-01-01T00:00:00.000Z', '2025-12-31T00:00:00.000Z', false],
    ['minute', null, '2026-12-07T00:00:00.000Z', true],
    ['day', '2025-01-01T00:00:00.000Z', '2025-12-31T00:00:00.000Z', false],
    ['minute', '2026-01-01T00:00:00.000Z', null, true],
    ['day', null, '2026-12-07T00:00:00.000Z', true],
])('with %s granularity, earliest %s and latest %s, the Now button shows: %s', (granularity, min, max, shows) => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-07T10:00:00Z'));

    const datePicker = makeDatePicker(null, granularity, { inline: true, min, max, timezone: 'Europe/London' });

    expect(datePicker.find('[data-date-picker-now]').exists()).toBe(shows);
});

test('the Now button uses the formatting locale, like the date itself', () => {
    process.env.TZ = 'America/New_York';
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2025-12-25T10:42:30Z'));
    setDefaultLocale('en-GB');

    expect(makeDatePicker(null, 'minute', { inline: true, timezone: 'Europe/London' }).get('[data-date-picker-now]').text()).toBe('Now · 10:42');
    expect(makeDatePicker(null, 'day', { inline: true, timezone: 'Europe/London' }).get('[data-date-picker-now]').text()).toBe('Today · 25 Dec');
});

test('the Now button can be turned off', () => {
    const datePicker = makeDatePicker(new CalendarDate(2024, 1, 20), 'day', { inline: true, nowButton: false });

    expect(datePicker.find('[data-date-picker-now]').exists()).toBe(false);
});

test('a read-only inline calendar has no Now button', () => {
    const datePicker = makeDatePicker(new CalendarDate(2024, 1, 20), 'day', { inline: true, readOnly: true });

    expect(datePicker.find('[data-date-picker-now]').exists()).toBe(false);
});
