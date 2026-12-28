import { describe, it, expect, beforeEach, vi } from 'vite-plus/test';

import type { TypesenseClient } from '@/Search/core/services/SearchClientFactory';
import type { InstitutionSearchFilters } from '@/Types/InstitutionSearchTypes';

import { InstitutionSearchService, type RawInstitutionDocument } from '../InstitutionSearchService';

type Search = TypesenseClient<RawInstitutionDocument>['search'];
interface MockSearchClient {
  search: ReturnType<typeof vi.fn<Search>>;
}

describe('InstitutionSearchService', () => {
  let mockClient: MockSearchClient;
  let service: InstitutionSearchService;

  beforeEach(() => {
    mockClient = {
      search: vi.fn<Search>().mockResolvedValue({
        hits: [
          {
            document: {
              id: 'inst-1',
              title: 'VU SA Centrinis biuras',
              name_lt: 'Centrinis biuras',
              name_en: 'Central Office',
              current_user_names: ['Mykolas Liaudanskas'],
              is_student_representation: true,
              contacts: [
                {
                  id: 'user-1',
                  name: 'Mykolas Liaudanskas',
                  duty_id: 'duty-1',
                  duty_name: 'Koordinatorius',
                  profile_photo_path: '/photos/mykolas.jpg',
                },
              ],
            },
          },
        ],
        found: 1,
        facet_counts: [],
      }),
    };

    service = new InstitutionSearchService(mockClient, 'public_institutions');
  });

  it('includes current_user_names in query_by parameters for search (lt locale)', async () => {
    const filters: InstitutionSearchFilters = {
      query: 'Mykolas',
      tenants: [],
      types: [],
      hasContacts: null,
    };

    const result = await service.performSearch(filters, 24, false, 1, 'lt');

    expect(mockClient.search).toHaveBeenCalledWith(
      'public_institutions',
      expect.objectContaining({
        q: 'Mykolas',
        query_by: expect.stringContaining('current_user_names'),
      }),
      expect.any(AbortSignal),
    );

    const callArgs = mockClient.search.mock.calls[0][1];
    expect(callArgs.query_by).toBe(
      'name_lt,name_en,short_name_lt,short_name_en,alias,current_user_names',
    );
    expect(callArgs.query_by_weights).toBe('10,8,6,4,3,5');

    expect(result.hits).toHaveLength(1);
    expect(result.hits[0].name).toBe('Centrinis biuras');
    expect(result.hits[0].contacts).toHaveLength(1);
    expect(result.hits[0].contacts?.[0]?.name).toBe('Mykolas Liaudanskas');
    expect(result.hits[0].is_student_representation).toBe(true);
  });

  it('includes current_user_names in query_by parameters for search (en locale)', async () => {
    const filters: InstitutionSearchFilters = {
      query: 'Mykolas',
      tenants: [],
      types: [],
      hasContacts: null,
    };

    await service.performSearch(filters, 24, false, 1, 'en');

    const callArgs = mockClient.search.mock.calls[0][1];
    expect(callArgs.query_by).toBe(
      'name_en,name_lt,short_name_en,short_name_lt,alias,current_user_names',
    );
    expect(callArgs.query_by_weights).toBe('10,8,6,4,3,5');
  });

  it('expands a parent type filter to its sub-types', async () => {
    service = new InstitutionSearchService(mockClient, 'public_institutions', {
      'studentu-atstovu-organas': ['spk', 'gnk'],
    });

    await service.performSearch(
      { query: '', tenants: [], types: ['studentu-atstovu-organas', 'pkp'], hasContacts: null },
      24,
      false,
      1,
      'lt',
    );

    expect(mockClient.search.mock.calls[0][1].filter_by).toBe(
      '(type_slugs:="studentu-atstovu-organas" || type_slugs:="spk" || type_slugs:="gnk" || type_slugs:="pkp")',
    );
  });

  it('picks the description for the current locale, falling back to the other one', async () => {
    mockClient.search.mockResolvedValue({
      hits: [
        { document: { id: '1', name_lt: 'A', description_lt: 'Aprašymas', description_en: null } },
      ],
      found: 1,
      facet_counts: [],
    });

    const result = await service.performSearch(
      { query: '', tenants: [], types: [], hasContacts: null },
      24,
      false,
      1,
      'en',
    );

    expect(result.hits[0].description).toBe('Aprašymas');
  });
});
