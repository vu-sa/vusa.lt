import {
  getCollectionFacetConfig,
  getCollectionSortOptions,
} from '@/Search/admin/Config/collectionFacetConfig';
import type { SearchProfile } from '@/Search/core/profiles';
import type { AdminSearchConfig, ScopedCollectionConfig } from '@/Search/core/types';
import type { ContentAnalyticsData } from '@/Types/api.d';

import type { ApiRoutes } from './emptyApi';
import { cadences, people, topics } from './formFixtures';
import { facetCounts, matchesFilter, type SearchParams } from './searchAnswer';

const dailyViews = [64, 118, 87, 52, 41, 36, 29, 33, 58, 47, 31, 26, 22, 19];
const sum = (values: number[]) => values.reduce((total, value) => total + value, 0);

export const contentAnalytics: ContentAnalyticsData = {
  available: true,
  paths: ['/lt/kalendorius/2026/pirmakursiu-stovykla'],
  totals: {
    pageviews: sum(dailyViews),
    visitors: 412,
    visits: 498,
    bounces: 173,
    totaltime: 21400,
  },
  series: dailyViews.map((pageviews, day) => ({
    date: `2026-09-${String(day + 2).padStart(2, '0')} 00:00:00`,
    pageviews,
    visitors: Math.round(pageviews * 0.62),
  })),
  sources: {
    channels: [
      { channel: 'organicSocial', visitors: 196 },
      { channel: 'direct', visitors: 124 },
      { channel: 'organicSearch', visitors: 92 },
    ],
    referrers: [],
  },
  since: '2026-09-02',
  dataSince: '2026-07-26',
  partial: false,
};

/** The statistics card of a saved news item, page or event. */
export const analyticsRoutes: ApiRoutes = { 'analytics.content': { data: contentAnalytics } };

/** A working admin search over `documents`: it matches the typed text against each title and institution. */
export function searchRoutes(
  collection: string,
  documents: Array<Record<string, unknown>>,
): ApiRoutes {
  const config: AdminSearchConfig = {
    collections: {
      [collection]: {
        key: 'story',
        name: collection,
        hasAccess: true,
        tenantIds: [],
        institutionIds: [],
      },
    } as unknown as AdminSearchConfig['collections'],
    headerKey: 'story',
    nodes: [{ host: 'localhost', port: 8108, protocol: 'http' }] as AdminSearchConfig['nodes'],
    expiresAt: Number.MAX_SAFE_INTEGER,
    isSuperAdmin: true,
  };

  return {
    'admin.search.config': { data: config },
    multi_search: ({ searches }: { searches: Array<{ q: string }> }) => ({
      results: searches.map(({ q }) => {
        const hits = documents.filter(
          (document) =>
            q === '*' ||
            `${document.title} ${document.institution_name_lt}`
              .toLocaleLowerCase('lt')
              .includes(q.toLocaleLowerCase('lt')),
        );

        return {
          hits: hits.map((document) => ({ document })),
          found: hits.length,
          page: 1,
          facet_counts: [],
        };
      }),
    }),
  };
}

/** Lists the facets and sorts the real pickers ask for; a search with an unlisted one is refused. */
const storySearchProfile = (collection: string): SearchProfile => ({
  version: 1,
  parameters: { query_by: 'title', query_by_weights: '1', infix: 'fallback', num_typos: '2' },
  defaultSort: 'created_at:desc',
  facetFields: getCollectionFacetConfig(collection)?.facetBy.split(',') ?? [],
  sortFields: [
    'created_at',
    ...getCollectionSortOptions(collection).map(({ value }) => value.split(':')[0]!),
  ],
});

function searchableText(document: Record<string, unknown>): string {
  return [
    document.title,
    document.title_lt,
    document.name_lt,
    document.short_name_lt,
    document.institution_name_lt,
    document.tenant_shortname,
    document.tenant_name,
    document.content_type,
  ]
    .filter(Boolean)
    .join(' ')
    .toLocaleLowerCase('lt');
}

