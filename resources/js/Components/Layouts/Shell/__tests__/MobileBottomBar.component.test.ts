import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { createMockPage } from '@/tests/helpers/createMockPage';

import MobileBottomBar from '../MobileBottomBar.vue';
import { atstovavimas, pradzia } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const withUnread = (count: number) =>
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      auth: { user: { unreadNotificationsCount: count } },
    }) as ReturnType<typeof usePage>,
  );

beforeEach(() => withUnread(0));

const mountBar = (props: Record<string, unknown> = {}) =>
  mount(MobileBottomBar, {
    props: {
      activeWorkspace: pradzia,
      activeSection: pradzia.sections[0],
      canCreate: true,
      ...props,
    },
  });

const tabs = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('a, button').map((node) => node.text());

const lit = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('[data-active]').map((tab) => tab.attributes('data-active') === 'true');

describe('MobileBottomBar', () => {
  it('shows Pradžia, Užduotys, actions, Pranešimai and Meniu', () => {
    const wrapper = mountBar();

    expect(tabs(wrapper)).toEqual([
      'shell.workspaces.pradzia.title',
      'shell.sections.uzduotys',
      '', // the icon-only action button
      'shell.sections.pranesimai',
      'shell.chrome.menu',
    ]);
    expect(wrapper.find('[aria-label="common.actions"]').attributes('aria-haspopup')).toBe(
      'dialog',
    );
    expect(
      wrapper.find('[aria-label="common.actions"] svg.lucide-mouse-pointer-click').exists(),
    ).toBe(true);
  });

  it('stays out of the page cross-fade so a tapped tab animates once', () => {
    expect(mountBar().find('[data-slot="mobile-bottom-bar"]').classes()).toContain(
      '[view-transition-name:admin-bottom-bar]',
    );
  });

  it('hides the create button when the user has nothing to create', () => {
    expect(mountBar({ canCreate: false }).find('[aria-label="common.actions"]').exists()).toBe(
      false,
    );
  });

  it('lights exactly the Pradžia tab the user is on', () => {
    expect(lit(mountBar({ activeSection: pradzia.sections[0] }))).toEqual([
      true,
      false,
      false,
      false,
    ]);
    expect(lit(mountBar({ activeSection: pradzia.sections[1] }))).toEqual([
      false,
      true,
      false,
      false,
    ]);
    expect(lit(mountBar({ activeSection: pradzia.sections[2] }))).toEqual([
      true,
      false,
      false,
      false,
    ]);
  });

  it('announces the lit tab as the current page', () => {
    const links = mountBar({ activeSection: pradzia.sections[1] }).findAll('a');

    expect(links.map((link) => link.attributes('aria-current'))).toEqual([
      undefined,
      'page',
      undefined,
    ]);
  });

  it('lights Pranešimai on the notifications page, which has no section tab', () => {
    vi.spyOn(route(), 'current').mockImplementation(
      ((pattern?: string) => pattern === 'notifications.*') as never,
    );

    expect(lit(mountBar({ activeSection: undefined }))).toEqual([false, false, true, false]);
    vi.restoreAllMocks();
  });

  it('lights Meniu while the user is in another workspace', () => {
    const wrapper = mountBar({
      activeWorkspace: atstovavimas,
      activeSection: atstovavimas.sections[1],
    });

    expect(lit(wrapper)).toEqual([false, false, false, true]);
  });

  it('lights a tapped tab before its visit finishes, then follows the route again', async () => {
    const wrapper = mountBar({
      activeWorkspace: atstovavimas,
      activeSection: atstovavimas.sections[1],
    });
    const tasksLink = wrapper.findAllComponents({ name: 'InertiaLink' })[1]!;

    tasksLink.vm.$emit('start');
    await wrapper.vm.$nextTick();
    expect(lit(wrapper)).toEqual([false, true, false, false]);

    // Handles both cancelled/errored visits and same-URL redirects (e.g. 302 back() on 403).
    tasksLink.vm.$emit('finish');
    await wrapper.vm.$nextTick();
    expect(lit(wrapper)).toEqual([false, false, false, true]);
  });

  it('keeps a newer tapped tab lit when an earlier tab visit finishes', async () => {
    const wrapper = mountBar({
      activeWorkspace: atstovavimas,
      activeSection: atstovavimas.sections[1],
    });
    const links = wrapper.findAllComponents({ name: 'InertiaLink' });

    links[1]!.vm.$emit('start');
    links[2]!.vm.$emit('start');
    links[1]!.vm.$emit('finish');
    await wrapper.vm.$nextTick();

    expect(lit(wrapper)).toEqual([false, false, true, false]);
  });

  it('counts unread notifications on the Pranešimai tab', () => {
    expect(mountBar().find('[data-slot="notification-count"]').exists()).toBe(false);

    withUnread(12);
    expect(mountBar().find('[data-slot="notification-count"]').text()).toContain('9+');
  });

  it('counts from the server total, since the shared list is capped', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { user: { unreadNotifications: [], unreadNotificationsCount: 3 } },
      }) as ReturnType<typeof usePage>,
    );

    expect(mountBar().find('[data-slot="notification-count"]').text()).toContain('3');
  });

  it('prefetches each navigation destination with a short fresh and stale cache window', () => {
    const wrapper = mountBar();

    for (const link of wrapper.findAllComponents({ name: 'InertiaLink' })) {
      expect(link.props('prefetch')).toBe(true);
      expect(link.props('cacheFor')).toEqual(['15s', '1m']);
    }
  });

  it('emits create and menu', async () => {
    const wrapper = mountBar();

    await wrapper.find('[aria-label="common.actions"]').trigger('click');
    await wrapper.findAll('button').at(-1)?.trigger('click');

    expect(wrapper.emitted('create')).toHaveLength(1);
    expect(wrapper.emitted('menu')).toHaveLength(1);
  });

  it('reflects the open menu on the Meniu tab for assistive tech', () => {
    expect(mountBar({ menuOpen: true }).findAll('button').at(-1)?.attributes('aria-expanded')).toBe(
      'true',
    );
  });
});
