import { usePage as useInertiaPage } from '@inertiajs/vue3';
import { computed, defineComponent, h, onBeforeUnmount, shallowRef, type Component } from 'vue';

import type { DirectoryEntry, FileEntry } from '@/Components/FileManager/types';
import type { ReservationCart, ReservationTableRow } from '@/Components/Reservations/types';
import { getCollectionFacetConfig } from '@/Search/admin/Config/collectionFacetConfig';

import { adminPage, everyWorkspace } from './adminPageStory';
import { analyticsRoutes, multiSearchRoutes } from './apiFixtures';
import { defaultPageProps } from './defaultPageProps';
import type { ApiRoutes } from './emptyApi';
import { usePage } from './inertia.storybook';
import { renderPage } from './renderPage';
import type { route as mockRoute } from './route';
import { answerSearch, type SearchParams } from './searchAnswer';

export const at = (days: number, hours = 0) =>
  new Date(Date.now() + (days * 24 + hours) * 3_600_000).toISOString();
export const dayAt = (days: number) => at(days).slice(0, 10);
const seconds = (iso: string) => Math.floor(Date.parse(iso) / 1000);
const instant = (days: number) => seconds(at(days));
const stamps = { created_at: '2025-11-18T10:00:00Z', updated_at: '2025-11-21T12:00:00Z' };
const indexed = { created_at: seconds(stamps.created_at), updated_at: seconds(stamps.updated_at) };
const image = (number: number) => `/images/placeholders/foto${number}.jpg`;
const storyUser = { id: 'storybook-reader', name: 'Austė Pavyzdė', email: 'auste@example.test' };

export const tenant = { id: 1, shortname: 'VU SA', type: 'pagrindinis' };
export const tenantScope = { defaultTenantShortnames: [tenant.shortname] };
const tenantSearch = {
  tenant_id: tenant.id,
  tenant_ids: [tenant.id],
  tenant_name: 'Vilniaus universiteto Studentų atstovybė',
  tenant_shortname: tenant.shortname,
};

export const trashQuery = { showDeleted: 'true' };
export const noMatchQuery = { q: 'žvaigždėlapis', search: 'žvaigždėlapis' };
export const collectionStates = {
  results: 'Sąrašas',
  loading: 'Įkeliama',
  empty: 'Tuščias sąrašas',
  noMatch: 'Nėra atitikmenų',
  reader: 'Skaitytojas',
  trash: 'Šiukšliadėžė',
};

interface CollectionOptions<State extends string> {
  routeName: string;
  collection: string;
  entity?: string;
  states: Record<State, string>;
  initial: NoInfer<State>;
  props: (state: State) => Record<string, unknown>;
  routes?: (state: State) => ApiRoutes;
  trashRows?: readonly TrashRow[];
  query?: (state: State) => Record<string, string | undefined>;
  readOnly?: (state: State) => boolean;
  rememberedSort?: string;
  sharedProps?: (state: State) => Record<string, unknown>;
}

const storybookParams = new Set(['id', 'viewMode', 'args', 'globals', 'shortcuts', 'refId']);

export function resetCollectionState(collection: string) {
  const extraStorage =
    collection === 'files'
      ? [
          'fileManager-view',
          'fileManager-foldersCollapsed',
          'fileManager-starredFiles',
          'fileManager-starred',
        ]
      : collection === 'documents'
        ? ['documents-layout']
        : [];
  const user = useInertiaPage().props.auth?.user?.id ?? 'guest';
  const base = new URL(window.location.href);
  for (const key of [...base.searchParams.keys()]) {
    if (!storybookParams.has(key)) base.searchParams.delete(key);
  }

  const clearStorage = () => {
    localStorage.removeItem(`collection-filters:${user}:${base.pathname}`);
    localStorage.removeItem(`admin-collection-view:${user}:${collection}`);
    localStorage.removeItem(`admin-collection-filters:${user}:${collection}`);
    extraStorage.forEach((key) => localStorage.removeItem(key));
  };

  clearStorage();
  onBeforeUnmount(() => {
    clearStorage();
    window.history.replaceState(window.history.state, '', base);
  });

  return (query: Record<string, string | undefined>) => {
    const url = new URL(base);
    for (const [key, value] of Object.entries(query)) {
      if (value !== undefined) url.searchParams.set(key, value);
    }
    window.history.replaceState(window.history.state, '', url);
  };
}

export function collectionStory<State extends string>(
  page: Component,
  options: CollectionOptions<State>,
) {
  const {
    routeName,
    collection,
    entity,
    states,
    initial,
    props,
    routes,
    trashRows = [],
    query,
    sharedProps,
    rememberedSort,
    readOnly = (state) => state === 'reader',
  } = options;
  const current = shallowRef<State>(initial);
  const reader = computed(() => readOnly(current.value));
  const member = computed(() => current.value === 'member');
  const defaults = defaultPageProps();
  const editable = {
    ...(entity && { [entity]: true }),
    ...(collection === 'resources' && { reservation: true }),
  };
  const pageProps = {
    auth: {
      ...defaults.auth,
      user: { ...defaults.auth?.user, ...storyUser },
      can: {
        index: { ...(entity && { [entity]: true }) },
        get create() {
          return reader.value ? { ...(entity && { [entity]: false }) } : editable;
        },
        get forceDelete() {
          return reader.value || member.value ? {} : editable;
        },
      },
    },
    adminNavigation: {
      get workspaces() {
        if (!reader.value && !member.value) return everyWorkspace;

        return everyWorkspace.map((workspace) => ({
          ...workspace,
          createActions: member.value
            ? workspace.createActions.filter((action) => action.key === 'new_reservation')
            : [],
          sections: workspace.sections.map((section) => ({ ...section, collectionActions: [] })),
        }));
      },
    },
  };
  const stage = adminPage({ routeName, pageProps });
  const Page = defineComponent({
    inheritAttrs: false,
    props: { storyState: { type: String, required: true } },
    setup({ storyState }) {
      const state = storyState as State;
      current.value = state;
      const setQuery = resetCollectionState(collection);
      setQuery(
        query?.(state) ??
          (state === 'trash' ? trashQuery : state === 'noMatch' ? noMatchQuery : {}),
      );

      // Database lists fetch over their initial Inertia rows when restoring a remembered sort.
      if (state === 'loading' && rememberedSort) {
        const user = useInertiaPage().props.auth?.user?.id ?? 'guest';
        localStorage.setItem(
          `collection-filters:${user}:${window.location.pathname}`,
          new URLSearchParams({ sort: rememberedSort }).toString(),
        );
      }

      if (collection === 'files') localFileThumbnails();
      const inheritedPage = usePage.getMockImplementation();
      if (sharedProps && inheritedPage) {
        usePage.mockImplementation(() => {
          const inherited = inheritedPage();
          return { ...inherited, props: { ...inherited.props, ...sharedProps(state) } };
        });
      }
      onBeforeUnmount(() => {
        if (sharedProps && inheritedPage) usePage.mockImplementation(inheritedPage);
      });

      return () => h(page, props(state));
    },
  });

  return {
    ...stage,
    parameters: { ...stage.parameters, controls: { include: ['state'] } },
    args: { state: initial },
    argTypes: {
      state: { control: { type: 'select' as const, labels: states }, options: Object.keys(states) },
    },
    render: renderPage<{ state: State }>(Page, {
      props: ({ state }) => ({ storyState: state }),
      apiRoutes: ({ state }) => ({
        ...routes?.(state),
        ...recordAbilities(readOnly(state)),
        '/mock/api.v1.admin.trash.abilities': (_, url) => {
          const ids = new Set((url.searchParams.get('ids') ?? '').split(','));
          const eligible = readOnly(state)
            ? []
            : trashRows.filter((row) => ids.has(String(row.id)));
          return {
            data: Object.fromEntries(
              eligible.map((row) => [
                row.id,
                {
                  restore: true,
                  forceDelete: row.force_delete_blocked_reason == null,
                },
              ]),
            ),
          };
        },
        ...analyticsRoutes,
        '/mock/api.v1.admin.analytics.views': (_, url) => ({
          data: {
            available: true,
            views: readOnly(state)
              ? {}
              : Object.fromEntries(
                  url.searchParams.getAll('ids[]').map((id, index) => [id, 84 + 23 * index]),
                ),
          },
        }),
      }),
    }),
  };
}