/** A working multi-collection admin search: each `multi_search` query answers from its own collection. */
export function multiSearchRoutes(
  collections: Record<string, Array<Record<string, unknown>>>,
): ApiRoutes {
  const names = Object.keys(collections);
  const collectionEntries = Object.fromEntries<ScopedCollectionConfig>(
    names.map((name): [string, ScopedCollectionConfig] => [
      name,
      {
        key: 'story',
        name,
        hasAccess: true,
        tenantIds: [],
        institutionIds: [],
        directInstitutionIds: [],
        scope: 'all',
      },
    ]),
  );
  const searchProfiles = Object.fromEntries<SearchProfile>(
    names.map((name): [string, SearchProfile] => [name, storySearchProfile(name)]),
  );

  const config: AdminSearchConfig = {
    collections: collectionEntries,
    // useAdminSearch.multiSearch skips collections without a search profile.
    searchProfiles,
    headerKey: 'story',
    nodes: [{ host: 'localhost', port: 8108, protocol: 'http' }],
    expiresAt: Number.MAX_SAFE_INTEGER,
    isSuperAdmin: true,
  };

  const answer = ({
    collection = '',
    q = '*',
    per_page,
    page = 1,
    filter_by = '',
    facet_by,
    facet_query,
  }: SearchParams) => {
    const lang = /\blang:=\W*(\w+)/.exec(filter_by)?.[1];
    const documents = (collections[collection] ?? []).filter(
      (document) => (!lang || document.lang === lang) && matchesFilter(document, filter_by),
    );
    const needle = q.trim().toLocaleLowerCase('lt');
    const hits =
      needle === '' || needle === '*'
        ? documents
        : documents.filter((document) => searchableText(document).includes(needle));
    const perPage = Number(per_page ?? hits.length);
    const shown = hits.slice((Number(page) - 1) * perPage, Number(page) * perPage);

    return {
      hits: shown.map((document) => ({ document })),
      found: hits.length,
      page: Number(page),
      facet_counts: facetCounts(hits, facet_by, facet_query),
    };
  };

  return {
    'admin.search.config': { data: config },
    multi_search: ({ searches = [] }: { searches?: Array<Parameters<typeof answer>[0]> }) => ({
      results: searches.map(answer),
    }),
  };
}

const unix = (iso: string) => Math.floor(Date.parse(iso) / 1000);

type LinkCollection = 'pages' | 'news' | 'calendar' | 'institutions' | 'documents' | 'topics';
type LinkKind = 'record' | 'internal' | 'external' | 'none';
type LinkState = 'published' | 'unpublished' | 'missing';

interface LinkRecord {
  collection: LinkCollection;
  id: string;
  title: string;
  url: string;
  state?: 'published' | 'unpublished';
  document?: Record<string, unknown>;
}

interface LinkUrlDescription {
  kind: LinkKind;
  type: LinkCollection | null;
  title: string | null;
  host: string | null;
  state: LinkState | null;
}

const pageRecord = (
  id: string,
  title: string,
  permalink: string,
  meta_description: string,
  created: string,
  lang: 'lt' | 'en' = 'lt',
): LinkRecord => ({
  collection: 'pages',
  id,
  title,
  url: `https://www.vusa.lt/${lang}/${permalink}`,
  document: {
    id,
    title,
    permalink,
    meta_description,
    lang,
    tenant_id: 1,
    tenant_name: 'VU SA',
    tenant_shortname: 'VU SA',
    is_active: true,
    created_at: unix(created),
  },
});

const newsRecord = (
  id: string,
  title: string,
  permalink: string,
  short: string,
  published: string,
  tenant: { id: number; name: string; host: string } = {
    id: 1,
    name: 'VU SA',
    host: 'www.vusa.lt',
  },
  lang: 'lt' | 'en' = 'lt',
): LinkRecord => ({
  collection: 'news',
  id,
  title,
  url: `https://${tenant.host}/${lang === 'lt' ? 'lt/naujiena' : 'en/news'}/${permalink}`,
  document: {
    id,
    title,
    short,
    permalink,
    publish_time: unix(published),
    draft: false,
    lang,
    tenant_id: tenant.id,
    tenant_name: tenant.name,
    tenant_shortname: tenant.name,
    created_at: unix(published),
  },
});

const calendarRecord = (
  id: string,
  title: string,
  title_en: string,
  permalink: string,
  start: string,
  end?: string,
): LinkRecord => ({
  collection: 'calendar',
  id,
  title,
  url: `https://www.vusa.lt/lt/kalendorius/2026/${permalink}`,
  document: {
    id,
    title,
    title_lt: title,
    title_en,
    date: unix(start),
    ...(end ? { end_date: unix(end) } : {}),
    lang: 'lt',
    tenant_id: 1,
    tenant_name: 'VU SA',
  },
});

