import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { Dialog } from '@/Components/ui/dialog';
import { useImpersonation } from '@/Composables/useImpersonation';
import { createMockPage } from '@/tests/helpers/createMockPage';

import MobileMenuPanel from '../MobileMenuPanel.vue';
import { atstovavimas, grouped, pradzia, rezervacijos } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const tour = vi.hoisted(() => ({ available: false, start: vi.fn() }));
vi.mock('@/Composables/useTourProvider', async () => {
  const { computed } = await import('vue');

  return { useTour: () => ({ hasTour: computed(() => tour.available), startTour: tour.start }) };
});

const mountPanel = (props: Record<string, unknown> = {}) =>
  mount(MobileMenuPanel, {
    props: {
      open: true,
      workspaces: [pradzia, atstovavimas, rezervacijos],
      activeWorkspace: atstovavimas,
      activeSection: atstovavimas.sections[1],
      ...props,
    },
    attachTo: document.body,
    global: { stubs: { Teleport: true } },
  });

afterEach(() => {
  vi.restoreAllMocks();
  document.body.innerHTML = '';
  tour.available = false;
  tour.start.mockClear();
});

describe('MobileMenuPanel', () => {
  it('lists the pages of an entry under it, marks the current one and closes on navigation', async () => {
    const wrapper = mountPanel({
      workspaces: [grouped],
      activeWorkspace: grouped,
      activeSection: grouped.sections[4],
    });
    const links = wrapper.findAll('[data-slot="mobile-menu-section-child"]');

    expect(links.map((link) => link.text())).toEqual([
      'shell.sections.darbotvarkes_klausimai',
      'shell.sections.padaliniu_apzvalga',
      'shell.sections.statistika',
    ]);
    expect(links[2]!.attributes('href')).toBe('/mocked-route/dashboard.atstovavimas.statistika');
    expect(links.map((link) => link.attributes('aria-current'))).toEqual([
      undefined,
      undefined,
      'page',
    ]);
    await links[2]!.trigger('click');

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
  });

  it('renders nothing while closed', () => {
    expect(mountPanel({ open: false }).find('[role="dialog"]').exists()).toBe(false);
  });

  it('is a modal dialog labelled Meniu', () => {
    const dialog = mountPanel().find('[role="dialog"]');

    expect(dialog.attributes('aria-modal')).toBe('true');
    expect(dialog.attributes('aria-label')).toBe('shell.chrome.menu');
  });

  it('opens only the active workspace initially', () => {
    const wrapper = mountPanel();
    const workspaces = wrapper.findAll('[data-slot="mobile-menu-workspace"]');

    expect(workspaces).toHaveLength(3);
    expect(
      workspaces.map((workspace) => workspace.find('button').attributes('aria-expanded')),
    ).toEqual(['false', 'true', 'false']);
    expect(workspaces.map((workspace) => workspace.find('ul').isVisible())).toEqual([
      false,
      true,
      false,
    ]);
    expect(workspaces[1].find('button').attributes('aria-controls')).toBe(
      workspaces[1].find('ul').attributes('id'),
    );
  });

  it('toggles sections and keeps at most one workspace open', async () => {
    const wrapper = mountPanel();
    const workspaces = wrapper.findAll('[data-slot="mobile-menu-workspace"]');

    await workspaces[0].find('button').trigger('click');
    expect(
      wrapper
        .findAll('[data-slot="mobile-menu-workspace"]')
        .map((workspace) => workspace.find('button').attributes('aria-expanded')),
    ).toEqual(['true', 'false', 'false']);
    expect(
      wrapper
        .findAll('[data-slot="mobile-menu-workspace"]')
        .map((workspace) => workspace.find('ul').isVisible()),
    ).toEqual([true, false, false]);

    await workspaces[0].find('button').trigger('click');
    expect(
      wrapper
        .findAll('[data-slot="mobile-menu-workspace"]')
        .map((workspace) => workspace.find('button').attributes('aria-expanded')),
    ).toEqual(['false', 'false', 'false']);
  });

  it('reopens on the active workspace after closing', async () => {
    const wrapper = mountPanel();

    await wrapper.findAll('[data-slot="mobile-menu-workspace"]')[0].find('button').trigger('click');
    await wrapper.setProps({ open: false });
    await wrapper.setProps({ open: true });

    expect(
      wrapper
        .findAll('[data-slot="mobile-menu-workspace"]')
        .map((workspace) => workspace.find('button').attributes('aria-expanded')),
    ).toEqual(['false', 'true', 'false']);
  });

  it('marks the current section', () => {
    const current = mountPanel()
      .findAll('a')
      .find((link) => link.text() === 'shell.sections.posedziai');

    expect(current?.attributes('aria-current')).toBe('page');
  });

  it('closes from the close button', async () => {
    const wrapper = mountPanel();

    await wrapper.find('[aria-label="shell.chrome.close_menu"]').trigger('click');

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
  });

  it('closes on Escape', async () => {
    const wrapper = mountPanel();

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    await flushPromises();

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
  });

  it('ignores Escape while closed', async () => {
    const wrapper = mountPanel({ open: false });

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    await flushPromises();

    expect(wrapper.emitted('update:open')).toBeUndefined();
  });

  it('renders account, appearance, and help controls', () => {
    const wrapper = mountPanel();

    expect(wrapper.text()).toContain('shell.chrome.account');
    expect(wrapper.text()).toContain('shell.account.appearance');
    expect(wrapper.text()).toContain('shell.account.help');
    expect(wrapper.text()).toContain('shell.account.docs');
    expect(wrapper.text()).toContain('shell.account.report_problem');
    expect(wrapper.text()).not.toContain('shell.account.my_requests');
    expect(wrapper.text()).toContain('shell.account.whats_new');
    expect(wrapper.text()).toContain('shell.account.start_fm');
    expect(wrapper.text()).toContain('auth.logout');
    expect(wrapper.text()).toContain('auth.logout_microsoft');
  });

  it.each(['mobile-menu-logout', 'mobile-menu-logout-microsoft'])('marks %s as leaving', (slot) => {
    expect(mountPanel().get(`[data-slot="${slot}"]`).classes()).toContain('text-destructive');
  });

  it('links to Visi skyriai, as the desktop chrome does', () => {
    expect(mountPanel().get('[data-slot="mobile-menu-all-sections"]').attributes('href')).toBe(
      '/mocked-route/administration',
    );
  });

  it('starts on the close button and hands focus back when it closes', async () => {
    const trigger = document.createElement('button');
    document.body.append(trigger);
    trigger.focus();
    const wrapper = mountPanel();
    await flushPromises();
    expect(document.activeElement?.getAttribute('aria-label')).toBe('shell.chrome.close_menu');

    await wrapper.setProps({ open: false });
    await new Promise((resolve) => setTimeout(resolve));
    expect(document.activeElement).toBe(trigger);
  });

  it('closes itself before opening the accessibility settings', async () => {
    const wrapper = mountPanel();

    await wrapper.get('[data-slot="mobile-menu-accessibility"]').trigger('click');
    await flushPromises();

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
    expect(wrapper.findComponent(Dialog).props('open')).toBe(true);
  });

  it('offers the page tour only when the page has one', () => {
    expect(mountPanel().find('[data-slot="mobile-menu-tour"]').exists()).toBe(false);

    tour.available = true;
    expect(mountPanel().find('[data-slot="mobile-menu-tour"]').exists()).toBe(true);
  });

  it('closes itself before starting the tour', async () => {
    tour.available = true;
    const wrapper = mountPanel();

    await wrapper.get('[data-slot="mobile-menu-tour"]').trigger('click');
    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);

    await flushPromises();
    expect(tour.start).toHaveBeenCalledOnce();
  });

  it('offers the way back while impersonating', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { user: { name: 'Ona' }, impersonating: { impersonator_name: 'Admin' } },
      }),
    );

    expect(mountPanel().find('[data-slot="mobile-menu-impersonation-stop"]').exists()).toBe(true);
  });

  it('closes itself before opening the impersonation dialog', async () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { env: 'local' },
        auth: { user: { name: 'Admin', isSuperAdmin: true }, impersonating: null },
      }),
    );
    const { pickerOpen } = useImpersonation();
    const wrapper = mountPanel();

    await wrapper.get('[data-slot="mobile-menu-impersonate"]').trigger('click');
    await flushPromises();

    expect(wrapper.emitted('update:open')?.at(-1)).toEqual([false]);
    expect(pickerOpen.value).toBe(true);
    pickerOpen.value = false;
  });
});
