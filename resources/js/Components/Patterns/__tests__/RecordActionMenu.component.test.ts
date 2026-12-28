import { Link } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import RecordActionMenu from '../RecordActionMenu.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const render = (extra = {}) =>
  mount(RecordActionMenu, {
    props: {
      actions: [
        { key: 'delete', label: 'Ištrinti', destructive: true },
        { key: 'edit', label: 'Redaguoti', href: '/mano/items/1/edit' },
        { key: 'copy', label: 'Kopijuoti' },
        { key: 'public', label: 'Viešai', href: 'https://vusa.lt', external: true },
        { key: 'busy', label: 'Palauk', loading: true },
      ],
      ...extra,
    },
    global: {
      stubs: {
        ...commonStubs,
        Sheet: { template: '<div><slot /></div>' },
        SheetTrigger: { template: '<div><slot /></div>' },
        SheetContent: { template: '<div data-testid="sheet-content"><slot /></div>' },
      },
    },
  });

describe('RecordActionMenu', () => {
  it.each(['dropdown-menu-content', 'sheet-content'])(
    'orders groups and sets only the dangerous ones apart in %s',
    async (surface) => {
      const actions: AdminRecordAction[] = [
        { key: 'drop', label: 'Delete', role: 'delete' },
        { key: 'detach', label: 'Detach', destructive: true },
        { key: 'follow', label: 'Follow', group: 'personal' },
        { key: 'report', label: 'Report' },
        { key: 'history', label: 'History', group: 'view' },
        { key: 'open', label: 'Open', role: 'open' },
        { key: 'restore', label: 'Restore', group: 'work' },
        { key: 'edit', label: 'Edit', role: 'edit' },
        { key: 'forceDelete:1', label: 'Purge', destructive: true },
        { key: 'delete', label: 'Delete by key', destructive: true },
      ];
      const wrapper = render({ actions });
      const readOrder = () =>
        wrapper
          .get(`[data-testid="${surface}"]`)
          .findAll('[data-action], hr, [role="separator"]')
          .map((item) => item.attributes('data-action') ?? '|');

      expect(readOrder()).toEqual([
        'open',
        'edit',
        'report',
        'restore',
        'history',
        'follow',
        '|',
        'detach',
        'drop',
        'forceDelete:1',
        'delete',
      ]);

      await wrapper.setProps({ actions: [actions[0]!, actions[7]!] });
      expect(readOrder()).toEqual(['edit', '|', 'drop']);
      wrapper.unmount();
    },
  );

  it('renders internal links with Link and external links with a new tab', () => {
    const wrapper = render();
    expect(wrapper.findComponent(Link).props('href')).toBe('/mano/items/1/edit');
    const external = wrapper.get('a[href="https://vusa.lt"]');
    expect(external.attributes('target')).toBe('_blank');
    expect(external.attributes('rel')).toContain('noopener');
  });

  it('keeps same-origin non-Inertia links in the current tab', () => {
    const wrapper = render({
      actions: [{ key: 'answer', label: 'Atsakyti', href: '/atsakymas/1', plain: true }],
    });
    expect(wrapper.findComponent(Link).exists()).toBe(false);
    expect(wrapper.get('a').attributes('target')).toBeUndefined();
  });

  it.each(['disabled', 'loading'] as const)('blocks a %s menu link', async (flag) => {
    const wrapper = render({
      actions: [
        { key: 'answer', label: 'Atsakyti', href: '/atsakymas/1', plain: true, [flag]: true },
      ],
    });
    const menu = wrapper.get('[data-testid="dropdown-menu-content"]');
    expect(menu.get('[data-action="answer"]').classes()).toEqual(
      expect.arrayContaining(['pointer-events-none', 'opacity-50']),
    );
    const link = menu.get('a');
    expect(link.attributes('aria-disabled')).toBe('true');
    expect(link.attributes('tabindex')).toBe('-1');
    await link.trigger('click');
    expect(wrapper.emitted('navigate')).toBeUndefined();
  });

  it('copies the supplied absolute URL and does not dispatch a row mutation', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined);
    const previous = Object.getOwnPropertyDescriptor(navigator, 'clipboard');
    Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText } });

    try {
      const url = 'https://www.vusa.lt/mano/posediai/1';
      const wrapper = render({
        actions: [{ key: 'copy', label: 'Kopijuoti', group: 'view', clipboard: { text: url } }],
      });
      await wrapper
        .get('[data-testid="dropdown-menu-content"] [data-action="copy"]')
        .trigger('click');
      await flushPromises();

      expect(writeText).toHaveBeenCalledWith(url);
      expect(wrapper.emitted('select')).toBeUndefined();
      wrapper.unmount();
    } finally {
      if (previous) Object.defineProperty(navigator, 'clipboard', previous);
      else Reflect.deleteProperty(navigator, 'clipboard');
    }
  });

  it('emits command keys and keeps loading commands disabled', async () => {
    const wrapper = render();
    const menu = wrapper.get('[data-testid="dropdown-menu-content"]');
    await menu
      .findAll('button')
      .find((button) => button.text() === 'Kopijuoti')!
      .trigger('click');
    expect(wrapper.emitted('select')).toEqual([['copy']]);
    expect(
      menu
        .findAll('button')
        .find((button) => button.text() === 'Palauk')!
        .attributes('disabled'),
    ).toBeDefined();
  });
});