const institutionRecord = (
  id: string,
  name_lt: string,
  name_en: string,
  short_name_lt: string,
  alias: string,
  email: string,
  typeTitle: string,
  tenant: { id: number; shortname: string; host: string } = {
    id: 1,
    shortname: 'VU SA',
    host: 'www.vusa.lt',
  },
): LinkRecord => ({
  collection: 'institutions',
  id,
  title: name_lt,
  url: `https://${tenant.host}/lt/kontaktai/id/${id}`,
  document: {
    id,
    name_lt,
    name_en,
    short_name_lt,
    alias,
    email,
    tenant_id: tenant.id,
    tenant_shortname: tenant.shortname,
    type_titles_lt: [typeTitle],
    is_active: true,
    created_at: unix('2025-09-01T08:00:00Z'),
  },
});

const documentRecord = (
  id: string,
  title: string,
  code: string,
  content_type: string,
  summary: string,
  institution_name_lt: string,
  date: string,
): LinkRecord => {
  const url = `https://www.vusa.lt/d/${code}`;

  return {
    collection: 'documents',
    id,
    title,
    url,
    document: {
      id,
      title,
      content_type,
      summary,
      language: 'lt',
      institution_name_lt,
      tenant_shortname: 'VU SA',
      document_date: unix(date),
      document_year: date.slice(0, 4),
      anonymous_url: url,
      is_active: true,
      created_at: unix(date),
    },
  };
};

const linkRecords: LinkRecord[] = [
  pageRecord(
    '1',
    'Stipendijos',
    'stipendijos',
    'Skatinamosios, socialinės ir vienkartinės stipendijos VU studentams.',
    '2026-02-10T09:00:00Z',
  ),
  pageRecord(
    '2',
    'Socialinės stipendijos',
    'socialines-stipendijos',
    'Kam skiriamos socialinės stipendijos ir kaip pateikti prašymą.',
    '2026-02-14T10:00:00Z',
  ),
  pageRecord(
    '3',
    'Studijų kokybė',
    'studiju-kokybe',
    'Kur kreiptis dėl studijų kokybės ar akademinių klausimų.',
    '2026-01-22T11:30:00Z',
  ),
  {
    collection: 'pages',
    id: '4',
    title: 'Juodraštis',
    url: 'https://www.vusa.lt/lt/juodrastis',
    state: 'unpublished',
  },
  pageRecord(
    '11',
    'Social grants',
    'social-grants',
    'Who can receive a social grant and how to apply.',
    '2026-02-15T10:00:00Z',
    'en',
  ),
  pageRecord(
    '12',
    'Quality of studies',
    'quality-of-studies',
    'Where to turn with questions about your studies.',
    '2026-01-23T11:30:00Z',
    'en',
  ),
  newsRecord(
    '1',
    'Prasideda socialinių stipendijų prašymų teikimas',
    'socialiniu-stipendiju-prasymai',
    'Prašymus galima teikti per Valstybinio studijų fondo sistemą.',
    '2026-02-02T09:00:00Z',
  ),
  newsRecord(
    '2',
    'Atviras kvietimas į VU SA mentorių programą',
    'kvietimas-i-mentoriu-programa',
    'Tapk pirmakursių kuratoriumi ir padėk jiems įsilieti į studijas.',
    '2026-03-04T10:30:00Z',
  ),
  newsRecord(
    '3',
    'VU SA MIF studentų atstovų rinkimai',
    'mif-atstovu-rinkimai',
    'Kandidatų registracija atvira iki kovo 20 d.',
    '2026-03-10T08:00:00Z',
    { id: 3, name: 'VU SA MIF', host: 'mif.vusa.lt' },
  ),
  newsRecord(
    '11',
    'Applications for social grants are open',
    'social-grant-applications',
    'Apply through the State Studies Foundation.',
    '2026-02-02T09:30:00Z',
    undefined,
    'en',
  ),
  newsRecord(
    '12',
    'Join the VU SR mentor programme',
    'mentor-programme',
    'Help first-year students settle in.',
    '2026-03-04T11:00:00Z',
    undefined,
    'en',
  ),
  calendarRecord(
    '1',
    'Pirmakursių stovykla',
    'Freshers camp',
    'pirmakursiu-stovykla',
    '2026-08-25T07:00:00Z',
    '2026-08-27T12:00:00Z',
  ),
  calendarRecord(
    '2',
    'VU SA ataskaitinė-rinkiminė konferencija',
    'VU SR Reporting and Election Conference',
    'vu-sa-konferencija',
    '2026-05-16T07:00:00Z',
  ),
  institutionRecord(
    'institution-1',
    'VU SA parlamentas',
    'VU SR Parliament',
    'Parlamentas',
    'parlamentas',
    'parlamentas@vusa.lt',
    'Studentų atstovų institucija',
  ),
  institutionRecord(
    'institution-2',
    'VU SA taryba',
    'VU SR Council',
    'Taryba',
    'taryba',
    'taryba@vusa.lt',
    'Studentų atstovų institucija',
  ),
  institutionRecord(
    'institution-3',
    'MIF taryba',
    'MIF Council',
    'MIF taryba',
    'mif-taryba',
    'mif@vusa.lt',
    'Fakulteto taryba',
    { id: 3, shortname: 'VU SA MIF', host: 'mif.vusa.lt' },
  ),
  documentRecord(
    '1',
    'VU SA įstatai',
    'vu-sa-istatai',
    'Įstatai',
    'Vilniaus universiteto Studentų atstovybės įstatai.',
    'VU SA konferencija',
    '2025-05-17T09:00:00Z',
  ),
  documentRecord(
    '2',
    'VU SA darbo reglamentas',
    'darbo-reglamentas',
    'Reglamentas',
    'VU SA organų veiklos ir posėdžių tvarka.',
    'VU SA parlamentas',
    '2026-02-18T09:00:00Z',
  ),
  ...topics.map((topic): LinkRecord => ({
    collection: 'topics',
    id: String(topic.id),
    title: topic.name,
    url: `https://www.vusa.lt/lt/tema/${topic.alias}`,
  })),
];

