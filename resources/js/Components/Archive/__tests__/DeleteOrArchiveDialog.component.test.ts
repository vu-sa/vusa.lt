import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import { commonStubs } from '@/tests/stubs';

import { ArchiveRecordDialog, DeleteOrArchiveDialog } from '..';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const api = vi.hoisted(() => ({ answer: { history: null as string | null, can_archive: true } }));
vi.mock('@/Composables/useApi', () => ({
  useApi: () => ({ data: ref(api.answer), execute: vi.fn().mockResolvedValue(undefined) }),
}));

const ConfirmDialog = {
  name: 'ConfirmDialog',
  props: ['open', 'confirmDisabled'],
  emits: ['confirm', 'update:open'],
  template: '<div><slot /></div>',
};
const stubs = { ...commonStubs, ConfirmDialog };

const mountDialog = async (history: string | null, canArchive = true) => {
  api.answer = { history, can_archive: canArchive };
  const wrapper = mount(DeleteOrArchiveDialog, {
    props: { open: true, entity: 'duties', recordId: 'd1', name: 'Atstovas' },
    global: { stubs },
  });
  await flushPromises();
  return wrapper;
};

describe('DeleteOrArchiveDialog', () => {
  beforeEach(() => vi.clearAllMocks());

  it('deletes a record without history', async () => {
    const wrapper = await mountDialog(null);
    expect(wrapper.findComponent(ArchiveRecordDialog).exists()).toBe(false);

    wrapper.findComponent(ConfirmDialog).vm.$emit('confirm');
    expect(wrapper.emitted('delete')).toHaveLength(1);
  });

  it('offers archiving for a record with history, and never deletes it', async () => {
    const wrapper = await mountDialog('12 laikotarpių');
    expect(wrapper.findComponent(ArchiveRecordDialog).props('history')).toBe('12 laikotarpių');

    wrapper.findComponent(ConfirmDialog).vm.$emit('confirm');
    expect(wrapper.emitted('delete')).toBeUndefined();
  });

  it('only explains when the reader may not archive', async () => {
    const wrapper = await mountDialog('12 laikotarpių', false);
    expect(wrapper.get('[role="alert"]').text()).toContain('archive.has_history');
    expect(wrapper.findComponent(ConfirmDialog).props('confirmDisabled')).toBe(true);
  });
});

describe('CollectionConfirmAction', () => {
  it('keeps the record after its action is cancelled, so a refused archiving can reopen', async () => {
    api.answer = { history: '3 posėdžiai', can_archive: true };
    const dialog = {
      title: '',
      confirmLabel: '',
      destructive: true,
      keepsHistory: {
        entity: 'institutions' as const,
        id: 'i1',
        name: 'Taryba',
        onArchived: vi.fn(),
      },
    };
    const wrapper = mount(CollectionConfirmAction, { props: { dialog }, global: { stubs } });
    await flushPromises();

    wrapper.findComponent(DeleteOrArchiveDialog).vm.$emit('update:open', false);
    await flushPromises();
    expect(wrapper.emitted('cancel')).toHaveLength(1);
    await wrapper.setProps({ dialog: null });
    expect(wrapper.findComponent(ArchiveRecordDialog).exists()).toBe(true);

    wrapper.findComponent(DeleteOrArchiveDialog).vm.$emit('archived');
    expect(dialog.keepsHistory.onArchived).toHaveBeenCalledOnce();
  });
});
