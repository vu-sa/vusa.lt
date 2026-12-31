import { describe, expect, it } from 'vite-plus/test';

import { institutionActivityStatuses } from '@/Constants/statusIcons';
import { buildProfileParams } from '@/Search/core/profiles';

import {
  getCollectionFacetConfig,
  getCollectionSortOptions,
  getFacetValueLabel,
  RELEVANCE_SORT_VALUE,
  resolveSortValue,
} from '../collectionFacetConfig';

describe('getCollectionSortOptions', () => {
  it.each(['meetings', 'institutions', 'news', 'pages'])(
    'offers both directions of the record dates, so their %s table headers can sort',
    (collection) => {
      const values = getCollectionSortOptions(collection).map((option) => option.value);

      expect(values).toEqual(
        expect.arrayContaining([
          'created_at:asc',
          'created_at:desc',
          'updated_at:asc',
          'updated_at:desc',
        ]),
      );
    },
  );

  it('prepends the relevance option for known collections', () => {
    const options = getCollectionSortOptions('meetings');

    expect(options[0].value).toBe(RELEVANCE_SORT_VALUE);
    expect(options.some((o) => o.value === 'start_time:desc')).toBe(true);
    expect(options.some((o) => o.value === 'title:asc')).toBe(true);
    expect(options.some((o) => o.value === 'title:desc')).toBe(true);
    expect(options.some((o) => o.value === 'agenda_items_count:asc')).toBe(true);
  });

  it('provides sort options for agenda items', () => {
    const options = getCollectionSortOptions('agenda_items');

    expect(options.some((o) => o.value === 'title:asc')).toBe(true);
    expect(options.some((o) => o.value === 'title:desc')).toBe(true);
  });

  it('provides sort options for resources', () => {
    const options = getCollectionSortOptions('resources');

    expect(options[0].value).toBe(RELEVANCE_SORT_VALUE);
    expect(options.some((o) => o.value === 'name_lt:asc')).toBe(true);
    expect(options.some((o) => o.value === 'name_lt:desc')).toBe(true);
    expect(options.some((o) => o.value === 'capacity:desc')).toBe(true);
    expect(options.some((o) => o.value === 'capacity:asc')).toBe(true);
    expect(options.some((o) => o.value === 'created_at:desc')).toBe(true);
  });

  it('prepends the relevance option for the generic fallback', () => {
    const options = getCollectionSortOptions('unknown_collection');

    expect(options[0].value).toBe(RELEVANCE_SORT_VALUE);
    expect(options.some((o) => o.value === 'created_at:desc')).toBe(true);
  });
});

describe('page facets', () => {
  it('filters pages by tenant short name', () => {
    const config = getCollectionFacetConfig('pages');

    expect(config?.facetBy).toContain('tenant_shortname');
    expect(config?.fields.find((field) => field.label === 'forms.fields.tenant')?.field).toBe(
      'tenant_shortname',
    );
  });
});

describe('news facets', () => {
  it('filters news by tenant short name', () => {
    const config = getCollectionFacetConfig('news');

    expect(config?.facetBy).toContain('tenant_shortname');
    expect(config?.fields.find((field) => field.label === 'forms.fields.tenant')?.field).toBe(
      'tenant_shortname',
    );
  });
});

describe('resolveSortValue', () => {
  it('resolves the resource default into a main-tenant boost and localized names', () => {
    const defaultSort = getCollectionFacetConfig('resources')!.defaultSortBy;

    expect(
      getCollectionSortOptions('resources').some((option) => option.value === defaultSort),
    ).toBe(true);
    expect(resolveSortValue('resources', defaultSort, 'lt', 7)).toBe(
      '_eval(tenant_id:=[7]):desc,name_lt:asc',
    );
    expect(resolveSortValue('resources', defaultSort, 'en', 7)).toBe(
      '_eval(tenant_id:=[7]):desc,name_en:asc',
    );
    expect(resolveSortValue('resources', defaultSort, 'lt', null)).toBe('name_lt:asc');
    expect(resolveSortValue('resources', 'created_at:desc', 'lt', 7)).toBe('created_at:desc');
    expect(resolveSortValue('resources', RELEVANCE_SORT_VALUE, 'en', 7)).toBe(
      '_text_match:desc,name_en:asc',
    );
  });

  it('builds a main-tenant sort the search profile accepts', () => {
    const profile = {
      version: 1,
      parameters: { query_by_weights: '1', infix: 'off', num_typos: '1' },
      defaultSort: 'name_lt:asc',
      facetFields: ['tenant_id'],
      sortFields: ['name_lt'],
    };
    const sortBy = resolveSortValue('resources', 'main_tenant', 'lt', 7);

    expect(
      buildProfileParams(profile, { q: '*', query_by: 'name_lt', sort_by: sortBy }).sort_by,
    ).toBe(sortBy);
  });

  it('expands the relevance sentinel into a text_match sort with a date tiebreak', () => {
    expect(resolveSortValue('meetings', RELEVANCE_SORT_VALUE)).toBe(
      '_text_match:desc,start_time:desc',
    );
    expect(resolveSortValue('institutions', RELEVANCE_SORT_VALUE)).toBe(
      '_text_match:desc,created_at:desc',
    );
  });

  it('passes concrete sort values through unchanged', () => {
    expect(resolveSortValue('meetings', 'start_time:asc')).toBe('start_time:asc');
  });

  it('rewrites localized name field for duties and resources in english', () => {
    expect(resolveSortValue('duties', 'name_lt:asc', 'en')).toBe('name_en:asc');
    expect(resolveSortValue('duties', 'name_lt:asc', 'lt')).toBe('name_lt:asc');
    expect(resolveSortValue('resources', 'name_lt:desc', 'en')).toBe('name_en:desc');
    expect(resolveSortValue('resources', 'name_lt:desc', 'lt')).toBe('name_lt:desc');
  });
});

describe('institution activity filter', () => {
  it('names each status as its badge does', () => {
    for (const [status, presentation] of Object.entries(institutionActivityStatuses)) {
      expect(getFacetValueLabel('activity_status', status)).toBe(presentation.label);
    }
  });
});

describe('agenda item facets', () => {
  it('filters by template and institution type', () => {
    const config = getCollectionFacetConfig('agenda_items');
    const fields = config?.fields.map(({ field }) => field);

    expect(config?.facetBy.split(',')).toEqual(
      expect.arrayContaining(['template', 'institution_type_ids']),
    );
    expect(fields).toEqual(expect.arrayContaining(['template', 'institution_type_ids']));
  });
});
