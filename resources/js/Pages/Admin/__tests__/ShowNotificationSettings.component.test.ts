import { router, useForm, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { Select } from '@/Components/ui/select';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import ShowNotificationSettings from '../ShowNotificationSettings.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
// The real composable imports `virtual:pwa-register`; this reads the same shared prop it does.
vi.mock('@/Composables/usePWA', async () => {
  const { computed } = await import('vue');
  const inertia = await import('@inertiajs/vue3');
  return {
    usePWA: () => ({
      hasAnyPushSubscription: computed(() =>
        Boolean(
          (inertia.usePage().props.pwa as { hasPushSubscription?: boolean } | undefined)
            ?.hasPushSubscription,
        ),
      ),
    }),
  };
});

const type = (value: string, section: string, overrides: Record<string, unknown> = {}) => ({
  value,
  section,
  sectionColor: 'neutral',
  sectionModelEnumKey: 'TASK',
  lockedEmail: null,
  email: 'digest',
  push: false,
  ...overrides,
});

const props = {
  notificationTypes: [
    type('task_assigned', 'task'),
    type('task_reminder', 'task', { email: 'immediate', push: true }),
    type('member_registration', 'registration', { lockedEmail: 'immediate', email: 'immediate' }),
  ],
  notificationPreferences: {
    digest_frequency_hours: 24,
    digest_send_hour: 15,
    emails: [],
    muted_until: null,
    reminder_settings: { task_reminder_days: [3], meeting_reminder_hours: [24] },
  },
  availableEmails: [
    { email: 'test@example.com', label: 'Test', type: 'user' as const },
    { email: 'duty@vusa.lt', label: 'Duty', type: 'duty' as const },
  ],
  defaultEmail: 'duty@vusa.lt',
};

// Menu contents render in a portal; inline stand-ins keep the section shortcut reachable.
const menuStubs = {
  DropdownMenu: { template: '<div><slot /></div>' },
  DropdownMenuTrigger: { template: '<div><slot /></div>' },
  DropdownMenuContent: { template: '<div><slot /></div>' },
  DropdownMenuLabel: { template: '<div><slot /></div>' },
  DropdownMenuSeparator: { template: '<hr />' },
  DropdownMenuItem: {
    emits: ['select'],
    template: '<button type="button" @click="$emit(\'select\')"><slot /></button>',
  },
};

const mountPage = (overrides: Partial<typeof props> = {}) =>
  mount(ShowNotificationSettings, {
    props: { ...props, ...overrides },
    global: { stubs: { ...commonStubs, ...menuStubs, PushDeviceManagement: true } },
  });

const lastForm = () => vi.mocked(useForm).mock.results.at(-1)!.value;

beforeEach(() => {
  vi.mocked(usePage).mockReturnValue(createMockPage({ pwa: { hasPushSubscription: true } }));
});

afterEach(() => {
  vi.clearAllMocks();
});

describe('ShowNotificationSettings', () => {
  it('renders one panel per section with a row per type', () => {
    const wrapper = mountPage();

    expect(wrapper.findAll('[data-slot="notification-section"]')).toHaveLength(2);
    expect(
      wrapper
        .findAll('[data-slot="notification-type-row"]')
        .map((row) => row.attributes('data-type')),
    ).toEqual(['task_assigned', 'task_reminder', 'member_registration']);
  });

  it('opens only the first section and sums up the closed ones', async () => {
    const wrapper = mountPage();
    const sections = wrapper.findAll('[data-slot="notification-section"]');
    const first = sections[0]!;
    const second = sections[1]!;
    const trigger = second.get('[data-slot="form-panel-trigger"]');

    expect(first.get('[data-slot="form-panel-trigger"]').attributes('aria-expanded')).toBe('true');
    expect(trigger.attributes('aria-expanded')).toBe('false');
    expect(second.get('[data-slot="form-panel-summary"]').text()).toContain('summary_immediate');

    await trigger.trigger('click');

    expect(trigger.attributes('aria-expanded')).toBe('true');
    expect(first.get('[data-slot="form-panel-trigger"]').attributes('aria-expanded')).toBe('true');
  });

  it('sets every editable type of a section from the section menu', async () => {
    const wrapper = mountPage();

    await wrapper.find('[data-section-email="off"]').trigger('click');

    expect(lastForm().types.task_assigned.email).toBe('off');
    expect(lastForm().types.task_reminder.email).toBe('off');
    expect(lastForm().types.member_registration.email).toBe('immediate');
  });

  it('disables push choices and says why when no device is connected', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ pwa: { hasPushSubscription: false } }));
    const wrapper = mountPage();

    expect(wrapper.find('[data-testid="push-unavailable"]').exists()).toBe(true);
    expect(
      wrapper
        .find('[data-type="task_reminder"] [data-testid="push-toggle"]')
        .attributes('disabled'),
    ).toBeDefined();
  });

  it('writes a one-item array when the task reminder choice changes', async () => {
    const wrapper = mountPage();

    expect(wrapper.find('[data-testid="task-reminder-3"]').attributes('aria-pressed')).toBe('true');
    expect(wrapper.find('[data-testid="task-reminder-7"]').exists()).toBe(false);
    await wrapper.find('[data-testid="task-reminder-1"]').trigger('click');
    expect(lastForm().reminder_settings.task_reminder_days).toEqual([1]);
    await wrapper.find('[data-testid="task-reminder-3"]').trigger('click');
    expect(lastForm().reminder_settings.task_reminder_days).toEqual([3]);
  });

  it('offers two digest modes and keeps the selected hour when switching modes', async () => {
    const wrapper = mountPage();

    expect(wrapper.findAll('[data-testid^="digest-frequency-"]')).toHaveLength(2);
    expect(wrapper.findComponent(Select).props('modelValue')).toBe(15);
    wrapper.findComponent(Select).vm.$emit('update:modelValue', 18);
    await wrapper.vm.$nextTick();
    expect(lastForm().digest_send_hour).toBe(18);

    await wrapper.find('[data-testid="digest-frequency-4"]').trigger('click');
    expect(lastForm().digest_frequency_hours).toBe(4);
    expect(wrapper.find('[data-testid="digest-send-hour"]').exists()).toBe(false);
    expect(lastForm().digest_send_hour).toBe(18);

    await wrapper.find('[data-testid="digest-frequency-24"]').trigger('click');
    expect(wrapper.findComponent(Select).props('modelValue')).toBe(18);
  });

  it('renders extra settings wrapper only for rows that actually have extra settings', () => {
    const wrapper = mountPage();

    expect(
      wrapper.find('[data-type="task_assigned"] [data-slot="notification-type-extra"]').exists(),
    ).toBe(false);
    expect(
      wrapper.find('[data-type="task_reminder"] [data-slot="notification-type-extra"]').exists(),
    ).toBe(true);
  });

  it('mutes immediately through its own endpoint for a week or a month only', async () => {
    const wrapper = mountPage();

    expect(wrapper.find('[data-testid="mute-1"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="mute-4"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="mute-24"]').exists()).toBe(false);

    await wrapper.find('[data-testid="mute-168"]').trigger('click');
    expect(router.patch).toHaveBeenCalledWith(
      route('profile.muteNotifications'),
      { hours: 168 },
      expect.any(Object),
    );

    await wrapper.find('[data-testid="mute-720"]').trigger('click');
    expect(router.patch).toHaveBeenCalledWith(
      route('profile.muteNotifications'),
      { hours: 720 },
      expect.any(Object),
    );
  });

  it('unmutes without submitting the settings form, which would cancel the request', async () => {
    const wrapper = mountPage({
      notificationPreferences: {
        ...props.notificationPreferences,
        muted_until: '2099-01-01T12:00:00+00:00',
      },
    });

    expect(wrapper.find('[data-testid="muted-banner"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="unmute"]').attributes('type')).toBe('button');

    await wrapper.find('[data-testid="unmute"]').trigger('click');

    expect(router.patch).toHaveBeenCalledWith(
      route('profile.muteNotifications'),
      { hours: null },
      expect.any(Object),
    );
    expect(lastForm().patch).not.toHaveBeenCalled();
  });

  it('restores the defaults after confirming', async () => {
    const wrapper = mountPage();

    await wrapper.find('[data-testid="reset-defaults"]').trigger('click');
    wrapper.findComponent({ name: 'ConfirmDialog' }).vm.$emit('confirm');

    expect(router.delete).toHaveBeenCalledWith(
      route('profile.resetNotificationPreferences'),
      expect.objectContaining({ preserveState: false }),
    );
  });

  it('submits the form with form.patch', async () => {
    const wrapper = mountPage();

    await wrapper.find('form').trigger('submit');

    expect(lastForm().patch).toHaveBeenCalledWith(
      route('profile.updateNotificationPreferences'),
      expect.any(Object),
    );
  });
});
