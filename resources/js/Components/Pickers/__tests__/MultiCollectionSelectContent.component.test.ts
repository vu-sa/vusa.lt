import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import {
  normalizeHit,
  type AdminSearchCollectionId,
  type NormalizedSearchHit,
} from '@/Components/Search/adminSearchCollections';
import type { MultiSearchResults } from '@/Search/core/types';
import { commonStubs } from '@/tests/stubs';

import MultiCollectionSelectContent from '../MultiCollectionSelectContent.vue';

const multiSearch = vi.fn<() => Promise<MultiSearchResults<AdminSearchCollectionId>>>();

vi.mock('@/Composables/useAdminSearch', () => ({
  useAdminSearch: () => ({ multiSearch, isRateLimited: { value: false } }),
}));

/** The browse-mode search is debounced, so drive the timer rather than waiting on it. */
async function mountAndSearch(
  collections: AdminSearchCollectionId[],
  localHits?: NormalizedSearchHit[],
) {
  const wrapper = mountContent(collections, localHits);
  await vi.advanceTimersByTimeAsync(400);
  return wrapper;
}

function mountContent(collections: AdminSearchCollectionId[], localHits?: NormalizedSearchHit[]) {
  return mount(MultiCollectionSelectContent, {
    props: {
      collections,
      localHits,
      multiple: true,
      selectedIds: new Set<string>(),
      emptyMessage: 'empty',
      searchPlaceholder: 'search',
    },
    global: { stubs: commonStubs },
  });
}

describe('MultiCollectionSelectContent', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    multiSearch.mockReset().mockResolvedValue({});
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('asks only for the collections it was told to offer', async () => {
    await mountAndSearch(['users']);

    expect(multiSearch).toHaveBeenCalledWith('', [
      expect.objectContaining({ id: 'users', limit: 15 }),
    ]);
  });

  it('leaves former people out until asked', async () => {
    const wrapper = await mountAndSearch(['users', 'meetings']);
    const filterOf = (id: string) =>
      (
        multiSearch.mock.lastCall as unknown as [string, { id: string; filterBy?: string }[]]
      )[1].find((request) => request.id === id)!.filterBy;

    expect(filterOf('users')).toMatch(/^last_term_day:>=\d+$/);
    expect(filterOf('meetings')).toBeUndefined();

    await wrapper.find('[data-filter-id="former"]').trigger('click');

    expect(multiSearch).toHaveBeenCalledTimes(2);
    expect(filterOf('users')).toBeUndefined();
  });

  it('renders an agenda item returned under its backend collection ID', async () => {
    multiSearch.mockResolvedValue({
      agenda_items: { hits: [{ id: 'a1', title: 'Posėdžio klausimas' }], found: 1 },
    });

    const wrapper = await mountAndSearch(['agenda_items']);

    expect(multiSearch).toHaveBeenCalledWith('', [{ id: 'agenda_items', limit: 15 }]);
    expect(wrapper.get('[data-collection="agenda_items"]').text()).toContain('Posėdžio klausimas');
    wrapper.unmount();
  });

  it('keeps showing the newest results when an earlier search settles after it', async () => {
    const wrapper = await mountAndSearch(['users']);
    let settleFirst: (results: MultiSearchResults<AdminSearchCollectionId>) => void = () => {};
    multiSearch
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            settleFirst = resolve;
          }),
      )
      .mockResolvedValueOnce({ users: { hits: [{ id: 'u2', name: 'Naujausias' }], found: 1 } });

    const input = wrapper.get('input[type="search"]');
    await input.setValue('na');
    await vi.advanceTimersByTimeAsync(400);
    await input.setValue('nau');
    await input.trigger('keydown.enter');
    await vi.advanceTimersByTimeAsync(0);
    settleFirst({});
    await vi.advanceTimersByTimeAsync(0);

    expect(wrapper.get('[data-collection="users"]').text()).toContain('Naujausias');
    wrapper.unmount();
  });

  it('searches local records beside the collections, without accents, and filters by type', async () => {
    multiSearch.mockResolvedValue({ pages: { hits: [{ id: '1', title: 'Puslapis' }], found: 1 } });
    const wrapper = await mountAndSearch(
      ['pages'],
      [
        normalizeHit('topics', { id: 1, name: 'Socialinė parama' }),
        normalizeHit('topics', { id: 2, name: 'Sportas' }),
      ],
    );
    const list = () =>
      wrapper.findAll('[data-hit-id]').map((row) => row.attributes('data-hit-id')!.split('-')[0]);

    expect(list()).toEqual(['pages', 'topics', 'topics']);

    await wrapper.get('[data-filter-id="topics"]').trigger('click');
    expect(list()).toEqual(['topics', 'topics']);
    await wrapper.get('[data-filter-id="topics"]').trigger('click');

    const input = wrapper.get('input[type="search"]');
    await input.setValue('socialine');
    await input.trigger('keydown.enter');
    await vi.advanceTimersByTimeAsync(0);
    expect(list()).toEqual(['topics', 'pages']);
    wrapper.unmount();
  });
});
