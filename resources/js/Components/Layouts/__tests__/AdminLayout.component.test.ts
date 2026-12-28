import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { loadPaletteResults } from '@/Components/CommandPalette/loadPaletteResults';
import { createMockPage } from '@/tests/helpers/createMockPage';

import AdminLayout from '../AdminLayout.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
// `virtual:pwa-register` only exists inside a Vite build.
vi.mock('@/Composables/usePWA', () => ({ usePWA: () => ({ isPWA: false, setAppBadge: vi.fn() }) }));

vi.mock('@/Components/CommandPalette/loadPaletteResults', () => ({
  loadPaletteResults: vi.fn().mockResolvedValue({}),
}));

// The layout's visit tracker calls `route().current()`, which the shared Ziggy mock lacks.
beforeEach(() => {
  vi.stubGlobal('route', () => ({ current: () => 'dashboard', params: {} }));
});

const stub = (name: string) =>
  defineComponent({
    name,
    setup:
      (_, { slots }) =>
      () =>
        h('div', { 'data-stub': name }, slots.default?.()),
  });
const keyboardShortcutsStub = defineComponent({
  name: 'KeyboardShortcutsDialog',
  props: { open: Boolean },
  template: '<div data-stub="KeyboardShortcutsDialog" :data-open="open" />',
});
const mountedLayouts: ReturnType<typeof mount>[] = [];

const mountLayout = () => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      auth: { user: { id: 1, name: 'Test', ui_preferences: {} } },
    }),
  );

  const wrapper = mount(AdminLayout, {
    slots: { default: '<p data-testid="page">Page content</p>' },
    global: {
      stubs: {
        Head: true,
        AdminShell: stub('AdminShell'),
        ActionWindow: true,
        AdminCommandPalette: true,
        KeyboardShortcutsDialog: keyboardShortcutsStub,
        Toaster: true,
        InstallBanner: true,
        UpdateBanner: true,
      },
    },
  });

  mountedLayouts.push(wrapper);

  return wrapper;
};

afterEach(() => {
  mountedLayouts.splice(0).forEach((wrapper) => wrapper.unmount());
});

describe('AdminLayout', () => {
  it('puts the page inside the shell', () => {
    const wrapper = mountLayout();

    expect(wrapper.find('[data-stub="AdminShell"] [data-testid="page"]').exists()).toBe(true);
  });

  it('keeps the shared overlays outside the shell and mounts the palette on demand', async () => {
    const wrapper = mountLayout();

    for (const overlay of ['action-window-stub', 'toaster-stub']) {
      expect(wrapper.find(overlay).exists()).toBe(true);
    }
    expect(wrapper.find('admin-command-palette-stub').exists()).toBe(false);
    window.dispatchEvent(
      new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, cancelable: true }),
    );
    await wrapper.vm.$nextTick();
    expect(wrapper.find('admin-command-palette-stub').exists()).toBe(true);
    expect(wrapper.find('[data-stub="AdminShell"] admin-command-palette-stub').exists()).toBe(
      false,
    );
  });

  it('loads the palette results ahead of the first open', () => {
    vi.useFakeTimers();
    mountLayout();
    vi.advanceTimersByTime(3000);
    vi.useRealTimers();

    expect(loadPaletteResults).toHaveBeenCalled();
  });

  it('opens the shared keyboard shortcuts dialog with ?', async () => {
    const wrapper = mountLayout();

    window.dispatchEvent(new KeyboardEvent('keydown', { key: '?', cancelable: true }));
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-stub="KeyboardShortcutsDialog"]').attributes('data-open')).toBe(
      'true',
    );
  });

  it('focuses the active collection search with /', () => {
    const wrapper = mountLayout();
    const search = document.createElement('input');
    const focus = vi.spyOn(search, 'focus');
    search.setAttribute('data-admin-collection-search', '');
    document.body.append(search);

    window.dispatchEvent(new KeyboardEvent('keydown', { key: '/', cancelable: true }));

    expect(focus).toHaveBeenCalledOnce();
    search.remove();
    wrapper.unmount();
  });
});
