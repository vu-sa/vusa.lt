import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { previewTrashActions, useCollectionRecordActions } from '../useCollectionRecordActions';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const related = vi.hoisted(() => ({
  choice: undefined as { collection: string; id: string }[] | undefined,
}));
vi.mock('../useRestoreWithRelated', () => ({
  useRestoreWithRelated: () => ({
    restoreWithRelated: ({ restore }: { restore: (choice?: unknown) => void }) =>
      restore(related.choice),
  }),
}));

const makeSource = (refresh = vi.fn(), undo = vi.fn()) => ({
  refresh,
  hideItems: vi.fn(() => undo),
});
const deleteOptions = () => vi.mocked(router.delete).mock.calls.at(-1)![1]!;
const page = (flash = {}) => ({ props: { flash } }) as unknown as Page;

describe('useCollectionRecordActions', () => {
  it('describes open and edit separately and keeps destructive actions out of the primary slot', () => {
    const actions = useCollectionRecordActions({
      routePrefix: 'goals',
      source: makeSource(),
      openHref: (id) => `/mano/goals/${id}`,
    });
    expect(actions.rowActions({ id: 'g1' }, 'Tikslas', false)).toEqual([
      expect.objectContaining({ role: 'open', primary: true, href: '/mano/goals/g1' }),
      expect.objectContaining({ role: 'edit' }),
      expect.objectContaining({ destructive: true }),
    ]);
    expect(actions.rowActions({ id: 'g1' }, 'Tikslas', true)[0].primary).toBe(false);
  });

  it('leaves edit labelled for a record whose editor is its page', () => {
    const actions = useCollectionRecordActions({ routePrefix: 'news', source: makeSource() });
    expect(actions.rowActions({ id: 'n1' }, 'Naujiena', false)[0]).toEqual(
      expect.objectContaining({ role: 'edit' }),
    );
  });

  it('archives through its dialog, and marks the row archived once done', () => {
    const source = { refresh: vi.fn(), hideItems: vi.fn(), patchItems: vi.fn() };
    const actions = useCollectionRecordActions({
      routePrefix: 'dutyTypes',
      source,
      canArchive: () => true,
    });
    const archive = actions
      .rowActions({ id: 7 }, 'Pirmininkas: laikinas', false)
      .find((action) => action.key.startsWith('archive:'));

    actions.select(archive!.key);
    expect(actions.archiving.value).toEqual({ id: '7', name: 'Pirmininkas: laikinas' });
    expect(actions.archiveOpen.value).toBe(true);

    actions.archived('7');
    expect(source.patchItems).toHaveBeenCalledWith(['7'], { is_archived: true });
    expect(source.refresh).toHaveBeenCalledOnce();
  });

  it('labels restoration when permanent deletion is unavailable', () => {
    const actions = useCollectionRecordActions({
      routePrefix: 'goals',
      source: makeSource(),
      canForceDelete: () => false,
    });
    expect(actions.rowActions({ id: 'g1' }, 'Tikslas', true)).toEqual([
      expect.objectContaining({ primary: true }),
    ]);
  });

  beforeEach(() => vi.mocked(router.delete).mockClear());

  it.each(['delete', 'forceDelete'])('refreshes only after %s succeeds', (kind) => {
    const onSuccess = vi.fn();
    const actions = useCollectionRecordActions({
      routePrefix: 'institutions',
      source: makeSource(onSuccess),
    });

    actions.select(`${kind}:i1:Senatas`);
    actions.confirm();

    expect(onSuccess).not.toHaveBeenCalled();
    deleteOptions().onSuccess?.(page(), {} as never);
    expect(onSuccess).toHaveBeenCalledOnce();
  });

  it('does not send a blocked permanent deletion or refresh the list', () => {
    const onSuccess = vi.fn();
    const actions = useCollectionRecordActions({
      routePrefix: 'institutions',
      source: makeSource(onSuccess),
    });

    actions.select('forceDelete:i1:Senatas', 'Has related records');
    actions.confirm();

    expect(router.delete).not.toHaveBeenCalled();
    expect(onSuccess).not.toHaveBeenCalled();
  });

  it('refreshes restored rows while staying in the collection', () => {
    const onSuccess = vi.fn();
    const actions = useCollectionRecordActions({
      routePrefix: 'institutions',
      source: makeSource(onSuccess),
    });

    actions.select('restore:i1');
    const options = vi.mocked(router.patch).mock.calls.at(-1)![2]!;
    options.onSuccess?.(page(), {} as never);

    expect(options.preserveScroll).toBe(true);
    expect(onSuccess).toHaveBeenCalledOnce();
  });

  it('sends the related records chosen to come back with it', () => {
    related.choice = [{ collection: 'duties', id: 'd1' }];
    useCollectionRecordActions({ routePrefix: 'institutions', source: makeSource() }).select(
      'restore:i1:Senatas',
    );
    related.choice = undefined;

    expect(vi.mocked(router.patch).mock.calls.at(-1)!.slice(0, 2)).toEqual([
      expect.stringContaining('trash.bulkRestore'),
      { ids: ['i1'], related: [{ collection: 'duties', id: 'd1' }] },
    ]);
  });
});