function recordAbilities(reader: boolean): ApiRoutes {
  return {
    '/mock/api.v1.admin.recordAbilities': (_, url) => ({
      data: Object.fromEntries(
        (url.searchParams.get('ids') ?? '')
          .split(',')
          .filter(Boolean)
          .map((id) => [
            id,
            {
              update: !reader,
              delete: !reader,
              recordMeeting: !reader,
              reportActivity: !reader,
              isInternal: false,
            },
          ]),
      ),
    }),
  };
}

export function searchCollection(
  collection: string,
  rows: Record<string, unknown>[],
  state: string,
  trash: DatabaseRow[] = [],
): ApiRoutes {
  const hits = state === 'empty' ? [] : rows;
  return {
    ...multiSearchRoutes({ [collection]: hits }),
    multi_search:
      state === 'loading'
        ? 'pending'
        : ({ searches = [] }: { searches?: SearchParams[] }) => ({
            results: searches.map((params) =>
              answerSearch(hits, {
                ...params,
                query_by: getCollectionFacetConfig(collection)?.queryBy ?? params.query_by,
              }),
            ),
          }),
    '/mock/api.v1.admin.trash.index': (_, url) => databaseAnswer(trash, url),
  };
}

interface TrashRow {
  id: string | number;
  force_delete_blocked_reason?: string | null;
}

const trashAbilities = { restore: true, forceDelete: true };

const trashed = <Row extends object>(row: Row, blockedReason: string | null = null) => ({
  ...row,
  deleted_at: at(-3),
  force_delete_blocked_reason: blockedReason,
});

export function paginated<Row>(data: Row[]) {
  return {
    data,
    meta: {
      total: data.length,
      per_page: 50,
      current_page: 1,
      last_page: 1,
      from: data.length ? 1 : null,
      to: data.length || null,
    },
  };
}

interface DatabaseRow {
  title?: string | { lt?: string };
  name?: string | { lt?: string };
  name_lt?: string;
}

type RowFacets<Row> = (row: Row) => Record<string, string | string[]>;

function databaseAnswer<Row extends DatabaseRow>(
  rows: Row[],
  url: URL,
  rowFacets?: RowFacets<Row>,
) {
  const needle = (url.searchParams.get('search') ?? '').trim().toLocaleLowerCase('lt');
  const matched = rows.filter((row) => {
    const title =
      typeof row.title === 'string'
        ? row.title
        : (row.title?.lt ??
          (typeof row.name === 'string' ? row.name : row.name?.lt) ??
          row.name_lt ??
          '');
    return title.toLocaleLowerCase('lt').includes(needle);
  });
  const facets: Record<string, Record<string, number>> = {};
  const filters = rowFacets && rows[0] ? rowFacets(rows[0]) : {};
  for (const field of Object.keys(filters)) {
    const selected = [url.searchParams.get(field), ...url.searchParams.getAll(`${field}[]`)].filter(
      Boolean,
    );
    const counts: Record<string, number> = {};
    for (const row of matched) {
      const values = [rowFacets?.(row)[field] ?? []].flat();
      for (const value of values) counts[value] = (counts[value] ?? 0) + 1;
    }
    facets[field] = counts;
    if (selected.length)
      matched.splice(
        0,
        matched.length,
        ...matched.filter((row) =>
          [rowFacets?.(row)[field] ?? []].flat().some((value) => selected.includes(value)),
        ),
      );
  }

  const sorting = JSON.parse(url.searchParams.get('sorting') ?? '[]') as {
    id: string;
    desc: boolean;
  }[];
  const sort = sorting[0];
  if (sort) {
    const valueOf = (row: Row) => {
      const value = (row as Record<string, unknown>)[sort.id];
      return typeof value === 'object' && value !== null && 'lt' in value
        ? String(value.lt)
        : String(value ?? '');
    };
    matched.sort(
      (a, b) =>
        valueOf(a).localeCompare(valueOf(b), 'lt', { numeric: true }) * (sort.desc ? -1 : 1),
    );
  }

  const { meta } = paginated(matched);
  const perPage = Number(url.searchParams.get('per_page') ?? meta.per_page);
  return { data: { ...meta, items: matched.slice(0, perPage), per_page: perPage, facets } };
}

export function databaseCollection<Row extends DatabaseRow>(
  collection: string,
  rows: Row[] | 'pending',
  facets?: RowFacets<Row>,
): ApiRoutes {
  return {
    [`/mock/api.v1.admin.${collection}.index`]:
      rows === 'pending' ? 'pending' : (_, url) => databaseAnswer(rows, url, facets),
  };
}

function news(
  id: string,
  title: string,
  permalink: string,
  days: number,
  draft: boolean,
  photo: number,
) {
  const publish_time = instant(days);
  return {
    ...indexed,
    ...tenantSearch,
    id,
    title,
    permalink,
    draft,
    publish_time,
    short: 'Susipažink su programa ir išsirink dirbtuves, kuriose nori dalyvauti.',
    image: image(photo),
    year: new Date(publish_time * 1000).getFullYear(),
    lang: 'lt',
    important: false,
    tag_names: ['Studijos'],
  };
}

export const newsRows = [
  news('news-1', 'Atsiveria vakarinė skaitykla', 'vakaro-skaitykla', -8, false, 1),
  news('news-2', 'Kviečiame į užrašų mainus', 'uzrasu-mainai', 6, false, 2),
  news('news-3', 'Rengiame studijų įgūdžių savaitę', 'studiju-igudziu-savaite', -1, true, 3),
];
export const newsTrash = [
  trashed({
    ...news('news-4', 'Pavasario pažintinis žygis', 'pavasario-zygis', -100, false, 4),
    abilities: trashAbilities,
  }),
];

