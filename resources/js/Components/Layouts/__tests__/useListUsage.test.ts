import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, defineComponent, nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';

import type { CollectionViewMode } from '@/Composables/useCollectionView';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { useListUsage } from '../useListUsage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }));

function mountUsage(
  options: {
    collection?: string;
    initialView?: CollectionViewMode;
    isAtLeastMd?: boolean;
    disabled?: boolean;
  } = {},
) {
  const chosen = ref<CollectionViewMode>(options.initialView ?? 'table');
  const isAtLeastMd = ref(options.isAtLeastMd ?? true);
  const disabled = ref(options.disabled ?? false);
  const view = computed<CollectionViewMode>(() => (isAtLeastMd.value ? chosen.value : 'rows'));

  let api!: ReturnType<typeof useListUsage>;

  const Host = defineComponent({
    setup() {
      api = useListUsage({
        collection: options.collection ?? 'meetings',
        view,
        disabled,
      });

      return () => null;
    },
  });

  const wrapper = mount(Host);

  return {
    wrapper,
    chosen,
    isAtLeastMd,
    disabled,
    view,
    setView: (next: CollectionViewMode) =>
      api.onUserViewChange(() => {
        chosen.value = next;
      }),
  };
}

function postedBodies(): Array<{ list: string; view: string }> {
  return vi.mocked(global.fetch).mock.calls.map(([, init]) => JSON.parse(String(init?.body)));
}

beforeEach(() => {
  vi.mocked(usePage).mockReturnValue(createMockPage());
  vi.mocked(toast.error).mockClear();
  vi.mocked(global.fetch)
    .mockReset()
    .mockResolvedValue({
      ok: true,
      status: 204,
      headers: new Headers(),
      json: vi.fn().mockResolvedValue(null),
      text: vi.fn().mockResolvedValue(''),
    } as unknown as Response);
});

afterEach(() => {
  vi.restoreAllMocks();
});

describe('useListUsage', () => {
  it('reports the shown view once on mount with keepalive', () => {
    const { wrapper } = mountUsage({ collection: 'meetings', initialView: 'rows' });

    expect(global.fetch).toHaveBeenCalledTimes(1);
    const [url, init] = vi.mocked(global.fetch).mock.calls[0]!;
    expect(url).toBe('/mocked-route/api.v1.admin.listMetrics.store');
    expect(init).toMatchObject({
      method: 'POST',
      keepalive: true,
      body: JSON.stringify({ list: 'meetings', view: 'rows' }),
    });
    wrapper.unmount();
  });

  it('reports again when the user changes the shown view, and ignores no-op clicks', () => {
    const { wrapper, setView } = mountUsage({ collection: 'pages', initialView: 'table' });

    setView('table');
    expect(postedBodies()).toEqual([{ list: 'pages', view: 'table' }]);

    setView('preview');
    expect(postedBodies()).toEqual([
      { list: 'pages', view: 'table' },
      { list: 'pages', view: 'preview' },
    ]);
    wrapper.unmount();
  });

  it('stays silent when a viewport resize changes table to rows and back', async () => {
    const { wrapper, isAtLeastMd, view, setView } = mountUsage({
      collection: 'meetings',
      initialView: 'table',
    });

    expect(view.value).toBe('table');
    expect(global.fetch).toHaveBeenCalledTimes(1);

    isAtLeastMd.value = false;
    await nextTick();
    expect(view.value).toBe('rows');
    expect(global.fetch).toHaveBeenCalledTimes(1);

    // Selecting a view unavailable at phone width leaves the shown view at rows.
    setView('preview');
    expect(view.value).toBe('rows');
    expect(global.fetch).toHaveBeenCalledTimes(1);

    isAtLeastMd.value = true;
    await nextTick();
    expect(view.value).toBe('preview');
    expect(global.fetch).toHaveBeenCalledTimes(1);
    wrapper.unmount();
  });

  it('does not send while impersonating', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { impersonating: { impersonator_name: 'Admin' } },
      }),
    );

    const { wrapper, setView } = mountUsage({ collection: 'meetings', initialView: 'rows' });
    setView('table');

    expect(global.fetch).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('does not send on trash view', () => {
    const { wrapper, setView } = mountUsage({
      collection: 'meetings',
      initialView: 'rows',
      disabled: true,
    });
    setView('table');

    expect(global.fetch).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('stays silent on network or server errors', async () => {
    const consoleError = vi.spyOn(console, 'error').mockImplementation(() => {});
    vi.mocked(global.fetch).mockRejectedValueOnce(new Error('Offline'));

    const { wrapper, setView } = mountUsage({ collection: 'meetings', initialView: 'rows' });
    await flushPromises();

    vi.mocked(global.fetch).mockResolvedValueOnce({
      ok: false,
      status: 500,
      headers: new Headers(),
      json: vi.fn().mockResolvedValue({ message: 'Server error' }),
      text: vi.fn().mockResolvedValue(''),
    } as unknown as Response);

    setView('table');
    await flushPromises();

    expect(toast.error).not.toHaveBeenCalled();
    expect(consoleError).not.toHaveBeenCalled();
    wrapper.unmount();
  });
});