const linkDocumentsByCollection: Record<string, Array<Record<string, unknown>>> = {};
for (const record of linkRecords) {
  if (!record.document) continue;
  (linkDocumentsByCollection[record.collection] ??= []).push(record.document);
}

const PRIMARY_VUSA_HOSTS = new Set(['vusa.lt', 'www.vusa.lt', 'vusa.test', 'www.vusa.test']);

function isVusaHost(hostname: string): boolean {
  return (
    hostname === 'vusa.lt' ||
    hostname.endsWith('.vusa.lt') ||
    hostname === 'vusa.test' ||
    hostname.endsWith('.vusa.test')
  );
}

function canonicalVusaKey(parsed: URL): string {
  const rawHost = parsed.hostname.toLowerCase();
  const host = PRIMARY_VUSA_HOSTS.has(rawHost)
    ? 'www.vusa.lt'
    : rawHost.replace(/\.vusa\.test$/, '.vusa.lt');
  const path = parsed.pathname.replace(/\/+$/, '') || '/';

  return `${host}${path}`;
}

function parseLinkUrl(value: string): URL | null {
  try {
    if (value.startsWith('/') && !value.startsWith('//')) {
      return new URL(value, 'https://www.vusa.lt');
    }

    return new URL(value.startsWith('//') ? `https:${value}` : value);
  } catch {
    return null;
  }
}

const linkRecordsByKey = new Map<string, LinkRecord>(
  linkRecords.map((record): [string, LinkRecord] => [
    canonicalVusaKey(new URL(record.url)),
    record,
  ]),
);

function describeLinkUrl(raw = ''): LinkUrlDescription {
  const trimmed = raw.trim();
  if (!trimmed || trimmed === '#') {
    return { kind: 'none', type: null, title: null, host: null, state: null };
  }

  const parsed = parseLinkUrl(trimmed);
  if (!parsed) {
    return { kind: 'internal', type: null, title: null, host: null, state: null };
  }

  const isWeb = parsed.protocol === 'http:' || parsed.protocol === 'https:';
  if (isWeb && isVusaHost(parsed.hostname.toLowerCase())) {
    const record = linkRecordsByKey.get(canonicalVusaKey(parsed));
    if (!record) {
      return { kind: 'internal', type: null, title: null, host: null, state: null };
    }
    const state = record.state ?? 'published';

    return {
      kind: 'record',
      type: record.collection,
      title: state === 'published' ? record.title : null,
      host: null,
      state,
    };
  }

  return { kind: 'external', type: null, title: null, host: parsed.hostname || null, state: null };
}

/** Multi-collection search, URL resolution and URL inspection for link-target form stories. */
export const linkRoutes: ApiRoutes = {
  ...multiSearchRoutes(linkDocumentsByCollection),
  'navigation.resolveUrl': ({ collection, id }: { collection?: string; id?: string | number }) => {
    const match = linkRecords.find(
      (record) => record.collection === collection && record.id === String(id),
    );

    return { data: { url: match?.url ?? null } };
  },
  'navigation.describeUrl': ({ url }: { url?: string }) => ({ data: describeLinkUrl(url) }),
};