function sitePage(id: string, title: string, permalink: string, is_active: boolean) {
  return {
    ...indexed,
    ...tenantSearch,
    id,
    title,
    permalink,
    is_active,
    lang: 'lt',
    tag_names: [],
    meta_description: 'Sužinok, kur kreiptis ir ką pasiruošti.',
  };
}

export const pageRows = [
  sitePage('page-1', 'Akademinių atostogų gidas', 'akademines-atostogos', true),
  sitePage('page-2', 'Klausimai prieš pirmą sesiją', 'pirma-sesija', false),
];
export const pageTrash = [
  trashed({
    ...sitePage('page-3', 'Senasis bibliotekų žemėlapis', 'biblioteku-zemelapis', false),
    abilities: trashAbilities,
  }),
];

function banner(id: number, title: string, link_url: string, is_active: number) {
  return {
    ...stamps,
    id,
    title,
    link_url,
    is_active,
    order: id,
    tenant_id: tenant.id,
    tenant,
    lang: 'lt',
    image_url: image(id),
    deleted_at: null,
  };
}

export const bannerRows = [
  banner(1, 'Pasitikrink konsultacijų laiką', '/lt/konsultacijos', 1),
  banner(2, 'Išsirink pavasario dirbtuves', '/lt/dirbtuves', 0),
];
export const bannerTrash = [
  trashed(banner(3, 'Pratęstas skaityklos darbo laikas', '/lt/skaitykla', 0)),
];

function quickLink(
  id: number,
  text: string,
  link: string,
  is_active: boolean,
  is_important: boolean,
) {
  return {
    ...stamps,
    id,
    text,
    link,
    is_active,
    is_important,
    icon: null,
    order: id,
    tenant_id: tenant.id,
    lang: 'lt',
    deleted_at: null,
  };
}

export const quickLinkRows = [
  quickLink(1, 'Rask atstovą', '/lt/atstovai', true, true),
  quickLink(2, 'Užduok klausimą apie studijas', '/lt/klausimai', true, false),
  quickLink(3, 'Registruokis į konsultaciją', '/lt/konsultacija', false, false),
];
export const quickLinkTrash = [
  trashed(quickLink(4, 'Užpildyk skaityklos apklausą', '/lt/skaityklos-apklausa', false, false)),
];

const eventType = { id: 1, name: 'Dirbtuvės', slug: 'dirbtuves' };
export const eventTypes = [eventType];
const dateTime = (iso: string, length: 16 | 19 = 16) => iso.slice(0, length).replace('T', ' ');

function event(
  id: number,
  title: string,
  slug: string,
  days: number,
  is_draft: boolean,
  typed: boolean,
) {
  return {
    created_at: dateTime(stamps.created_at, 19),
    updated_at: dateTime(stamps.updated_at, 19),
    id,
    title: { lt: title, en: '' },
    permalink: { lt: slug, en: '' },
    description: { lt: 'Atsinešk užrašus, kuriuos norėtum aptarti.', en: '' },
    location: { lt: 'Mažoji skaitykla', en: '' },
    organizer: { lt: tenant.shortname, en: '' },
    date: dateTime(at(days)),
    end_date: dateTime(at(days, 2)),
    is_remote: false,
    is_all_day: false,
    is_international: false,
    is_draft,
    hero_style: 'card',
    main_image_url: image(id),
    main_image_media: null,
    tenant_id: tenant.id,
    tenant,
    event_type_id: typed ? eventType.id : null,
    event_type: typed ? eventType : null,
    deleted_at: null,
  };
}

export const eventRows = [
  event(1, 'Užrašų tvarkymo dirbtuvės', 'uzrasu-dirbtuves', 9, false, true),
  event(2, 'Atvira skaityklos popietė', 'skaityklos-popiete', -6, false, false),
  event(3, 'Pasiruošimas pirmam pristatymui', 'pirmas-pristatymas', 15, true, true),
];
export const eventTrash = [
  trashed(event(4, 'Vakarinis skaitymo klubas', 'skaitymo-klubas', -35, false, false)),
];

const institutionNames = [
  ['Studijų prieinamumo komisija', 'no_activity'],
  ['Bibliotekų taryba', 'healthy'],
  ['Studijų krūvio darbo grupė', 'approaching'],
  ['Bendrabučių gyventojų taryba', 'overdue'],
  ['Aplinkos studijų komitetas', 'covered_by_upcoming_meeting'],
  ['Studentų gerovės komisija', 'covered_by_check_in'],
  ['Mokslo komunikacijos grupė', 'recent_check_in'],
] as const;

export const institutionRows = institutionNames.map(([name_lt, activity_status], index) => {
  const id = `institution-${index + 1}`;
  return {
    ...indexed,
    ...tenantSearch,
    id,
    name_lt,
    activity_status,
    type_titles_lt: ['Studentų atstovų institucija'],
    type_titles: ['Studentų atstovų institucija'],
    type_ids: [1],
    institution_ids: [id],
    is_active: true,
    is_archived: false,
    members_total: index + 2,
    current_user_names: [],
    duty_names: ['Studentų atstovas'],
  };
});

export const institutionTrash = [
  {
    ...trashed({
      ...institutionRows[0],
      id: 'institution-8',
      name_lt: 'Laikinoji skaityklų komisija',
      is_active: false,
      is_archived: true,
    }),
    activity_status: null,
    force_delete_blocked_reason: 'Pirmiausia pašalink su šia institucija susietus pasitikrinimus.',
  },
];

const institutionContext = {
  institution_id: institutionRows[1]!.id,
  institution_ids: [institutionRows[1]!.id],
  institution_name_lt: institutionRows[1]!.name_lt,
  institution_type_ids: [1],
  tenant_ids: [tenant.id],
  tenant_shortnames: [tenant.shortname],
};

function meetingOutcome(status: 'complete' | 'incomplete' | 'no_items') {
  const complete = status === 'complete';
  return {
    completion_status: status,
    vote_alignment_status: complete ? 'all_match' : 'neutral',
    outcome_aligned: complete ? 2 : 0,
    outcome_misaligned: 0,
    outcome_mixed: 0,
    outcome_unknown: status === 'incomplete' ? 1 : 0,
    outcome_positive: 0,
    outcome_negative: 0,
    outcome_neutral: 0,
    outcome_discussed: status === 'no_items' ? 0 : 1,
    outcome_deferred: status === 'incomplete' ? 1 : 0,
  };
}

function meeting(
  id: string,
  title: string,
  days: number,
  status: 'complete' | 'incomplete' | 'no_items',
  type: string,
) {
  const date = new Date(at(days));
  return {
    ...indexed,
    ...institutionContext,
    ...meetingOutcome(status),
    id,
    title,
    type,
    start_time: seconds(date.toISOString()),
    start_time_formatted: dateTime(date.toISOString()),
    year: date.getFullYear(),
    month: date.getMonth() + 1,
    institution_names: [institutionContext.institution_name_lt],
    institution_type_id: 1,
    institution_type_title: 'Studentų atstovų institucija',
    inactive_institution_ids: [],
    agenda_items_count: status === 'no_items' ? 0 : 3,
    votes_count: status === 'complete' ? 2 : status === 'incomplete' ? 1 : 0,
    is_recent: true,
    user_names: [],
  };
}