it('invalidates only after a successful row mutation', () => {
  const invalidate = vi.fn();
  const actions = useCollectionRecordActions({
    routePrefix: 'institutions',
    source: makeSource(),
    onMutated: invalidate,
  });
  actions.select('delete:i1:Senatas');
  actions.confirm();
  expect(invalidate).not.toHaveBeenCalled();
  deleteOptions().onSuccess?.(page(), {} as never);
  expect(invalidate).toHaveBeenCalledWith('i1');
});

it('does not promise restoration for records deleted permanently', () => {
  const actions = useCollectionRecordActions({
    routePrefix: 'responsibilities',
    source: makeSource(),
    deletePermanently: true,
  });
  actions.select('delete:r1:Atsakomybė');
  expect(actions.dialog.value?.description).toBe('trash.irreversible');
});

it('says what else goes when the record is deleted for good', () => {
  const actions = useCollectionRecordActions({
    routePrefix: 'forms',
    source: makeSource(),
    forceDeleteNote: () => 'Ir atsakymai.',
  });
  actions.select('forceDelete:f1:Anketa');
  expect(actions.dialog.value).toMatchObject({
    title: 'trash.delete_named_forever',
    description: 'trash.irreversible Ir atsakymai.',
  });
});

it('leaves editing to the page when the editor is a sheet over the list', () => {
  const actions = useCollectionRecordActions({
    routePrefix: 'tags',
    source: makeSource(),
    editInPlace: true,
  });
  expect(actions.rowActions({ id: 't1' }, 'Žyma', false)[0]).toMatchObject({ key: 'edit:t1' });
  expect(actions.rowActions({ id: 't1' }, 'Žyma', false)[0]).not.toHaveProperty('href');
});

it('remounts the list after duplicating, so it reads the order it was redirected to', () => {
  const actions = useCollectionRecordActions({ routePrefix: 'calendar', source: makeSource() });
  actions.select('duplicate:5');
  expect(vi.mocked(router.post).mock.calls.at(-1)?.[2]).toEqual({ preserveState: 'errors' });
});

it('hides a deleted row at once and brings it back when the server refuses', () => {
  const undo = vi.fn();
  const source = makeSource(vi.fn(), undo);
  const actions = useCollectionRecordActions({ routePrefix: 'duties', source });
  actions.select('delete:d1:Pirmininkas');
  expect(source.hideItems).not.toHaveBeenCalled();

  actions.confirm();
  expect(source.hideItems).toHaveBeenCalledWith(['d1']);
  expect(undo).not.toHaveBeenCalled();

  deleteOptions().onSuccess?.(page({ error: 'Pareigybė turi narių.' }), {} as never);
  expect(undo).toHaveBeenCalledOnce();
  expect(source.refresh).not.toHaveBeenCalled();
});

it('keeps the filters and loaded pages in the URL after the redirect to the bare list', () => {
  window.history.replaceState({}, '', '/mano/news?pages=3&tenant=2');
  const actions = useCollectionRecordActions({ routePrefix: 'news', source: makeSource() });
  actions.select('delete:n1:Naujiena');
  actions.confirm();

  window.history.replaceState({ page: 'fresh' }, '', '/mano/news');
  deleteOptions().onSuccess?.(page(), {} as never);

  expect(window.location.search).toBe('?pages=3&tenant=2');
  expect(window.history.state).toEqual({ page: 'fresh' });
});

it('names the restore in a preview even beside a permanent delete', () => {
  expect(
    previewTrashActions([
      { key: 'restore:i1:Senatas', label: 'Atkurti', primary: false },
      { key: 'forceDelete:i1:Senatas', label: 'Ištrinti visam laikui' },
    ]).map((action) => Boolean(action.primary)),
  ).toEqual([true, false]);
});