interface DraftRequest {
  snapshot?: Record<string, unknown>;
  revision?: number;
}

/** What the news and page editor asks for: no waiting draft, autosaves and saves accepted, any language pairing allowed. */
export const editorRoutes: ApiRoutes = {
  'contentEditor.drafts': ({ snapshot, revision = 0 }: DraftRequest) => ({
    data: snapshot
      ? { snapshot, revision: revision + 1, updated_at: new Date().toISOString() }
      : null,
  }),
  'contentEditor.pairing': () => ({
    data: { token: 'story-token', confirmation_required: false, records: [] },
  }),
  'contentEditor.show': (_request: unknown, url: URL) => {
    const record = linkRecords.find(
      ({ collection, id }) =>
        collection === url.searchParams.get('kind') && id === url.searchParams.get('record'),
    );

    return record
      ? {
          data: {
            ...record.document,
            id: Number(record.id),
            is_active: true,
            publish_time: '2026-02-02T09:30:00Z',
            highlights: [],
            tags: [],
            content: { parts: [] },
            content_version: 'story',
            tenant: { id: 1, shortname: 'VU SA' },
          },
        }
      : { httpStatus: 404, data: null };
  },
  ...Object.fromEntries(
    ['news', 'pages'].flatMap((kind) =>
      ['store', 'update'].map((action) => [
        `contentEditor.${kind}.${action}`,
        (request: Record<string, unknown>) => ({
          data: {
            ...request,
            id: request.id ?? 99,
            permalink: request.permalink || 'nauja-nuoroda',
            content_version: 'story-saved',
          },
        }),
      ]),
    ),
  ),
};

/** The author's unsaved changes from last time, given what they changed on top of the record. */
export const unsavedDraft = (record: object, changes: Record<string, unknown>): ApiRoutes => ({
  'contentEditor.drafts': ({ snapshot, revision = 1 }: DraftRequest) => ({
    data: {
      snapshot: snapshot ?? { ...record, ...changes },
      revision: snapshot ? revision + 1 : 1,
      updated_at: snapshot ? new Date().toISOString() : '2026-12-24T12:16:00Z',
    },
  }),
});

const meeting = (
  id: string,
  institution: string,
  date: string,
  title = 'Posėdis',
  extra: Record<string, unknown> = {},
) => ({
  id,
  title,
  start_time: Date.parse(`${date.replace(' ', 'T')}:00+03:00`) / 1000,
  start_time_formatted: date,
  type: 'in-person',
  institution_ids: [`institution-${id}`],
  institution_names: [institution],
  institution_name_lt: institution,
  tenant_shortname: 'VU SA',
  tenant_shortnames: ['VU SA'],
  governance_scope: 'vusa',
  ...extra,
});

export const meetingRoutes: ApiRoutes = {
  ...searchRoutes('meetings', [
    meeting('meeting-1', 'VU SA parlamentas', '2026-10-14 19:00'),
    meeting('meeting-2', 'VU SA taryba', '2026-10-07 17:30', 'Posėdis', { type: 'remote' }),
    meeting('meeting-3', 'VU SA prezidiumas', '2026-09-30 18:00'),
    meeting('meeting-4', 'VU SA konferencija', '2026-09-26 10:00', 'Konferencija'),
    meeting('meeting-5', 'VU SA revizijos komisija', '2026-09-16 16:00'),
  ]),
  'meetings.preview': {
    data: {
      agenda_items: [
        {
          id: 'item-1',
          title: 'Dėl posėdžio darbotvarkės tvirtinimo',
          decision: null,
          type: 'informational',
        },
        { id: 'item-2', title: 'Dėl VU SA biudžeto tvirtinimo', decision: null, type: 'voting' },
        {
          id: 'item-3',
          title: 'Dėl atstovų delegavimo į Senato komisijas',
          decision: null,
          type: 'voting',
        },
      ],
      representatives: [],
    },
  },
};

const units = {
  vusa: { tenant_ids: [1], tenant_shortname: 'VU SA' },
  if: { tenant_ids: [2], tenant_shortname: 'VU SA IF' },
  mif: { tenant_ids: [3], tenant_shortname: 'VU SA MIF' },
};
type Unit = keyof typeof units;