export const meetingRows = [
  meeting('meeting-1', 'Skaityklų darbo laiko svarstymas', -8, 'complete', 'in-person'),
  meeting('meeting-2', 'Diskusija dėl grupinio darbo erdvių', -3, 'incomplete', 'remote'),
  meeting('meeting-3', 'Bibliotekų tarybos posėdis', 6, 'no_items', 'in-person'),
];
export const recentMeeting = {
  ...meetingOutcome('incomplete'),
  id: 'meeting-4',
  title: 'Papildomos skaityklos aptarimas',
  start_time: instant(-1),
  type: 'email',
  institution_ids: institutionContext.institution_ids,
  institution_name_lt: institutionContext.institution_name_lt,
  institution_name_en: '',
  tenant_shortname: tenant.shortname,
  agenda_items_count: 3,
};
export const meetingTrash = [
  trashed({
    ...meeting('meeting-5', 'Pakartotinis darbo grupės susitikimas', -22, 'no_items', 'remote'),
    abilities: trashAbilities,
  }),
];

const agendaTypes = [
  ['Ilgesnis skaityklos darbo laikas', 'voting'],
  ['Lankytojų apklausos rezultatai', 'informational'],
  ['Rakinamos spintelės skaitytojams', 'deferred'],
  ['Pertrauka', 'break'],
  ['Atskiras įėjimas į skaityklą', 'withdrawn'],
] as const;

export const agendaRows = agendaTypes.map(([title, type], index) => {
  const parent = meetingRows[0]!;
  const voted = type === 'voting';
  return {
    ...indexed,
    ...institutionContext,
    id: `agenda-${index + 1}`,
    title,
    type,
    template: 'none',
    institution_type_ids: [1],
    order: index + 1,
    is_private: index === 4,
    brought_by_students: voted,
    meeting_id: parent.id,
    meeting_title: parent.title,
    meeting_start_time: parent.start_time,
    meeting_start_time_formatted: parent.start_time_formatted,
    meeting_year: parent.year,
    meeting_month: parent.month,
    description: voted ? 'Svarstėme, kaip pratęsti skaityklos darbo laiką per sesiją.' : '',
    student_vote: voted ? 'positive' : null,
    decision: voted ? 'positive' : null,
    student_benefit: voted ? 'positive' : null,
    is_consensus: false,
    vote_alignment_status: voted ? 'match' : 'neutral',
    student_position: voted ? 'Skaitykla turėtų dirbti ilgiau per sesiją.' : null,
    has_student_position: voted,
    votes_count: voted ? 1 : 0,
    main_vote_exists: voted,
    has_student_vote: voted,
    has_decision: voted,
    has_student_benefit: voted,
    is_complete: type !== 'deferred',
    vote_matches: voted,
    vote_mismatches: false,
  };
});

function resource(
  id: string,
  name_lt: string,
  category: string,
  capacity: number,
  is_reservable: boolean,
  photo: number,
) {
  return {
    ...indexed,
    ...tenantSearch,
    id,
    name_lt,
    capacity,
    is_reservable,
    category_id: photo,
    category_name: category,
    category_name_lt: category,
    description_lt: 'Dėl atsiėmimo laiko susitark su išteklių administratoriumi.',
    location: 'Mažoji skaitykla',
    image_url: image(photo),
  };
}

const facultyTenant = { id: 3, shortname: 'VU SA MIF' };

export const resourceRows = [
  resource('resource-1', 'Nešiojamas projektorius', 'Vaizdo technika', 2, true, 1),
  {
    ...resource('resource-2', 'Belaidis mikrofonas', 'Garso technika', 4, true, 2),
    tenant_id: facultyTenant.id,
    tenant_ids: [facultyTenant.id],
    tenant_name: 'VU SA Matematikos ir informatikos fakultete',
    tenant_shortname: facultyTenant.shortname,
  },
  resource('resource-3', 'Skaityklos spausdintuvas', 'Biuro technika', 1, false, 3),
];

export const resourceAvailability: ApiRoutes = {
  '/mock/api.v1.admin.resources.availability': {
    data: Object.fromEntries(
      resourceRows.slice(0, 2).map((row, index) => [
        row.id,
        {
          id: row.id,
          capacity: row.capacity,
          is_reservable: row.is_reservable,
          lowestCapacityAtDateTimeRange: index === 0 ? 1 : 0,
          strictLowestCapacityAtDateTimeRange: index === 0 ? 1 : 0,
          reservations: [],
          discrepancies: [],
        },
      ]),
    ),
  },
};

const participant = { ...storyUser, profile_photo_path: null };
const secondParticipant = {
  id: 'participant-2',
  name: 'Marius Pavyzdys',
  email: null,
  profile_photo_path: null,
};
type ReservationState = ReservationTableRow['resources'][number]['pivot']['state'];

const pivotStatuses = {
  created: { tagType: 'info', description: 'Laukia administratoriaus patvirtinimo.' },
  reserved: { tagType: 'success', description: 'Išteklius rezervuotas ir laukia atsiėmimo.' },
  lent: { tagType: 'warning', description: 'Išteklius išduotas.' },
  returned: { tagType: 'success', description: 'Išteklius grąžintas.' },
  rejected: { tagType: 'error', description: 'Administratorius atmetė prašymą.' },
  cancelled: { tagType: 'error', description: 'Rezervacija atšaukta.' },
} satisfies Record<ReservationState, { tagType: string; description: string }>;

function reservation(
  id: string,
  name: string,
  days: number,
  states: ReservationState[],
  manager: boolean,
  canRemove = true,
): ReservationTableRow {
  const start_time = at(days);
  const end_time = at(days, 3);
  const isParticipant = !manager || id === 'reservation-1';
  return {
    ...stamps,
    id,
    name,
    start_time,
    end_time,
    description: 'Įrangą naudosime atviroje skaityklos popietėje.',
    users: [isParticipant ? participant : secondParticipant],
    merge: { keep: manager, remove: manager && canRemove },
    resources: states.map((state, index) => {
      const row = resourceRows[index]!;
      const canManage = manager && row.tenant_id === tenant.id;
      return {
        id: row.id,
        name: row.name_lt,
        tenant: { id: row.tenant_id, shortname: row.tenant_shortname },
        pivot: {
          id: Number(id.slice(-1)) * 10 + index,
          reservation_id: id,
          resource_id: row.id,
          start_time,
          end_time,
          quantity: index + 1,
          state,
          returned_at: state === 'returned' ? end_time : null,
          updated_at: stamps.updated_at,
          state_properties: pivotStatuses[state],
          approvable: canManage,
          backtrackable: canManage && ['reserved', 'lent', 'returned'].includes(state),
          cancellable: isParticipant && (state === 'created' || state === 'reserved'),
          lendable: isParticipant && !canManage && state === 'reserved',
        },
      };
    }),
  };
}

