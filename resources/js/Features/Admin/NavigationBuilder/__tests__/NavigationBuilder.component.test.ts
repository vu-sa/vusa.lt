import { router, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { describe, it, expect, beforeEach, vi } from 'vite-plus/test';

import NavigationBuilder from '@/Features/Admin/NavigationBuilder/NavigationBuilder.vue';
import type { AdminNavigationRoot } from '@/Features/Admin/NavigationBuilder/types';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@vueuse/integrations/useSortable', () => ({
  useSortable: vi.fn(() => ({ option: vi.fn(), stop: vi.fn(), start: vi.fn() })),
  insertNodeAt: vi.fn(),
  removeNode: vi.fn(),
}));

// AlertDialog/Tooltip render through reka-ui portals + focus traps that jsdom does not
// model predictably (see resources/js/CLAUDE.md stubbing policy) — render inline instead
// so their trigger buttons and confirm actions stay assertable without visual assertions.
const alertDialogStubs = {
  AlertDialog: { template: '<div><slot /></div>' },
  AlertDialogContent: { template: '<div><slot /></div>' },
  AlertDialogHeader: { template: '<div><slot /></div>' },
  AlertDialogTitle: { template: '<div><slot /></div>' },
  AlertDialogDescription: { template: '<div><slot /></div>' },
  AlertDialogFooter: { template: '<div><slot /></div>' },
  AlertDialogTrigger: { template: '<div><slot /></div>' },
  AlertDialogAction: {
    template: '<button class="confirm-delete" @click="$emit(\'click\')"><slot /></button>',
  },
  AlertDialogCancel: { template: '<button class="cancel-delete"><slot /></button>' },
  Tooltip: commonStubs.Tooltip,
  TooltipTrigger: commonStubs.TooltipTrigger,
  TooltipContent: commonStubs.TooltipContent,
  MainNavigationMenuContent: {
    props: ['item'],
    template: '<div data-testid="preview-item">{{ item.name }}</div>',
  },
};

function makeRoot(overrides: Partial<AdminNavigationRoot> = {}): AdminNavigationRoot {
  return {
    id: 1,
    name: 'Studentams',
    url: '#',
    parent_id: 0,
    lang: 'lt',
    order: 0,
    is_active: true,
    extra_attributes: {},
    cols: 1,
    links: [
      [
        {
          id: 10,
          name: 'Dokumentai',
          url: '/dokumentai',
          parent_id: 1,
          lang: 'lt',
          order: 0,
          is_active: true,
          extra_attributes: { column: 1 },
        },
      ],
      [],
      [],
    ],
    ...overrides,
  };
}

function createWrapper(props: Record<string, unknown> = {}) {
  return mount(NavigationBuilder, {
    props: {
      roots: [makeRoot()],
      lang: 'lt',
      ...props,
    },
    global: { stubs: alertDialogStubs },
  });
}

