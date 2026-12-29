import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { prefillFrom, useCadenceCrud } from '../useCadenceCrud';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const draft = {
  start_date: '2026-07-01',
  end_date: '2027-06-30',
};

describe('useCadenceCrud', () => {
  beforeEach(() => {
    vi.mocked(router.post).mockClear();
  });

  it('keeps the page state on save, while the request is in flight', () => {
    useCadenceCrud().create(draft);

    expect(router.post).toHaveBeenCalledWith(
      expect.anything(),
      draft,
      expect.objectContaining({ preserveState: true }),
    );
  });

  it('keeps a refusal until the next attempt or another row', () => {
    const crud = useCadenceCrud();
    crud.startAdding();
    crud.create(draft);
    const options = vi.mocked(router.post).mock.calls[0]![2]!;

    options.onError!({ start_date: 'Persidengia' });
    expect(crud.adding.value).toBe(true);
    expect(crud.errors.value).toEqual({ start_date: 'Persidengia' });

    crud.startEditing('cadence-1');
    expect(crud.errors.value).toEqual({});
    expect(crud.adding.value).toBe(false);
  });

  it('starts a new cadence the day after the latest one ends', () => {
    const latest = {
      id: 'c',
      start_date: '2026-09-16',
      end_date: '2027-10-01',
      label: '',
    };

    expect(prefillFrom([latest])).toMatchObject({
      start_date: '2027-10-02',
      end_date: '2028-10-01',
    });
  });
});