export const managedReservationScope = (row: ReservationTableRow) => [
  ...(row.users.some((user) => user.id === storyUser.id) ? ['mine'] : []),
  ...(row.resources.some((resource) => resource.pivot.approvable) ? ['administered'] : []),
];

export const reservationRows = (manager: boolean) => [
  reservation(
    'reservation-1',
    'Skaityklos popietės įranga',
    4,
    ['created', 'reserved'],
    manager,
    false,
  ),
  reservation('reservation-2', 'Garso įranga užrašų mainams', 1, ['reserved'], manager),
  reservation('reservation-3', 'Projektorius studijų dirbtuvėms', -4, ['lent'], manager),
  reservation('reservation-4', 'Skaitytojų susitikimo įranga', -10, ['returned'], manager),
  reservation('reservation-5', 'Įranga atšauktai diskusijai', -12, ['cancelled'], manager),
  reservation('reservation-6', 'Seminaro projektorius', -15, ['rejected'], manager),
  reservation('reservation-7', 'Pavasario skaitymų projektorius', -20, ['reserved'], manager),
];

export const cartFixture: ReservationCart = {
  name: 'Skaityklos popietės įranga',
  description: null,
  start_time: Date.parse(at(4)),
  end_time: Date.parse(at(4, 3)),
  count: 2,
  problemCount: 1,
  expiresAt: at(7),
  ttlDays: 7,
  items: resourceRows.slice(0, 2).map((row, index) => ({
    id: index + 1,
    resource_id: row.id,
    name: row.name_lt,
    tenant_shortname: row.tenant_shortname,
    image_url: row.image_url,
    capacity: row.capacity,
    quantity: index + 1,
    available: index === 0 ? 1 : 0,
    problem: index === 0 ? null : 'unavailable',
  })),
};

export const mergeRecords = reservationRows(true)
  .slice(0, 2)
  .map((row) => ({
    id: row.id,
    label: row.name,
    context: row.resources.map((resource) => resource.name).join(' · '),
    photos: row.resources.map((_, index) => image(4 + index)),
  }));

export const mergePreviewRoutes: ApiRoutes = {
  '/mock/api.v1.admin.reservations.mergePreview': {
    data: {
      description: 'Projektorių ir garso įrangą atsiimsime kartu.',
      participants: [participant, secondParticipant].map(({ id, name }) => ({
        id,
        name,
        profile_photo_path: null,
        deleted: false,
      })),
      records: mergeRecords.map((record, index) => ({
        id: record.id,
        name: record.label,
        gains: [index === 0 ? secondParticipant.name : participant.name],
      })),
      preview_token: '0'.repeat(64),
    },
  },
};

export const fileRoot = 'public/files';
export const emptyFileFolder = `${fileRoot}/Nauja medžiaga`;
export const fileFolders: DirectoryEntry[] = [
  { path: `${fileRoot}/Susitikimai`, name: 'Susitikimai', type: 'directory', items: 1 },
  { path: emptyFileFolder, name: 'Nauja medžiaga', type: 'directory', items: 0 },
];
export const manyFileFolders: DirectoryEntry[] = Array.from({ length: 48 }, (_, index) => {
  const name = `padalinys-${String(index + 1).padStart(2, '0')}`;
  return { path: `${fileRoot}/${name}`, name, type: 'directory', items: index % 9 };
});
export const fileRows: FileEntry[] = [
  {
    path: `${fileRoot}/skaitykla.jpg`,
    name: 'skaitykla.jpg',
    type: 'file',
    size: 184_492,
    modified: indexed.updated_at,
    mimeType: 'image/jpeg',
    url: image(4),
  },
  {
    path: `${fileRoot}/dirbtuves.jpg`,
    name: 'dirbtuves.jpg',
    type: 'file',
    size: 396_132,
    modified: indexed.updated_at,
    mimeType: 'image/jpeg',
    url: image(5),
  },
  {
    path: `${fileRoot}/skaityklos-tvarka.pdf`,
    name: 'skaityklos-tvarka.pdf',
    type: 'file',
    size: 88_492,
    modified: indexed.updated_at,
    mimeType: 'application/pdf',
    url: '/mock/files/skaityklos-tvarka.pdf',
  },
];

const manyFileKinds = [
  ['jpg', 'image/jpeg'],
  ['pdf', 'application/pdf'],
  ['docx', 'application/msword'],
  ['jpg', 'image/jpeg'],
  ['xlsx', 'application/vnd.ms-excel'],
] as const;
/** More than one page of the list, in mixed types. */
export const manyFileRows: FileEntry[] = Array.from({ length: 64 }, (_, index) => {
  const [extension, mimeType] = manyFileKinds[index % manyFileKinds.length]!;
  const name = `${['susitikimas', 'protokolas', 'kvietimas', 'renginys'][index % 4]}-${String(index + 1).padStart(2, '0')}.${extension}`;
  return {
    path: `${fileRoot}/${name}`,
    name,
    type: 'file',
    size: 48_000 + index * 37_123,
    modified: indexed.updated_at,
    mimeType,
    url: image(index % 6),
  };
});

export const fileAbilities = (edit: boolean) => ({
  upload: edit,
  createDirectory: edit,
  deleteDirectory: edit,
  update: edit,
  delete: edit,
});

const pdfFirstPage = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 297"><path fill="#fff" d="M0 0h210v297H0z"/><path fill="#222" d="M45 30h120v8H45z"/><path fill="#999" d="M25 60h160v4H25zm0 12h160v4H25zm0 12h130v4H25zm0 24h160v4H25zm0 12h160v4H25zm0 12h90v4H25z"/></svg>')}`;

export function localFileThumbnails() {
  const browser = window as unknown as { route: typeof mockRoute };
  const original = browser.route;
  browser.route = ((name?: string, params?: Parameters<typeof mockRoute>[1], absolute?: boolean) =>
    name === 'api.v1.admin.files.thumbnail'
      ? String(params?.path).endsWith('.pdf')
        ? pdfFirstPage
        : (fileRows.find(
            (file) => typeof params?.path === 'string' && params.path.endsWith(`/${file.name}`),
          )?.url ?? image(4))
      : name === undefined
        ? original()
        : original(name, params, absolute)) as typeof mockRoute;
  onBeforeUnmount(() => {
    browser.route = original;
  });
}

export const uploadError = 'Nepavyko įkelti failo. Patikrink jo formatą.';

export function filesIn(path: string) {
  if (path === fileRoot) return fileRows;
  if (path === fileFolders[0]?.path) return [{ ...fileRows[0]!, path: `${path}/skaitykla.jpg` }];
  return [];
}