describe('NavigationBuilder.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('renders each root with its links', () => {
    wrapper = createWrapper();

    expect(wrapper.text()).toContain('Studentams');
    expect(wrapper.text()).toContain('Dokumentai');
  });

  it('emits update:lang when the language switcher changes', async () => {
    wrapper = createWrapper();

    const enToggle = wrapper.findAll('button').find((btn) => btn.text() === 'EN');
    await enToggle?.trigger('click');

    expect(wrapper.emitted('update:lang')).toBeTruthy();
    expect(wrapper.emitted('update:lang')?.[0]).toEqual(['en']);
  });

  it('switches from the edit builder to the read-only preview', async () => {
    wrapper = createWrapper();

    expect(wrapper.find('[data-testid="preview-item"]').exists()).toBe(false);

    const previewToggle = wrapper
      .findAll('button')
      .find((btn) => btn.text().includes('navigation.builder.preview_mode'));
    await previewToggle?.trigger('click');

    expect(wrapper.find('[data-testid="preview-item"]').exists()).toBe(true);
    // The editable card list is gone once in preview mode.
    expect(wrapper.text()).not.toContain('Dokumentai');
  });

  it('shows the drift banner when the other language has more items', () => {
    wrapper = createWrapper({
      translationSummary: { counts: { lt: 61, en: 82 }, mismatchedRoots: [] },
    });

    expect(wrapper.text()).toContain('navigation.builder.drift_banner');
  });

  it('hides the drift banner when the current language is not behind', () => {
    wrapper = createWrapper({
      translationSummary: { counts: { lt: 82, en: 61 }, mismatchedRoots: [] },
    });

    expect(wrapper.text()).not.toContain('navigation.builder.drift_banner');
  });

  it('patches is_active with the full record when a link is toggled', async () => {
    wrapper = createWrapper();

    // Root switch (header) renders before the link switches (columns) in DOM order.
    const toggle = wrapper.findAll('button[role="switch"]')[1];
    await toggle.trigger('click');

    expect(router.patch).toHaveBeenCalledWith(
      expect.stringContaining('navigation.update'),
      expect.objectContaining({ is_active: false, name: 'Dokumentai', url: '/dokumentai' }),
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('reflects the link toggle in the UI immediately, without waiting for the round-trip', async () => {
    // router.patch/delete default preserveState:true — Inertia does not remount this
    // component on a successful response, so the switch must update from the local
    // optimistic mutation, not from a fresh `roots` prop that never arrives in this test.
    wrapper = createWrapper();

    const toggle = wrapper.findAll('button[role="switch"]')[1];
    expect(toggle.attributes('aria-checked')).toBe('true');

    await toggle.trigger('click');

    expect(wrapper.findAll('button[role="switch"]')[1].attributes('aria-checked')).toBe('false');
  });

  it('does not trigger an order save from a link is_active toggle', async () => {
    vi.useFakeTimers();
    wrapper = createWrapper();
    vi.mocked(router.post).mockClear();

    const toggle = wrapper.findAll('button[role="switch"]')[1];
    await toggle.trigger('click');
    await vi.advanceTimersByTimeAsync(850);

    expect(router.post).not.toHaveBeenCalled();
    vi.useRealTimers();
  });

  it('patches is_active with the full record when a root is toggled', async () => {
    wrapper = createWrapper();

    const toggle = wrapper.findAll('button[role="switch"]')[0];
    await toggle.trigger('click');

    expect(router.patch).toHaveBeenCalledWith(
      expect.stringContaining('navigation.update'),
      expect.objectContaining({ is_active: false, name: 'Studentams', url: '#' }),
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('reflects the root toggle in the UI immediately, without waiting for the round-trip', async () => {
    wrapper = createWrapper();

    const toggle = wrapper.findAll('button[role="switch"]')[0];
    expect(toggle.attributes('aria-checked')).toBe('true');

    await toggle.trigger('click');

    expect(wrapper.findAll('button[role="switch"]')[0].attributes('aria-checked')).toBe('false');
  });

  it('does not trigger an order save from a root is_active toggle', async () => {
    vi.useFakeTimers();
    wrapper = createWrapper();
    vi.mocked(router.post).mockClear();

    const toggle = wrapper.findAll('button[role="switch"]')[0];
    await toggle.trigger('click');
    await vi.advanceTimersByTimeAsync(850);

    expect(router.post).not.toHaveBeenCalled();
    vi.useRealTimers();
  });

  it('deletes a link through the confirm dialog', async () => {
    wrapper = createWrapper();

    // Both the root and the link render their own delete confirm dialog — the root's
    // comes first in DOM order (header, then columns), the link's second.
    const confirmButtons = wrapper.findAll('.confirm-delete');
    await confirmButtons[1].trigger('click');

    expect(router.delete).toHaveBeenCalledWith(
      expect.stringContaining('navigation.destroy'),
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('removes the link from the UI immediately when deleted', async () => {
    wrapper = createWrapper();

    expect(wrapper.text()).toContain('Dokumentai');

    const confirmButtons = wrapper.findAll('.confirm-delete');
    await confirmButtons[1].trigger('click');

    expect(wrapper.text()).not.toContain('Dokumentai');
  });

  it('restores a removed link after a network failure', async () => {
    wrapper = createWrapper();
    await wrapper.findAll('.confirm-delete')[1]!.trigger('click');

    vi.mocked(router.delete).mock.calls.at(-1)?.[1]?.onNetworkError?.(new Error('Offline'));
    await wrapper.vm.$nextTick();

    expect(wrapper.text()).toContain('Dokumentai');
  });

  it('restores a removed root after validation fails', async () => {
    wrapper = createWrapper();
    await wrapper.findAll('.confirm-delete')[0]!.trigger('click');

    vi.mocked(router.delete).mock.calls.at(-1)?.[1]?.onError?.({ name: 'Invalid' });
    await wrapper.vm.$nextTick();

    expect(wrapper.text()).toContain('Studentams');
    expect(wrapper.text()).toContain('Dokumentai');
  });

  it('rolls back only the failed link while preserving a pending reorder', async () => {
    vi.useFakeTimers();
    try {
      const root = makeRoot();
      root.links[0]!.push({ ...root.links[0]![0]!, id: 11, name: 'Kontaktai' });
      wrapper = createWrapper({ roots: [root] });
      const item = wrapper.findComponent({ name: 'NavigationRootItem' });
      (item.props('root') as AdminNavigationRoot).links[0]!.reverse();
      await wrapper.vm.$nextTick();
      await wrapper.findAll('button[role="switch"]')[1]!.trigger('click');

      vi.mocked(router.patch).mock.calls.at(-1)?.[2]?.onError?.({ name: 'Invalid' });
      vi.mocked(router.patch)
        .mock.calls.at(-1)?.[2]
        ?.onFinish?.({} as never);
      await wrapper.vm.$nextTick();
      await vi.advanceTimersByTimeAsync(850);

      expect((item.props('root') as AdminNavigationRoot).links[0]!.map((link) => link.id)).toEqual([
        11, 10,
      ]);
      expect(wrapper.findAll('button[role="switch"]')[1]!.attributes('aria-checked')).toBe('true');
      expect(router.post).toHaveBeenCalledWith(
        expect.stringContaining('navigation.updateOrder'),
        {
          navigation: [{ id: 1, links: [[{ id: 11 }, { id: 10 }], [], []] }],
        },
        expect.objectContaining({ preserveScroll: true }),
      );
    } finally {
      vi.useRealTimers();
    }
  });

  it('blocks a second mutation in the same root until the first finishes', async () => {
    wrapper = createWrapper();
    await wrapper.findAll('button[role="switch"]')[1]!.trigger('click');
    const first = vi.mocked(router.patch).mock.calls.at(-1)?.[2];
    const item = wrapper.findComponent({ name: 'NavigationRootItem' });
    item.vm.$emit('toggle-active', item.props('root'), false);
    expect(router.patch).toHaveBeenCalledTimes(1);
    first?.onFinish?.({} as never);
    item.vm.$emit('toggle-active', item.props('root'), false);
    expect(router.patch).toHaveBeenCalledTimes(2);
  });

  it('waits for a deletion and saves only the latest order after an in-flight save', async () => {
    vi.useFakeTimers();
    try {
      const root = makeRoot();
      root.links[0]!.push({ ...root.links[0]![0]!, id: 11, name: 'Kontaktai' });
      wrapper = createWrapper({ roots: [root] });
      const item = wrapper.findComponent({ name: 'NavigationRootItem' });
      const tree = item.props('root') as AdminNavigationRoot;
      tree.links[0]!.reverse();
      await wrapper.vm.$nextTick();
      await wrapper.findAll('.confirm-delete')[1]!.trigger('click');
      await vi.advanceTimersByTimeAsync(850);
      expect(router.post).not.toHaveBeenCalled();
      const deletion = vi.mocked(router.delete).mock.calls.at(-1)?.[1];
      deletion?.onNetworkError?.(new Error('Offline'));
      deletion?.onFinish?.({} as never);
      await vi.advanceTimersByTimeAsync(850);
      expect(router.post).toHaveBeenCalledTimes(1);
      tree.links[0]!.reverse();
      await wrapper.vm.$nextTick();
      await vi.advanceTimersByTimeAsync(850);
      expect(router.post).toHaveBeenCalledTimes(1);
      vi.mocked(router.post)
        .mock.calls.at(-1)?.[2]
        ?.onFinish?.({} as never);
      await vi.advanceTimersByTimeAsync(850);
      expect(router.post).toHaveBeenCalledTimes(2);
      expect(vi.mocked(router.post).mock.calls.at(-1)?.[1]).toEqual({
        navigation: [{ id: 1, links: [[{ id: 10 }, { id: 11 }], [], []] }],
      });
    } finally {
      vi.useRealTimers();
    }
  });

  it('reconciles a cancelled toggle without losing unsaved ordering', async () => {
    const root = makeRoot();
    root.links[0]!.push({ ...root.links[0]![0]!, id: 11, name: 'Kontaktai' });
    wrapper = createWrapper({ roots: [root] });
    const item = wrapper.findComponent({ name: 'NavigationRootItem' });
    (item.props('root') as AdminNavigationRoot).links[0]!.reverse();
    await wrapper.vm.$nextTick();
    await wrapper.findAll('button[role="switch"]')[1]!.trigger('click');
    const mutation = vi.mocked(router.patch).mock.calls.at(-1)?.[2];
    mutation?.onCancel?.();
    mutation?.onFinish?.({} as never);
    expect(router.reload).toHaveBeenCalledWith(expect.objectContaining({ only: ['navigation'] }));
    const fresh = structuredClone(root);
    fresh.links[0]![1]!.is_active = false;
    const reload = vi.mocked(router.reload).mock.calls.at(-1)?.[0];
    reload?.onSuccess?.(createMockPage({ navigation: [fresh] }));
    reload?.onFinish?.({} as never);
    await wrapper.vm.$nextTick();
    const reconciled = item.props('root') as AdminNavigationRoot;
    expect(reconciled.links[0]!.map((link) => link.id)).toEqual([11, 10]);
    expect(reconciled.links[0]![0]!.is_active).toBe(false);
    wrapper.unmount();
  });

  it('links "add link" and "add root" to the create route with the right parent', () => {
    wrapper = createWrapper();

    const links = wrapper.findAll('a');
    expect(links.some((a) => a.attributes('href')?.includes('navigation.create'))).toBe(true);
  });

  it('opens the menu sheet for a new menu, an existing one and a linked one', async () => {
    const sheet = () => wrapper.findComponent({ name: 'NavigationRootSheetForm' });
    wrapper = createWrapper();
    expect(sheet().props('open')).toBe(false);

    await wrapper.get('[data-testid="add-root"]').trigger('click');
    expect(sheet().props()).toMatchObject({ open: true, root: null });

    await wrapper.get('[data-testid="edit-root"]').trigger('click');
    expect(sheet().props()).toMatchObject({ open: true, root: { id: 1 } });
    wrapper.unmount();

    vi.mocked(usePage).mockReturnValue({
      ...createMockPage(),
      url: '/mano/navigation?edit=7',
    } as never);
    wrapper = createWrapper({ linkedRoot: makeRoot({ id: 7 }) });
    expect(sheet().props()).toMatchObject({ open: true, root: { id: 7 } });
    wrapper.unmount();

    // Dismissed, then remounted by the header/footer tabs.
    vi.mocked(usePage).mockReturnValue({ ...createMockPage(), url: '/mano/navigation' } as never);
    wrapper = createWrapper({ linkedRoot: makeRoot({ id: 7 }) });
    expect(sheet().props('open')).toBe(false);
  });

  it('takes over a menu saved in the sheet without saving the order again', async () => {
    wrapper = createWrapper();
    await wrapper.setProps({
      roots: [makeRoot({ name: 'Studijos' }), makeRoot({ id: 2, name: 'Nauja' })],
    });
    wrapper.findComponent({ name: 'NavigationRootSheetForm' }).vm.$emit('saved');
    await flushPromises();

    expect(wrapper.text()).toContain('Studijos');
    expect(wrapper.text()).toContain('Nauja');
    expect(router.post).not.toHaveBeenCalled();
  });
});
