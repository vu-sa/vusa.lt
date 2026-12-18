import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { usePage } from '@inertiajs/vue3';

import { SearchClientFactory } from '@/Search/core/services/SearchClientFactory';
import { createMockPage } from '@/tests/helpers/createMockPage';

const mockSearch = vi.fn().mockResolvedValue({
  hits: [
    {
      document: {
        id: '1',
        title: 'VU SA Konferencija',
        date: Math.floor(Date.now() / 1000) + 86400,
        end_date: null,
        is_all_day: false,
        is_remote: false,
        location: 'Vilnius',
        event_type_name: 'Konferencija',
        tenant_shortname: 'VU SA',
        url: '/lt/renginiai/1',
      },
    },
  ],
  found: 1,
  facet_counts: [
    {
      field_name: 'event_type_name',
      counts: [{ value: 'Konferencija', count: 1 }],
    },
    {
      field_name: 'tenant_shortname',
      counts: [{ value: 'VU SA', count: 1 }],
    },
    {
      field_name: 'year',
      counts: [{ value: '2026', count: 1 }],
    },
  ],
});

describe('useCalendarSearch', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.spyOn(SearchClientFactory, 'createPublicClient').mockReturnValue({
      apiKey: 'test-key',
      nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
      searchFacet: vi.fn(),
      search: mockSearch,
    });
    window.history.replaceState({}, '', '/lt/renginiai');

    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        typesenseConfig: {
          apiKey: 'test-key',
          nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
          collections: {
            calendar: 'calendar',
          },
        },
      }),
    );
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('initializes with default values', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    expect(search.tab.value).toBe('upcoming');
    expect(search.query.value).toBe('');
    expect(search.selectedEventTypes.value).toEqual([]);
    expect(search.selectedTenants.value).toEqual([]);
    expect(search.selectedYears.value).toEqual([]);
    expect(search.isRemoteOnly.value).toBe(false);
  });

  it('initializes from URL query parameters if present', async () => {
    window.history.replaceState({}, '', '/lt/renginiai?tab=past&q=test&type=Konferencija&year=2026&remote=1');

    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    expect(search.tab.value).toBe('past');
    expect(search.query.value).toBe('test');
    expect(search.selectedEventTypes.value).toEqual(['Konferencija']);
    expect(search.selectedYears.value).toEqual(['2026']);
    expect(search.isRemoteOnly.value).toBe(true);
  });

  it('restores the selected tab and sort mode from a shared URL', async () => {
    window.history.replaceState({}, '', '/lt/renginiai?tab=all&year=2025&sort=date_asc');

    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    expect(search.tab.value).toBe('all');
    expect(search.selectedYears.value).toEqual(['2025']);
    expect(search.sortBy.value).toBe('date_asc');
  });

  it('toggles event type selection', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.toggleEventType('Seminaras');
    expect(search.selectedEventTypes.value).toEqual(['Seminaras']);

    search.toggleEventType('Seminaras');
    expect(search.selectedEventTypes.value).toEqual([]);
  });

  it('toggles tenant selection', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.toggleTenant('MIF');
    expect(search.selectedTenants.value).toEqual(['MIF']);

    search.toggleTenant('MIF');
    expect(search.selectedTenants.value).toEqual([]);
  });

  it('keeps the active tab after selecting a year', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.toggleYear('2025');

    expect(search.tab.value).toBe('upcoming');
    expect(search.selectedYears.value).toEqual(['2025']);

    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({
        filter_by: expect.stringContaining('year:=[2025]'),
        sort_by: 'date:asc',
      }),
      expect.any(AbortSignal),
    );

    search.toggleYear('2025');
    expect(search.selectedYears.value).toEqual([]);
  });

  it('shows events from every date in the all tab', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.setTab('all');
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({
        filter_by: '',
        sort_by: 'date:desc',
      }),
      expect.any(AbortSignal),
    );
  });

  it('sorts events by the selected date direction', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.setSortBy('date_desc');
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({ sort_by: 'date:desc' }),
      expect.any(AbortSignal),
    );

    search.setSortBy('date_asc');
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({ sort_by: 'date:asc' }),
      expect.any(AbortSignal),
    );
  });

  it('sorts matching events by relevance', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.query.value = 'konferencija';
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({ sort_by: '_text_match:desc,date:asc' }),
      expect.any(AbortSignal),
    );
  });

  it('clears all active filters', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    search.query.value = 'abc';
    search.selectedEventTypes.value = ['Konferencija'];
    search.selectedTenants.value = ['MIF'];
    search.selectedYears.value = ['2025'];
    search.isRemoteOnly.value = true;

    expect(search.activeFilterCount.value).toBe(4);

    search.clearFilters();

    expect(search.query.value).toBe('');
    expect(search.selectedEventTypes.value).toEqual([]);
    expect(search.selectedTenants.value).toEqual([]);
    expect(search.selectedYears.value).toEqual([]);
    expect(search.isRemoteOnly.value).toBe(false);
    expect(search.activeFilterCount.value).toBe(0);
  });

  it('calls search on search execution and processes hits and facets', async () => {
    const { useCalendarSearch } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    await search.performSearch(false);

    expect(mockSearch).toHaveBeenCalled();
    expect(search.events.value).toHaveLength(1);
    expect(search.events.value[0].title).toBe('VU SA Konferencija');
    expect(search.eventTypeFacets.value).toEqual([
      { value: 'Konferencija', label: 'Konferencija', count: 1 },
    ]);
    expect(search.tenantFacets.value).toEqual([
      { value: 'VU SA', label: 'VU SA', count: 1 },
    ]);
    expect(search.yearFacets.value).toEqual([
      { value: '2026', label: '2026', count: 1 },
    ]);
  });

  it('filters upcoming by start of today in Vilnius including ongoing multi-day events via end_date', async () => {
    const { useCalendarSearch, startOfTodayVilniusUnix } = await import('../useCalendarSearch');
    const search = useCalendarSearch();

    // 2026-07-10 15:00+03:00 -> start of day in Vilnius is 2026-07-09T21:00:00Z
    expect(startOfTodayVilniusUnix(new Date('2026-07-10T12:00:00Z')))
      .toBe(Math.floor(Date.UTC(2026, 6, 9, 21, 0, 0) / 1000));
    // 2026-12-17 15:00+02:00 -> start of day in Vilnius is 2026-12-16T22:00:00Z
    expect(startOfTodayVilniusUnix(new Date('2026-12-17T13:00:00Z')))
      .toBe(Math.floor(Date.UTC(2026, 11, 16, 22, 0, 0) / 1000));

    const expectedStart = startOfTodayVilniusUnix();
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({
        filter_by: `(date:>=${expectedStart} || end_date:>=${expectedStart})`,
      }),
      expect.any(AbortSignal),
    );

    search.setTab('past');
    await search.performSearch(false);

    expect(mockSearch).toHaveBeenLastCalledWith(
      'calendar',
      expect.objectContaining({
        filter_by: `date:<${expectedStart}`,
      }),
      expect.any(AbortSignal),
    );
  });
});
