import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import type { RelatedTrashItem } from '../relatedTrash';
import RestoreRelatedDialog from '../RestoreRelatedDialog.vue';
import { useRestoreWithRelated } from '../useRestoreWithRelated';

const apiRequest = vi.hoisted(() => vi.fn());
vi.mock('@/Composables/apiRequest', () => ({ apiRequest, SESSION_EXPIRED_STATUS: 419 }));
vi.mock('vue-sonner', () => ({ toast: { error: vi.fn() } }));

const record = (
  collection: RelatedTrashItem['collection'],
  id: string,
  more: Partial<RelatedTrashItem> = {},
): RelatedTrashItem => ({
  collection,
  id,
  name: id,
  context: null,
  deleted_at: null,
  start_date: null,
  end_date: null,
  gives_access: false,
  ticked: false,
  required: false,
  children: [],
  ...more,
});

const ConfirmDialog = {
  props: ['confirmLabel', 'title'],
  emits: ['confirm', 'update:open'],
  template:
    '<div><h2>{{ title }}</h2><slot /><button data-testid="confirm" @click="$emit(\'confirm\'); $emit(\'update:open\', false)">{{ confirmLabel }}</button></div>',
};

async function ask(items: RelatedTrashItem[], collection = 'institutions') {
  apiRequest.mockResolvedValue({ ok: true, status: 200, data: { items, omitted: 0 } });
  const wrapper = mount(RestoreRelatedDialog, { global: { stubs: { ConfirmDialog } } });
  const restore = vi.fn();
  await useRestoreWithRelated().restoreWithRelated({
    collection,
    ids: ['i1'],
    name: 'Senatas',
    restore,
  });
  await flushPromises();
  const box = (id: string) =>
    wrapper
      .findAll('label')
      .find((label) => label.text().startsWith(id))!
      .find('[role="checkbox"]');

  return { wrapper, restore, box, confirm: () => wrapper.get('[data-testid="confirm"]') };
}

describe('RestoreRelatedDialog', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    useRestoreWithRelated().question.value = null;
  });

  it('restores the ticked duties, and a person once ticked', async () => {
    const { restore, box, confirm } = await ask([
      record('duties', 'd1', { ticked: true, children: [record('users', 'u1')] }),
    ]);
    expect(confirm().text()).toContain('(2)');

    await box('u1').trigger('click');
    expect(confirm().text()).toContain('(3)');
    await confirm().trigger('click');

    expect(restore).toHaveBeenCalledExactlyOnceWith([
      { collection: 'duties', id: 'd1' },
      { collection: 'users', id: 'u1' },
    ]);
    expect(useRestoreWithRelated().question.value).toBeNull();
  });

  it('leaves out what is listed under an unticked record', async () => {
    const { restore, box, confirm } = await ask([
      record('duties', 'd1', { ticked: true, children: [record('users', 'u1')] }),
    ]);

    await box('u1').trigger('click');
    await box('d1').trigger('click');

    expect(box('u1').attributes('disabled')).toBeDefined();
    await confirm().trigger('click');
    expect(restore).toHaveBeenCalledExactlyOnceWith([]);
  });

  it('brings a required record along and does not let it be unticked', async () => {
    const { restore, box, confirm } = await ask(
      [record('institutions', 'i2', { ticked: true, required: true })],
      'duties',
    );

    expect(box('i2').attributes('aria-checked')).toBe('true');
    expect(box('i2').attributes('disabled')).toBeDefined();
    await confirm().trigger('click');
    expect(restore).toHaveBeenCalledExactlyOnceWith([{ collection: 'institutions', id: 'i2' }]);
  });

  it('restores at once when nothing is related', async () => {
    const { restore, wrapper } = await ask([]);

    expect(restore).toHaveBeenCalledExactlyOnceWith();
    expect(wrapper.find('h2').exists()).toBe(false);
  });

  it('does not ask for collections with nothing to offer', async () => {
    const { restore } = await ask([], 'banners');

    expect(apiRequest).not.toHaveBeenCalled();
    expect(restore).toHaveBeenCalledOnce();
  });

  it('restores nothing when the question cannot be answered', async () => {
    apiRequest.mockResolvedValue({ ok: false, status: 500, data: null, message: 'Klaida' });
    const restore = vi.fn();
    await useRestoreWithRelated().restoreWithRelated({
      collection: 'duties',
      ids: ['d1'],
      restore,
    });

    expect(restore).not.toHaveBeenCalled();
    expect(toast.error).toHaveBeenCalledWith('Klaida');
  });
});