export const fileRoutes: ApiRoutes = {
  '/mock/api.v1.admin.files.index': (_, url) => {
    const path = url.searchParams.get('path') ?? fileRoot;
    const extensions = url.searchParams.get('extensions')?.split(',');
    return {
      data: {
        path,
        directories: path === fileRoot ? fileFolders : [],
        files: filesIn(path).filter(
          (file) => !extensions || extensions.includes(file.name.split('.').at(-1) ?? ''),
        ),
      },
    };
  },
  '/mock/api.v1.admin.files.search': (_, url) => ({
    data: {
      path: url.searchParams.get('path') ?? fileRoot,
      files: fileRows
        .filter((file) => file.name.includes(url.searchParams.get('q') ?? ''))
        .filter(
          (file) =>
            !url.searchParams.has('extensions') ||
            url.searchParams
              .get('extensions')
              ?.split(',')
              .includes(file.name.split('.').at(-1) ?? ''),
        )
        .map((file) => ({ ...file, directory: fileRoot })),
    },
    meta: { truncated: false },
  }),
  '/mock/api.v1.admin.files.allowedTypes': {
    data: { extensions: ['jpg', 'pdf'], accept: '.jpg,.pdf', maxSizeMB: 50 },
  },
  '/mock/api.v1.admin.files.store': {
    httpStatus: 422,
    message: uploadError,
    errors: { files: ['Šio formato failo įkelti negalima.'] },
  },
};

const documentFolder = 'Studijų medžiaga';
const protocolTitle = 'Skaityklų darbo grupės protokolas';
const date = '2025-11-18';
export const documentRows = [
  {
    ...indexed,
    institution_id: institutionContext.institution_id,
    institution_name_lt: institutionContext.institution_name_lt,
    institution_name_en: '',
    id: '41',
    title: protocolTitle,
    summary: 'Susitarėme pratęsti skaityklos darbo laiką per sesiją.',
    name: 'skaityklu-protokolas.pdf',
    tenant_shortname: tenant.shortname,
    language: 'Lietuvių',
    language_code: 'lt',
    content_type: 'Protokolas',
    content_type_category: 'Kita',
    document_date: seconds(stamps.created_at),
    document_year: '2025',
    document_date_formatted: date,
    anonymous_url: '/mock/d/skaityklu-protokolas',
    share_url: '/mock/d/skaityklu-protokolas',
    is_active: true,
    is_in_effect: true,
    sync_status: 'success',
  },
];

const folderFiles = [
  {
    id: 41,
    title: protocolTitle,
    name: 'skaityklu-protokolas.pdf',
    status: 'published',
    document_date: date,
    content_type: 'Protokolas',
    language: 'Lietuvių',
    problems: [],
    public_url: '/mock/d/skaityklu-protokolas',
    sharepoint_path: documentFolder,
  },
  {
    id: 42,
    title: 'Skaityklos lankytojų atmintinė',
    name: 'skaityklos-atmintine.pdf',
    status: 'pending',
    document_date: null,
    content_type: 'Atmintinė',
    language: 'Lietuvių',
    problems: ['document_date'],
    public_url: null,
    sharepoint_path: documentFolder,
  },
  {
    id: 43,
    title: 'Ankstesnė skaityklų darbo tvarka',
    name: 'sena-skaityklu-tvarka.pdf',
    status: 'hidden',
    document_date: date,
    content_type: 'Atmintinė',
    language: 'Lietuvių',
    problems: [],
    public_url: null,
    sharepoint_path: `${documentFolder}/Ankstesnės redakcijos`,
  },
  {
    id: 44,
    title: 'Skaityklos inventoriaus aprašas',
    name: 'inventorius.pdf',
    status: 'published',
    document_date: date,
    content_type: 'Atmintinė',
    language: 'Lietuvių',
    problems: [],
    public_url: '/mock/d/inventorius',
    sharepoint_path: `${documentFolder}/Inventorius/2026/Ruduo`,
  },
].map((row) => ({
  ...row,
  institution: {
    id: institutionContext.institution_id,
    name: institutionContext.institution_name_lt,
    tenant_shortname: tenant.shortname,
  },
  sharepoint_institution_label: institutionContext.institution_name_lt,
  sharepoint_web_url: `/mock/sharepoint/${row.id}`,
  sharepoint_modified_at: stamps.updated_at,
  removed_from_sharepoint_at: null,
  sync_status: row.status === 'published' ? 'success' : 'imported',
  sync_error_message: null,
  can: { update: true, edit_title: true },
}));

export function documentFolderRoutes(
  state: 'ready' | 'pending' | 'removed' | 'titleConflict' | 'titlesReadOnly',
): ApiRoutes {
  const endpoint = '/mock/api.v1.admin.documents.folder';
  if (state === 'pending') return { [endpoint]: 'pending' };

  const removed = { ...folderFiles[2]!, removed_from_sharepoint_at: at(-3) };
  const rows = folderFiles
    .filter((row) => state !== 'removed' || row.id !== removed.id)
    .map((row) => ({ ...row, can: { ...row.can, edit_title: state !== 'titlesReadOnly' } }));

  return {
    '/mock/api.v1.admin.documents.editTitle': () => ({
      data: { title: rows[0]!.title, version: 'version-1' },
    }),
    '/mock/api.v1.admin.documents.title': (body) => {
      if (state === 'titleConflict') {
        return {
          httpStatus: 409,
          message: 'Failas pasikeitė SharePoint. Atidaryk pavadinimo formą iš naujo.',
        };
      }

      const file = rows[0]!;
      file.title = (body as { title: string }).title;
      return { data: file };
    },
    [endpoint]: (_, url) => {
      const path = url.searchParams.get('path') ?? documentFolder;
      const show = url.searchParams.get('show');
      const type = url.searchParams.get('content_type');
      const search = (url.searchParams.get('search') ?? '').toLocaleLowerCase('lt');
      const flat = url.searchParams.get('flat') === '1';
      const scopedRows = show === 'removed' ? (state === 'removed' ? [removed] : []) : rows;
      const files = scopedRows.filter(
        (row) =>
          (show === 'removed' ||
            row.sharepoint_path === path ||
            ((flat || search) && (!path || row.sharepoint_path.startsWith(`${path}/`)))) &&
          (!show || show === 'all' || show === 'removed' || row.status === show) &&
          (!type || row.content_type === type) &&
          [row.title, row.name].some((value) => value.toLocaleLowerCase('lt').includes(search)),
      );
      const segments = path.split('/').filter(Boolean);
      return {
        data: {
          path,
          breadcrumbs: segments.map((name, index) => ({
            name,
            path: segments.slice(0, index + 1).join('/'),
          })),
          files,
          folders:
            flat || search || show === 'removed'
              ? []
              : path === documentFolder
                ? [
                    {
                      name: 'Ankstesnės redakcijos',
                      path: `${documentFolder}/Ankstesnės redakcijos`,
                      counts: { published: 0, pending: 0, hidden: 1 },
                    },
                  ]
                : path === ''
                  ? [
                      {
                        name: documentFolder,
                        path: documentFolder,
                        counts: { published: 1, pending: 1, hidden: 1 },
                      },
                    ]
                  : [],
          next_offset: null,
          content_types: search ? [] : ['Protokolas', 'Atmintinė'],
        },
      };
    },
  };
}

