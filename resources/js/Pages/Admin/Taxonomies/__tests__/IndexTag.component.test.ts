import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import { createMockPage } from '@/tests/helpers/createMockPage';

import IndexTag from '../IndexTag.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({ hasCollectionAction: () => false }),
}));

const tag = {
  id: 'tag-1',
  name: { lt: 'Žyma', en: 'Tag' },
  description: { lt: '', en: '' },
  alias: 'zyma',
  is_topic: false,
  created_at: '2026-01-10 10:00:00',
  updated_at: '2026-01-10 10:00:00',
  deleted_at: null,
};

function mountPage() {
  return mount(IndexTag, {
    props: {
      abilities: { update: true, delete: true },
      deletedCount: 0,
      tags: [tag],
    } as never,
    global: {
      stubs: {
        CollectionPage: { name: 'CollectionPage', props: ['source'], template: '<div />' },
        TagSheetForm: true,
        MergeRecordsDialog: true,
        ConfirmDialog: true,
      },
    },
  });
}

describe('tag deletion', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    localStorage.clear();
    window.history.replaceState({}, '', '/mano/tags');
  });

  it('hides the row optimistically on delete and offers an undo toast on success', () => {
    const success = vi.spyOn(toast, 'success');
    const wrapper = mountPage();
    const collection = wrapper.findComponent({ name: 'CollectionPage' });
    collection.vm.$emit('rowAction', tag, 'delete:tag-1:Žyma');
    expect(collection.props('source').items.value).toEqual([]);
    expect(router.delete).toHaveBeenCalledWith(
      route('tags.destroy', tag.id),
      expect.objectContaining({ preserveScroll: true }),
    );
    vi.mocked(router.delete)
      .mock.calls.at(-1)?.[1]
      ?.onSuccess?.(createMockPage() as never, {} as never);
    expect(success).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({
        action: expect.objectContaining({ label: expect.any(String) }),
      }),
    );
    wrapper.unmount();
  });

  it('shows the row again when the toast undo restores the tag', () => {
    const success = vi.spyOn(toast, 'success');
    const wrapper = mountPage();
    const collection = wrapper.findComponent({ name: 'CollectionPage' });
    collection.vm.$emit('rowAction', tag, 'delete:tag-1:Žyma');
    vi.mocked(router.delete)
      .mock.calls.at(-1)?.[1]
      ?.onSuccess?.(createMockPage() as never, {} as never);
    vi.mocked(router.delete)
      .mock.calls.at(-1)?.[1]
      ?.onFinish?.({} as never);
    const action = success.mock.calls.at(-1)?.[1]?.action as {
      label: string;
      onClick: (event: MouseEvent) => void;
    };
    expect(action.label).toBe('common.undo');
    action.onClick(new MouseEvent('click'));
    expect(router.patch).toHaveBeenCalledWith(route('tags.restore', tag.id), {}, expect.anything());
    vi.mocked(router.patch)
      .mock.calls.at(-1)?.[2]
      ?.onSuccess?.(createMockPage() as never, {} as never);
    expect(collection.props('source').items.value).toEqual([tag]);
    // The server announces the restored tag; a second message here would repeat it.
    expect(success).toHaveBeenCalledOnce();
    wrapper.unmount();
  });

  it('restores the optimistic row when deletion fails', () => {
    const wrapper = mountPage();
    const collection = wrapper.findComponent({ name: 'CollectionPage' });
    collection.vm.$emit('rowAction', tag, 'delete:tag-1:Žyma');
    vi.mocked(router.delete)
      .mock.calls.at(-1)?.[1]
      ?.onError?.({ name: 'Invalid' }, {} as never);
    expect(collection.props('source').items.value).toEqual([tag]);
    wrapper.unmount();
  });

  it('reconciles via Inertia reload when deletion is cancelled', () => {
    const wrapper = mountPage();
    const collection = wrapper.findComponent({ name: 'CollectionPage' });
    collection.vm.$emit('rowAction', tag, 'delete:tag-1:Žyma');
    vi.mocked(router.delete).mock.calls.at(-1)?.[1]?.onCancel?.();
    expect(collection.props('source').items.value).toEqual([tag]);
    expect(router.reload).toHaveBeenCalledWith({ only: ['tags', 'deletedCount'] });
    wrapper.unmount();
  });
});
