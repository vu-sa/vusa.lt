import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { prefillFrom, useCadenceCrud } from '../useCadenceCrud';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const draft = {
  start_date: '2026-07-01',
  end_date: '2027-06-30',
  start_meeting_id: null,
  end_meeting_id: null,
};

describe('useCadenceCrud', () => {
  beforeEach(() => {
    vi.mocked(router.post).mockClear();
  });

  it('keeps the page state on save, so an editor inside a deferred panel stays open', () => {
    useCadenceCrud('inst-1').create(draft);

    expect(router.post).toHaveBeenCalledWith(
      expect.anything(),
      expect.objectContaining({ institution_id: 'inst-1' }),
      expect.objectContaining({ preserveState: true }),
    );
    expect(vi.mocked(router.post).mock.calls[0][2]).not.toHaveProperty('only');
  });

  it('keeps a refusal until the next attempt or another row', () => {
    const crud = useCadenceCrud('inst-1');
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
      institution_id: 'inst-1',
      start_date: '2026-09-16',
      end_date: '2027-10-01',
      label: '',
    };

    expect(
      prefillFrom([latest], { default_start_month_day: '07-01', default_end_month_day: '06-30' }),
    ).toMatchObject({ start_date: '2027-10-02', end_date: '2028-10-01' });
  });

  it('reloads only the props the host page names', () => {
    useCadenceCrud('inst-1', { only: ['management'] }).create(draft);

    expect(router.post).toHaveBeenCalledWith(
      expect.anything(),
      expect.anything(),
      expect.objectContaining({ only: ['management'] }),
    );
  });
});