export const userRows = [
  {
    ...stamps,
    id: 'user-1',
    name: 'Ieva Petrauskaitė',
    email: 'ieva.petrauskaite@mif.stud.vu.lt',
    phone: '+370 612 34567',
    profile_photo_path: null,
    profile_photo_focal_point: null,
    pronouns: 'ji/jos',
    show_pronouns: true,
    is_active: 1,
    deleted_at: null,
    duties_count: 2,
    current_duties_count: 1,
    is_current: true,
    is_former: false,
    last_term_end: null,
    force_delete_blocked_reason: null,
    can_update_identity: true,
    duties: [
      {
        id: 'duty-1',
        name: 'Studentų atstovas',
        institution: {
          id: 'institution-2',
          name: 'Bibliotekų taryba',
          short_name: 'Bibliotekų taryba',
        },
        pivot: { id: 'term-1', start_date: dayAt(-320), end_date: dayAt(180) },
      },
      {
        id: 'duty-2',
        name: 'Kuratorius',
        institution: {
          id: 'institution-1',
          name: 'Studijų prieinamumo komisija',
          short_name: null,
        },
        pivot: { id: 'term-2', start_date: dayAt(-700), end_date: dayAt(-360) },
      },
    ],
  },
  {
    ...stamps,
    id: 'user-2',
    name: 'Jonas Kazlauskas',
    email: 'jonas.kazlauskas@if.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
    profile_photo_focal_point: null,
    pronouns: null,
    show_pronouns: false,
    is_active: 1,
    deleted_at: null,
    duties_count: 1,
    current_duties_count: 0,
    is_current: false,
    is_former: true,
    last_term_end: dayAt(-140),
    force_delete_blocked_reason: null,
    can_update_identity: true,
    duties: [
      {
        id: 'duty-3',
        name: 'Tarybos narys',
        institution: { id: 'institution-3', name: 'Studijų krūvio darbo grupė', short_name: null },
        pivot: { id: 'term-3', start_date: dayAt(-500), end_date: dayAt(-140) },
      },
    ],
  },
  {
    ...stamps,
    id: 'user-3',
    name: 'Miglė Jankauskaitė',
    email: 'migle.jankauskaite@fsf.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
    profile_photo_focal_point: null,
    pronouns: null,
    show_pronouns: false,
    is_active: 1,
    deleted_at: null,
    duties_count: 0,
    current_duties_count: 0,
    is_current: false,
    is_former: false,
    last_term_end: null,
    force_delete_blocked_reason: null,
    can_update_identity: false,
    duties: [],
  },
];

export const userTrash = [
  trashed(
    {
      ...userRows[1]!,
      id: 'user-4',
      name: 'Tomas Vaitkus',
      email: 'tomas.vaitkus@evaf.stud.vu.lt',
    },
    'Paskyra turi sukurtų komentarų arba problemų.',
  ),
];

export const dutyTypeOptions = [
  { id: 1, title: { lt: 'Studentų atstovai', en: 'Student representatives' } },
  { id: 2, title: { lt: 'Tarybos nariai', en: 'Council members' } },
  { id: 3, title: { lt: 'Koordinatoriai', en: 'Coordinators' } },
];

export const dutyRows = (editable = true) => [
  {
    ...stamps,
    id: 'duty-1',
    name: { lt: 'Studentų atstovas', en: 'Student representative' },
    description: { lt: '', en: '' },
    institution_id: 'institution-2',
    order: 1,
    email: 'atstovai@mif.vusa.lt',
    contacts_grouping: 'none',
    places_to_occupy: 3,
    is_active: true,
    deleted_at: null,
    dutiables_count: 2,
    current_users_count: 2,
    members_total: 3,
    can_update: editable,
    can_delete: editable,
    can_view_institution: true,
    institution: {
      id: 'institution-2',
      name: { lt: 'Bibliotekų taryba', en: 'Library Council' },
      short_name: null,
      is_active: true,
      tenant: { id: tenant.id, shortname: tenant.shortname },
    },
    types: [dutyTypeOptions[0]!],
    tenants: [{ id: tenant.id, shortname: tenant.shortname, laravel_through_key: 'institution-2' }],
  },
  {
    ...stamps,
    id: 'duty-2',
    name: { lt: 'Akademinio proceso koordinatorius', en: 'Academic Process Coordinator' },
    description: { lt: '', en: '' },
    institution_id: 'institution-1',
    order: 2,
    email: 'akademinis@mif.vusa.lt',
    contacts_grouping: 'none',
    places_to_occupy: 1,
    is_active: true,
    deleted_at: null,
    dutiables_count: 0,
    current_users_count: 0,
    members_total: 1,
    last_members: [
      {
        id: 'user-90',
        name: 'Rokas Urbonas',
        profile_photo_path: null,
        profile_photo_focal_point: null,
        end_date: '2024-11-04',
      },
    ],
    can_update: editable,
    can_delete: editable,
    can_view_institution: true,
    institution: {
      id: 'institution-1',
      name: { lt: 'Studijų prieinamumo komisija', en: 'Study Accessibility Commission' },
      short_name: null,
      is_active: true,
      tenant: { id: facultyTenant.id, shortname: facultyTenant.shortname },
    },
    types: [dutyTypeOptions[2]!],
    tenants: [
      {
        id: facultyTenant.id,
        shortname: facultyTenant.shortname,
        laravel_through_key: 'institution-1',
      },
    ],
  },
  {
    ...stamps,
    id: 'duty-3',
    name: { lt: 'Skaityklos darbo grupės sekretorius', en: 'Reading Room Working Group Secretary' },
    description: { lt: '', en: '' },
    institution_id: 'institution-3',
    order: 3,
    email: null,
    contacts_grouping: 'none',
    places_to_occupy: 1,
    is_active: false,
    deleted_at: null,
    dutiables_count: 0,
    current_users_count: 0,
    can_update: editable,
    can_delete: editable,
    can_view_institution: true,
    institution: {
      id: 'institution-3',
      name: { lt: 'Studijų krūvio darbo grupė', en: 'Workload Working Group' },
      short_name: null,
      is_active: false,
      tenant: { id: tenant.id, shortname: tenant.shortname },
    },
    types: [dutyTypeOptions[1]!],
    tenants: [{ id: tenant.id, shortname: tenant.shortname, laravel_through_key: 'institution-3' }],
  },
];

export const dutyTrash = [
  trashed({
    ...dutyRows(true)[2]!,
    id: 'duty-4',
    name: { lt: 'Laikinosios komisijos narys', en: 'Temporary Commission Member' },
  }),
];