/** `type_ids` follow `institutionTypes` in formFixtures; 3 is a study programme committee. */
const searchableInstitution = (
  id: string,
  name_lt: string,
  unit: Unit,
  typeId: number,
  typeTitle: string,
  is_active = true,
) => ({
  id,
  name_lt,
  ...units[unit],
  tenant_id: units[unit].tenant_ids[0],
  type_ids: [typeId],
  type_titles_lt: [typeTitle],
  is_active,
  created_at: unix('2025-09-01T08:00:00Z'),
});

const searchableDuty = (
  id: string,
  name_lt: string,
  institution_name_lt: string,
  unit: Unit,
  typeId: number,
  holders: string[] = [],
) => ({
  id,
  name_lt,
  institution_name_lt,
  institution_is_active: true,
  ...units[unit],
  home_tenant_id: units[unit].tenant_ids[0],
  type_ids: [typeId],
  current_user_names: holders,
  is_active: true,
  created_at: unix('2025-09-01T08:00:00Z'),
});

export const searchableInstitutions = [
  searchableInstitution('inst-1', 'MIF taryba', 'mif', 2, 'Fakulteto taryba'),
  searchableInstitution('inst-2', 'VU Senatas', 'vusa', 1, 'Studentų atstovų institucija'),
  searchableInstitution('inst-3', 'Informatikos SPK', 'mif', 3, 'Studijų programos komitetas'),
  searchableInstitution('inst-4', 'Programų sistemų SPK', 'mif', 3, 'Studijų programos komitetas'),
  searchableInstitution('inst-5', 'Duomenų mokslo SPK', 'mif', 3, 'Studijų programos komitetas'),
  searchableInstitution('inst-6', 'Istorijos SPK', 'if', 3, 'Studijų programos komitetas'),
  searchableInstitution('inst-7', 'IF taryba', 'if', 2, 'Fakulteto taryba'),
  searchableInstitution('inst-8', 'VU SA MIF', 'mif', 5, 'VU SA padalinys'),
  searchableInstitution('inst-9', 'Senato studijų komisija', 'vusa', 4, 'Senato komisija', false),
];

/** What every picker in a form story searches, unless the story brings its own `multi_search`. */
export const peopleRoutes: ApiRoutes = {
  ...multiSearchRoutes({
    institutions: searchableInstitutions,
    duties: [
      searchableDuty('duty-1', 'Studentų atstovas', 'MIF taryba', 'mif', 2, [
        'Ieva Petrauskaitė',
        'Jonas Kazlauskas',
      ]),
      searchableDuty('duty-2', 'Pirmininkas', 'VU SA MIF', 'mif', 4, ['Ieva Petrauskaitė']),
      searchableDuty('duty-3', 'Parlamento narys', 'VU SA parlamentas', 'vusa', 1, [
        'Jonas Kazlauskas',
      ]),
      searchableDuty('duty-4', 'Akademinio proceso koordinatorius', 'VU SA MIF', 'mif', 3),
      searchableDuty('duty-5', 'Studentų atstovas', 'IF taryba', 'if', 2),
    ],
    meetings: [
      meeting('meeting-1', 'MIF taryba', '2026-06-12 18:00', 'Rinkiminis posėdis', {
        institution_id: 'inst-1',
      }),
      meeting('meeting-2', 'MIF taryba', '2027-06-11 17:00', 'Ataskaitinis posėdis', {
        institution_id: 'inst-1',
      }),
      meeting(
        'meeting-3',
        'VU SA konferencija',
        '2026-05-16 10:00',
        'Ataskaitinė-rinkiminė konferencija',
        { institution_id: 'inst-conference' },
      ),
    ],
  }),
  'users.search': (_request: unknown, url: URL) => {
    const matching = <T extends { name: string }>(rows: T[]) =>
      rows.filter(({ name }) =>
        name
          .toLocaleLowerCase('lt')
          .includes((url.searchParams.get('search') ?? '').toLocaleLowerCase('lt')),
      );
    const former = matching([
      {
        id: 'user-former',
        name: 'Ieva Buvusi',
        profile_photo_path: null,
        is_former: true,
        last_term_year: 2024,
      },
    ]);

    return {
      data: [...matching(people), ...(url.searchParams.has('include_former') ? former : [])],
      meta: { former_count: former.length },
    };
  },
  'duties.cadences': {
    data: cadences.map((cadence, index) => ({ ...cadence, is_current: index === 0 })),
  },
};
