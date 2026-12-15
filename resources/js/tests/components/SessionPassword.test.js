import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, expect, test, vi } from 'vitest';
import { portals } from '@api';
import { Description, Field } from '@/components/ui';
import SessionExpiry from '@/components/SessionExpiry.vue';
import ElevatedSessionModal from '@/components/modals/ElevatedSessionModal.vue';

vi.mock('@/composables/page-props.js', () => ({
    default: () => ({ sessionExpiry: { email: 'admin@example.com', lifetime: 7200, warnAt: 60 } }),
}));

let wrapper;

afterEach(() => {
    wrapper?.unmount();
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

test.each([
    ['Confirm Your Password', ElevatedSessionModal, { props: { method: 'password_confirmation' } }],
    ['Resume Your Session', SessionExpiry, { data: () => ({ isShowingLogin: true }) }],
])('%s focuses the password and pairs it with the account email', async (_, component, options) => {
    vi.stubGlobal('Statamic', { user: { email: 'admin@example.com' } });
    vi.spyOn(SessionExpiry.methods, 'startCountdown').mockImplementation(() => {});
    const submit = vi.spyOn(component.methods, 'submit').mockImplementation(() => {});

    wrapper = mount(component, {
        ...options,
        global: { components: { 'ui-field': Field, 'ui-description': Description } },
    });

    const target = document.createElement('div');
    target.id = `portal-target-${portals.all().at(-1).id}`;
    document.body.appendChild(target);
    await flushPromises();

    const password = target.querySelector('form input[type="password"][name="password"][autocomplete="current-password"]');
    expect(password).not.toBeNull();
    expect(password.form.querySelector('[autocomplete="username"]').value).toBe('admin@example.com');
    expect(document.activeElement).toBe(password);

    password.form.querySelector('button[type="submit"]').click();
    expect(submit).toHaveBeenCalledOnce();
});