export const formRows = (editable = true) => [
  {
    ...stamps,
    id: 'form-1',
    name: { lt: 'Studentų atstovų registracija', en: 'Student representative registration' },
    description: { lt: 'Registracija į fakulteto tarybą ir SPK.', en: '' },
    tenant_id: tenant.id,
    path: { lt: 'atstovu-registracija', en: 'representative-registration' },
    publish_time: at(-14),
    public_url: 'https://www.vusa.lt/lt/registracija/atstovu-registracija',
    deleted_at: null,
    registrations_count: 24,
    usages: [],
    force_delete_blocked_reason: null,
    tenant: { id: tenant.id, shortname: tenant.shortname },
    can: { view: true, update: editable, delete: editable },
  },
  {
    ...stamps,
    id: 'form-2',
    name: { lt: 'Pirmakursių stovyklos dalyvio anketa', en: 'Freshers camp registration' },
    description: { lt: 'Registracija į rudens stovyklą.', en: '' },
    tenant_id: facultyTenant.id,
    path: { lt: 'mif-stovykla-2026', en: 'mif-camp-2026' },
    publish_time: at(10),
    public_url: null,
    deleted_at: null,
    registrations_count: 0,
    usages: [
      {
        type: 'page' as const,
        id: 1,
        title: 'Pirmakursių stovykla',
        public_url: 'https://mif.vusa.lt/lt/stovykla',
        edit_url: '/mano/pages/1/edit',
      },
      {
        type: 'news' as const,
        id: 2,
        title: 'Kviečiame į stovyklą',
        public_url: null,
        edit_url: null,
      },
    ],
    force_delete_blocked_reason: null,
    tenant: { id: facultyTenant.id, shortname: facultyTenant.shortname },
    can: { view: true, update: editable, delete: editable },
  },
];

export const formTrash = [
  trashed(
    {
      ...formRows(true)[0]!,
      id: 'form-3',
      name: { lt: 'Ankstesnės konferencijos registracija', en: '' },
      path: { lt: 'konferencija-2025', en: '' },
      public_url: null,
      registrations_count: 52,
    },
    'Forma turi pateiktų registracijų.',
  ),
];

export const goalRows = (editable = true) => [
  {
    id: 'goal-1',
    title: {
      lt: 'Aiškesnė pasirenkamųjų dalykų registracijos tvarka',
      en: 'Clearer elective course registration process',
    },
    status: 'in_progress' as const,
    is_public: true,
    public_url: 'https://www.vusa.lt/lt/tikslai/goal-1',
    tenant: { id: tenant.id, shortname: tenant.shortname },
    cadence: { id: 'cadence-1', label: '2026–2027' },
    responsible_duty: 'Akademinio proceso koordinatorius',
    steps_count: 4,
    problems_count: 2,
    created_at: at(-45),
    updated_at: at(-2),
    can_update: editable,
    can_delete: editable,
  },
  {
    id: 'goal-2',
    title: {
      lt: 'Ilgesnis skaityklų darbo laikas sesijos metu',
      en: 'Extended reading room hours during exams',
    },
    status: 'planned' as const,
    is_public: false,
    public_url: null,
    tenant: { id: facultyTenant.id, shortname: facultyTenant.shortname },
    cadence: { id: 'cadence-1', label: '2026–2027' },
    responsible_duty: 'Socialinio proceso koordinatorius',
    steps_count: 2,
    problems_count: 1,
    created_at: at(-20),
    updated_at: at(-5),
    can_update: editable,
    can_delete: editable,
  },
  {
    id: 'goal-3',
    title: {
      lt: 'Sklandesnis grįžtamasis ryšys po tarpinių atsiskaitymų',
      en: 'Timely feedback after midterms',
    },
    status: 'achieved' as const,
    is_public: true,
    public_url: 'https://www.vusa.lt/lt/tikslai/goal-3',
    tenant: { id: tenant.id, shortname: tenant.shortname },
    cadence: { id: 'cadence-2', label: '2025–2026' },
    responsible_duty: 'Studijų kokybės koordinatorius',
    steps_count: 5,
    problems_count: 3,
    created_at: at(-180),
    updated_at: at(-30),
    can_update: editable,
    can_delete: editable,
  },
];

export const problemCategories = [
  { id: 1, name: 'Studijų kokybė', slug: 'studiju-kokybe' },
  { id: 2, name: 'Tvarkaraščiai', slug: 'tvarkarasciai' },
  { id: 3, name: 'Infrastruktūra', slug: 'infrastruktura' },
];

export const problemInstitutions = [
  { id: 'institution-1', name: 'Studijų prieinamumo komisija', is_active: true },
  { id: 'institution-2', name: 'Bibliotekų taryba', is_active: true },
];

export const problemRows = (editable = true) => [
  {
    ...stamps,
    id: 'problem-1',
    title: {
      lt: 'Egzaminų tvarkaraščiai skelbiami per vėlai',
      en: 'Exam schedules published too late',
    },
    description: {
      lt: '<p>Studentai sužino egzaminų datas likus mažiau nei dviem savaitėms iki sesijos.</p>',
      en: '',
    },
    status: 'open',
    occurred_at: dayAt(-18),
    resolved_at: null,
    tenant_id: facultyTenant.id,
    tenant: { id: facultyTenant.id, shortname: facultyTenant.shortname },
    responsible_user: { id: 'user-1', name: 'Ieva Petrauskaitė' },
    categories: [problemCategories[0]!, problemCategories[1]!],
    institutions: [problemInstitutions[0]!],
    deleted_at: null,
    can_update: editable,
    can_delete: editable,
  },
  {
    ...stamps,
    id: 'problem-2',
    title: {
      lt: 'Trūksta rakinamų spintelių skaitykloje',
      en: 'Not enough lockers in the reading room',
    },
    description: { lt: '<p>Sesijos metu spintelės užimtos jau nuo ryto.</p>', en: '' },
    status: 'in_progress',
    occurred_at: dayAt(-40),
    resolved_at: null,
    tenant_id: tenant.id,
    tenant: { id: tenant.id, shortname: tenant.shortname },
    responsible_user: { id: 'user-2', name: 'Jonas Kazlauskas' },
    categories: [problemCategories[2]!],
    institutions: [problemInstitutions[1]!],
    deleted_at: null,
    can_update: editable,
    can_delete: editable,
  },
  {
    ...stamps,
    id: 'problem-3',
    title: { lt: 'Neprieinami paskaitų įrašai sergantiems studentams', en: '' },
    description: {
      lt: '<p>Dėstytojai susitarė skelbti konspektus ir skaidres VMA aplinkoje.</p>',
      en: '',
    },
    status: 'resolved',
    occurred_at: dayAt(-95),
    resolved_at: dayAt(-12),
    tenant_id: facultyTenant.id,
    tenant: { id: facultyTenant.id, shortname: facultyTenant.shortname },
    responsible_user: null,
    categories: [problemCategories[0]!],
    institutions: [],
    deleted_at: null,
    can_update: editable,
    can_delete: editable,
  },
];

export const problemTrash = [
  trashed({
    ...problemRows(true)[0]!,
    id: 'problem-4',
    title: { lt: 'Pasikartojantis įrašas apie auditorijų šildymą', en: '' },
  }),
];
