import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { loadLanguageAsync } from 'laravel-vue-i18n';
import { describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import { useImpersonation } from '@/Composables/useImpersonation';
import { useStaging } from '@/Composables/useStaging';
import { globalProgress } from '@/Composables/useTutorialProgress';
import { SeasonAvatarBadge } from '@/Features/Admin/Seasons';
import { useSeasonSettings } from '@/Features/Admin/Seasons/useSeasonSettings';
import { router } from '@/mocks/inertia.mock';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import ShellAccountMenu from '../ShellAccountMenu.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const stubs = {
  ...commonStubs,
  DropdownMenuSub: { template: '<div data-testid="dropdown-menu-sub"><slot /></div>' },
  DropdownMenuSubTrigger: {
    template: '<button type="button" data-testid="dropdown-sub-trigger"><slot /></button>',
  },
  DropdownMenuSubContent: { template: '<div data-testid="dropdown-sub-content"><slot /></div>' },
  AccessibilitySettings: { template: '<div data-testid="accessibility-settings" />' },
};

const mountMenu = () =>
  mount(ShellAccountMenu, {
    global: { stubs },
  });

describe('ShellAccountMenu', () => {
  it.each([
    { season: null, visible: false },
    { season: { key: 'advent', year: 2026, treeLocked: false }, visible: true },
  ])(
    'opens the season settings only while a season is present: $visible',
    async ({ season, visible }) => {
      vi.mocked(usePage).mockReturnValue(createMockPage({ season }));
      const wrapper = mountMenu();

      const { settingsOpen } = useSeasonSettings();
      const item = wrapper.find('[data-slot="season-settings-menu-item"]');

      expect(item.exists()).toBe(visible);
      if (visible) {
        await item.trigger('click');
      }
      expect(settingsOpen.value).toBe(visible);
      settingsOpen.value = false;
      wrapper.unmount();
    },
  );

  it("after the season keeps only a link to last winter's tree", () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ season: null, seasonArchive: { year: 2026 } }),
    );
    const wrapper = mountMenu();

    expect(wrapper.find('[data-slot="season-settings-menu-item"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="season-tree-archive-link"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it.each([
    { season: null, visible: false },
    { season: { key: 'advent', year: 2026, treeLocked: false }, visible: true },
  ])('puts your ornament on the avatar only in season: $visible', ({ season, visible }) => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ season }));
    const wrapper = mountMenu();

    expect(wrapper.findComponent(SeasonAvatarBadge).exists()).toBe(visible);
    wrapper.unmount();
  });

  it('renders user initials and name in the trigger button', () => {
    const wrapper = mountMenu();
    const trigger = wrapper.find('button');

    expect(trigger.get('.sr-only').text()).toBe('Test User, shell.chrome.account');
    expect(trigger.classes()).not.toContain('border-l');
    expect(trigger.text()).toContain('TU'); // Test User initials
    expect(trigger.text()).toContain('Test User');
    // The name keeps its own casing: the trigger does not take the uppercase button voice.
    expect(trigger.classes()).toContain('normal-case');
    expect(trigger.classes()).not.toContain('uppercase');
  });

  it('renders user name and email in the identity header', () => {
    const wrapper = mountMenu();
    const content = wrapper.find('[data-testid="dropdown-menu-content"]');

    expect(content.text()).toContain('Test User');
    expect(content.text()).toContain('test@vusa.lt');
  });

  it('renders navigation links to profile and notification settings', () => {
    const wrapper = mountMenu();
    const links = wrapper.findAll('a');

    expect(
      links.some(
        (l) =>
          l.attributes('href')?.includes('/profile') || l.text().includes('shell.chrome.account'),
      ),
    ).toBe(true);
    expect(links.some((l) => l.text().includes('shell.account.notifications'))).toBe(true);
    expect(wrapper.get('[data-slot="appearance-link"]').attributes('href')).toContain(
      'profile.appearance',
    );
  });

  it('tags the appearance item as new until its page has been opened, never the avatar', async () => {
    globalProgress.value = {};
    const wrapper = mountMenu();

    expect(wrapper.find('[data-slot="appearance-new-badge"]').exists()).toBe(true);
    expect(wrapper.get('[data-slot="appearance-link"]').text()).toContain(
      'tutorials.spotlight_eyebrow',
    );
    expect(wrapper.find('[data-slot="spotlight-popover"]').exists()).toBe(false);

    globalProgress.value = { 'spotlight-appearance-page-v2': '2026-12-26' };
    await nextTick();
    expect(wrapper.text()).not.toContain('tutorials.spotlight_eyebrow');

    globalProgress.value = {};
    wrapper.unmount();
  });

  it('renders submenu triggers for appearance, help, and about without duplicating my support requests', () => {
    const wrapper = mountMenu();
    const content = wrapper.find('[data-testid="dropdown-menu-content"]');

    expect(content.text()).toContain('shell.account.appearance');
    expect(content.text()).toContain('shell.account.help');
    expect(content.text()).toContain('shell.account.report_problem');
    expect(content.text()).not.toContain('shell.account.my_requests');
    expect(
      wrapper
        .findAll('a')
        .some((link) => link.attributes('href') === '/mocked-route/mySupportRequests.index'),
    ).toBe(false);
    expect(content.text()).toContain('shell.account.about');
  });

  it.each(['theme-toggle', 'start-fm-open'])('offers %s without opening a submenu', (slot) => {
    const item = mountMenu().get(`[data-slot="${slot}"]`);

    expect(item.element.closest('[data-testid="dropdown-menu-sub"]')).toBeNull();
  });

  it('renders action to trigger logout', async () => {
    const wrapper = mountMenu();
    const logoutItem = wrapper.findAll('button').find((b) => b.text().includes('auth.logout'));

    expect(logoutItem?.exists()).toBe(true);
    await logoutItem?.trigger('click');
    await vi.waitFor(() => expect(router.post).toHaveBeenCalled());
  });

  it('loads the new language dictionary once the locale reload succeeds', async () => {
    const wrapper = mountMenu();
    const languageItem = wrapper.get('[data-slot="language-settings"]');

    expect(languageItem.element.closest('[data-testid="dropdown-menu-sub"]')).toBeNull();
    expect(languageItem.get('[lang]').attributes('lang')).toBe('en');
    await languageItem.trigger('click');
    const options = vi.mocked(router.reload).mock.lastCall?.[0];
    expect(options?.data).toEqual({ lang: 'en' });

    options?.onSuccess?.({} as never);
    expect(loadLanguageAsync).toHaveBeenCalledWith('en');
  });

  it('is marked and offers the way back while impersonating', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { user: { name: 'Ona' }, impersonating: { impersonator_name: 'Admin' } },
      }),
    );
    const wrapper = mountMenu();

    expect(wrapper.get('[data-slot="account-menu-trigger"]').attributes('data-impersonating')).toBe(
      'true',
    );
    expect(wrapper.text()).toContain('Admin');
    expect(wrapper.find('[data-slot="impersonation-stop"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="impersonation-open"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('opens what the closed staging toasts offered', async () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { env: 'staging' },
        auth: { user: { name: 'Admin', isSuperAdmin: true }, impersonating: null },
        staging: {
          isStaging: true,
          filesReadOnly: false,
          sharepointReadOnly: false,
          mailToRequester: false,
        },
      }),
    );
    const wrapper = mountMenu();
    await wrapper.get('[data-slot="impersonation-open"]').trigger('click');
    await wrapper.get('[data-slot="staging-details-open"]').trigger('click');

    const { pickerOpen } = useImpersonation();
    const { detailsOpen } = useStaging();
    expect([pickerOpen.value, detailsOpen.value]).toEqual([true, true]);
    pickerOpen.value = false;
    detailsOpen.value = false;
    wrapper.unmount();
  });
});
