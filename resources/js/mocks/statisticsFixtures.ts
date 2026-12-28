import type {
  InstitutionActivityBucket,
  InstitutionPeriodState,
  InstitutionStatusHistory,
  OutcomeCounts,
  StatisticsCell,
  StatisticsComparison,
  StatisticsCoverage,
  StatisticsInstitution,
  StatisticsMeetings,
  StatisticsPeriod,
  StatisticsRecords,
  StatisticsRepresentatives,
  StatisticsTemplates,
  StatisticsTenant,
  StatisticsType,
} from '@/Features/Admin/VisakStatistics/types';
import type { TenantRepMetrics } from '@/Pages/Admin/Dashboard/types';
import type { AnalyticsOverviewData } from '@/Types/api.d';

import type { ApiRoutes } from './emptyApi';

/** Invented figures. Everything is counted from one list of meetings, so totals agree whichever units are picked. */

type MeetingFormat = 'in_person' | 'remote' | 'email';

export interface FixtureMeeting {
  date: string;
  /** Weeks since the term began. */
  week: number;
  format: MeetingFormat;
  timely: boolean;
  completion: 'complete' | 'incomplete' | 'no_items';
  outcome: OutcomeCounts;
}

export interface FixtureInstitution {
  id: string;
  name: string;
  typeId: number;
  tenantId: number;
  meetings: FixtureMeeting[];
  declaredNone: boolean;
  seats: number;
  vacant: number;
  reps: Array<{ id: string; name: string; lastSeenDays: number | null }>;
  activity: InstitutionActivityBucket;
}

const TERM_START = '2026-07-01';
export const TERM_WEEKS = 25;

export const statisticsPeriod: StatisticsPeriod = {
  cadence_id: 'cadence-2026',
  label: '2026–2027',
  from: TERM_START,
  to: '2026-12-20',
};

export const cadenceOptions = [
  { id: 'cadence-2026', label: '2026–2027', start_date: '2026-07-01', end_date: '2027-06-30' },
  { id: 'cadence-2025', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
];

export const statisticsTypes: StatisticsType[] = [
  { id: 2, title: 'Fakulteto taryba', short_name: 'Taryba', per_body: false },
  { id: 3, title: 'Dekanatas', short_name: 'Dekanatas', per_body: false },
  { id: 4, title: 'Priėmimo-atestacijos komisija', short_name: 'PAK', per_body: false },
  { id: 5, title: 'Stipendijų komisija', short_name: 'Stipend.', per_body: false },
  { id: 1, title: 'Studijų programos komitetas', short_name: 'SPK', per_body: true },
];

/** `quality` drives how regularly the unit meets and records; `previous` is the same for its last term. */
const unitSeeds = [
  { id: 2, shortname: 'VU SA ChGF', programmes: 12, quality: 0.58, previous: 0.61 },
  { id: 3, shortname: 'VU SA EVAF', programmes: 14, quality: 0.34, previous: 0.52 },
  { id: 4, shortname: 'VU SA FF', programmes: 9, quality: 0.49, previous: 0.38 },
  { id: 5, shortname: 'VU SA FilF', programmes: 18, quality: 0.74, previous: 0.66 },
  { id: 6, shortname: 'VU SA FsF', programmes: 20, quality: 0.93, previous: 0.81 },
  { id: 7, shortname: 'VU SA GMC', programmes: 13, quality: 0.55, previous: 0.47 },
  { id: 8, shortname: 'VU SA IF', programmes: 6, quality: 0.71, previous: 0.55 },
  { id: 9, shortname: 'VU SA KF', programmes: 14, quality: 0.86, previous: 0.88 },
  { id: 10, shortname: 'VU SA KnF', programmes: 15, quality: 0.8, previous: 0.69 },
  { id: 11, shortname: 'VU SA MF', programmes: 11, quality: 0.77, previous: 0.79 },
  { id: 12, shortname: 'VU SA MIF', programmes: 12, quality: 0.66, previous: 0.6 },
  { id: 13, shortname: 'VU SA ŠA', programmes: 10, quality: 0.18, previous: 0.29 },
  { id: 14, shortname: 'VU SA TF', programmes: 4, quality: 0.83, previous: 0.7 },
  { id: 15, shortname: 'VU SA TSPMI', programmes: 6, quality: 0.62, previous: 0.64 },
  { id: 16, shortname: 'VU SA VM', programmes: 5, quality: 0.27, previous: 0.33 },
];

export const allUnitIds = unitSeeds.map((unit) => unit.id);
/** The unit every single-unit story shows: a middling one, so it sits near the average rather than at an end. */
export const oneUnitId = 12;

const programmeNames = [
  'Bioinformatikos',
  'Duomenų mokslo',
  'Informatikos',
  'Programų sistemų',
  'Matematikos',
  'Statistikos',
  'Finansų ir draudimo matematikos',
  'Kibernetinio saugumo',
  'Informacinių technologijų',
  'Modeliavimo ir duomenų analizės',
  'Kompiuterinio modeliavimo',
  'Matematikos ir informatikos mokymo',
  'Taikomosios fizikos',
  'Istorijos',
  'Filologijos',
  'Psichologijos',
  'Sociologijos',
  'Kūrybos industrijų',
  'Žurnalistikos',
  'Slaugos',
];

const firstNames = [
  'Ona',
  'Jonas',
  'Austėja',
  'Matas',
  'Gabija',
  'Lukas',
  'Emilija',
  'Domantas',
  'Ugnė',
  'Kajus',
  'Liepa',
  'Nojus',
];
const lastNames = [
  'Pavyzdė',
  'Bandomas',
  'Testaitė',
  'Netikras',
  'Pramanytė',
  'Tariamas',
  'Išgalvota',
  'Spėjamas',
];

/** A small seeded generator: stories must draw the same picture on every run. */
function randomFrom(seed: number): () => number {
  let state = (seed * 2654435761) % 4294967296;

  return () => {
    state = (state * 1664525 + 1013904223) % 4294967296;

    return state / 4294967296;
  };
}

const emptyOutcome = (): OutcomeCounts => ({
  aligned: 0,
  misaligned: 0,
  mixed: 0,
  neutral: 0,
  unknown: 0,
  discussed: 0,
  deferred: 0,
});

function addOutcome(target: OutcomeCounts, source: OutcomeCounts): void {
  (Object.keys(target) as (keyof OutcomeCounts)[]).forEach((key) => {
    target[key] += source[key];
  });
}

function dateOfWeek(week: number, weekday: number): string {
  const date = new Date(`${TERM_START}T12:00:00Z`);
  date.setUTCDate(date.getUTCDate() + week * 7 + weekday);

  return date.toISOString().slice(0, 10);
}

function buildMeeting(random: () => number, week: number, quality: number): FixtureMeeting {
  const outcome = emptyOutcome();
  const votes = Math.floor(random() * 4);
  for (let vote = 0; vote < votes; vote++) {
    const roll = random();
    const aligned = 0.45 + quality * 0.45;
    const key =
      roll < aligned
        ? 'aligned'
        : (['misaligned', 'unknown', 'mixed', 'neutral', 'unknown'] as const)[
            Math.floor(random() * 5)
          ]!;
    outcome[key]++;
  }
  outcome.discussed = Math.floor(random() * 3);
  outcome.deferred = random() > 0.9 ? 1 : 0;
  const formatRoll = random();
  const completionRoll = random();

  return {
    date: dateOfWeek(week, Math.floor(random() * 5)),
    week,
    format: formatRoll < 0.52 ? 'in_person' : formatRoll < 0.84 ? 'remote' : 'email',
    timely: random() < 0.25 + quality * 0.7,
    completion:
      completionRoll < 0.2 + quality * 0.7
        ? 'complete'
        : completionRoll < 0.92
          ? 'incomplete'
          : 'no_items',
    outcome,
  };
}

function buildInstitution(
  unit: (typeof unitSeeds)[number],
  typeId: number,
  index: number,
  quality: number,
): FixtureInstitution {
  const random = randomFrom(unit.id * 1000 + typeId * 100 + index + 7);
  // A few warm-up draws, since neighbouring seeds start out alike.
  random();
  random();
  const type = statisticsTypes.find((entry) => entry.id === typeId)!;
  const meetsOftenBy = typeId === 1 ? 0.13 : typeId === 3 ? 0.4 : 0.2;
  const meets = random() < 0.25 + quality * 0.75;
  const meetings: FixtureMeeting[] = [];
  for (let week = 0; week < TERM_WEEKS && meets; week++) {
    // Little happens in July and August.
    if (random() < meetsOftenBy * (0.5 + quality * 0.7) * (week < 8 ? 0.15 : 1)) {
      meetings.push(buildMeeting(random, week, quality));
    }
  }
  const seats = typeId === 1 ? 1 + Math.floor(random() * 2) : 2 + Math.floor(random() * 4);
  const vacant = Array.from({ length: seats }).filter(() => random() > 0.45 + quality * 0.5).length;
  const activities: InstitutionActivityBucket[] =
    meetings.length > 0
      ? ['current', 'current', 'current', 'approaching', 'overdue']
      : ['overdue', 'no_activity', 'recent_check_in'];

  return {
    id: `institution-${unit.id}-${typeId}-${index}`,
    name: typeId === 1 ? `${programmeNames[index % programmeNames.length]} SPK` : type.title,
    typeId,
    tenantId: unit.id,
    meetings,
    declaredNone: meetings.length === 0 && random() < 0.35,
    seats,
    vacant,
    reps: Array.from({ length: seats - vacant }, (_, seat) => {
      const roll = random();
      const active = 0.3 + quality * 0.45;

      return {
        id: `rep-${unit.id}-${typeId}-${index}-${seat}`,
        name: `${firstNames[Math.floor(random() * firstNames.length)]} ${lastNames[Math.floor(random() * lastNames.length)]}`,
        lastSeenDays:
          roll < active * 0.6
            ? Math.floor(random() * 7)
            : roll < active
              ? 8 + Math.floor(random() * 22)
              : roll < 0.9
                ? 31 + Math.floor(random() * 120)
                : null,
      };
    }),
    activity: activities[Math.floor(random() * activities.length)]!,
  };
}

function buildUnit(unit: (typeof unitSeeds)[number], quality: number): FixtureInstitution[] {
  return [
    ...[2, 3, 4, 5]
      .filter((typeId) => !(unit.programmes < 6 && typeId === 5))
      .map((typeId) => buildInstitution(unit, typeId, 0, quality)),
    ...Array.from({ length: unit.programmes }, (_, index) =>
      buildInstitution(unit, 1, index, quality),
    ),
  ];
}

/** The central unit: it sits on VU-wide bodies rather than on study programme committees. */
export const centralUnitId = 1;
const centralBodies = [
  'Senatas',
  'VU taryba',
  'Rektoratas',
  'Studijų kolegija',
  'Akademinės etikos komisija',
  'Stipendijų taryba',
  'Bendrabučių taryba',
];
const buildCentral = (seed: number, quality: number) =>
  centralBodies.map((name, index) => ({
    ...buildInstitution(
      { id: seed, shortname: 'VU SA', programmes: 0, quality, previous: quality },
      index % 2 === 0 ? 2 : 3,
      index,
      quality,
    ),
    id: `institution-${seed}-${index}`,
    name,
    tenantId: centralUnitId,
  }));

const institutionsByUnit = new Map(
  unitSeeds.map((unit) => [unit.id, buildUnit(unit, unit.quality)]),
);
institutionsByUnit.set(centralUnitId, buildCentral(1, 0.82));
const previousByUnit = new Map(
  unitSeeds.map((unit) => [unit.id, buildUnit({ ...unit, id: unit.id + 100 }, unit.previous)]),
);
previousByUnit.set(centralUnitId, buildCentral(101, 0.7));

export const unitInstitutions = (tenantId: number): FixtureInstitution[] =>
  institutionsByUnit.get(tenantId) ?? [];
export const unitShortname = (tenantId: number): string =>
  tenantId === centralUnitId
    ? 'VU SA'
    : (unitSeeds.find((unit) => unit.id === tenantId)?.shortname ?? '');

export const tenantOptions = unitSeeds.map((unit) => ({
  id: unit.id,
  shortname: unit.shortname,
  type: 'padalinys',
}));

const sum = (values: number[]) => values.reduce((total, value) => total + value, 0);
const count = <T>(items: T[], matches: (item: T) => boolean) => items.filter(matches).length;

function representativesOf(institutions: FixtureInstitution[]): StatisticsRepresentatives {
  const reps = institutions.flatMap((institution) => institution.reps);
  const within = (from: number, to: number) =>
    count(
      reps,
      (rep) => rep.lastSeenDays !== null && rep.lastSeenDays >= from && rep.lastSeenDays <= to,
    );
  const active7 = within(0, 7);
  const active30 = within(0, 30);

  return {
    total: reps.length,
    active_last_7_days: active7,
    active_8_to_30_days: active30 - active7,
    active_last_30_days: active30,
    inactive_over_30_days: within(31, Infinity),
    never_logged_in: count(reps, (rep) => rep.lastSeenDays === null),
  };
}

const stateOf = (institution: FixtureInstitution): InstitutionPeriodState =>
  institution.meetings.length > 0 ? 'met' : institution.declaredNone ? 'declared_none' : 'no_info';

const countsOf = (institutions: FixtureInstitution[]) => ({
  meetings_count: sum(institutions.map((institution) => institution.meetings.length)),
  institutions_total: institutions.length,
  met: count(institutions, (institution) => stateOf(institution) === 'met'),
  declared_none: count(institutions, (institution) => stateOf(institution) === 'declared_none'),
  no_info: count(institutions, (institution) => stateOf(institution) === 'no_info'),
  duties_total: sum(institutions.map((institution) => institution.seats)),
  duties_vacant: sum(institutions.map((institution) => institution.vacant)),
});

function cellOf(typeId: number, institutions: FixtureInstitution[]): StatisticsCell {
  const counts = countsOf(institutions);

  return {
    type_id: typeId,
    state:
      counts.met > 0
        ? 'met'
        : counts.declared_none === counts.institutions_total
          ? 'declared_none'
          : 'no_info',
    ...counts,
  };
}

const institutionRow = (institution: FixtureInstitution): StatisticsInstitution => ({
  id: institution.id,
  name: institution.name,
  type_id: institution.typeId,
  state: stateOf(institution),
  activity_status: institution.activity,
  meetings_count: institution.meetings.length,
  active_representatives: institution.reps.length,
  representatives: institution.reps.map((rep) => ({
    id: rep.id,
    name: rep.name,
    profile_photo_path: null,
    can_view: true,
  })),
  duties_total: institution.seats,
  duties_vacant: institution.vacant,
});

/** The page's type filter; no picked type means all of them. */
const ofTypes = (institutions: FixtureInstitution[], typeIds: number[]) =>
  typeIds.length === 0
    ? institutions
    : institutions.filter(({ typeId }) => typeIds.includes(typeId));

function tenantRow(tenantId: number, typeIds: number[]): StatisticsTenant {
  const institutions = ofTypes(unitInstitutions(tenantId), typeIds);
  const { meetings_count, duties_total, duties_vacant } = countsOf(institutions);

  return {
    id: tenantId,
    shortname: unitShortname(tenantId),
    meetings_count,
    duties_total,
    duties_vacant,
    representatives: representativesOf(institutions),
    cells: statisticsTypes.flatMap((type) => {
      const ofType = institutions.filter((institution) => institution.typeId === type.id);

      return ofType.length > 0 ? [cellOf(type.id, ofType)] : [];
    }),
    institutions: institutions.map(institutionRow),
  };
}

const meetingsOf = (institutions: FixtureInstitution[]) =>
  institutions.flatMap((institution) => institution.meetings);

function outcomesOf(institutions: FixtureInstitution[]): OutcomeCounts {
  const total = emptyOutcome();
  meetingsOf(institutions).forEach((meeting) => addOutcome(total, meeting.outcome));

  return total;
}

const formatsOf = (meetings: FixtureMeeting[]) => ({
  in_person: count(meetings, (meeting) => meeting.format === 'in_person'),
  remote: count(meetings, (meeting) => meeting.format === 'remote'),
  email: count(meetings, (meeting) => meeting.format === 'email'),
  unset: 0,
});

function timelinessOf(institutions: FixtureInstitution[]) {
  const meetings = meetingsOf(institutions);
  const withinWeek = count(meetings, (meeting) => meeting.timely);

  return { within_week: withinWeek, late: meetings.length - withinWeek, total: meetings.length };
}

function requestsOf(institutions: FixtureInstitution[]) {
  const answered = count(institutions, (institution) => institution.declaredNone);
  const resolved = count(
    institutions,
    (institution) => institution.activity === 'current' && institution.meetings.length > 1,
  );
  const pending = count(institutions, (institution) => institution.activity === 'approaching');
  const expired = count(institutions, (institution) => institution.activity === 'overdue');

  return { answered, resolved, pending, expired, total: answered + resolved + pending + expired };
}

export interface StatisticsDatasets {
  coverage: StatisticsCoverage;
  meetings: StatisticsMeetings;
}

/** What the statistics endpoints answer for the picked units. */
export function statisticsFor(
  unitIds: number[] = allUnitIds,
  typeIds: number[] = [],
): StatisticsDatasets {
  const institutionsIn = (id: number) => ofTypes(unitInstitutions(id), typeIds);
  const types =
    typeIds.length === 0
      ? statisticsTypes
      : statisticsTypes.filter((type) => typeIds.includes(type.id));
  const institutions = unitIds.flatMap(institutionsIn);
  const tenants = unitIds.map((id) => tenantRow(id, typeIds));
  const totals = {
    ...countsOf(institutions),
    joint_meetings_count: 0,
    representatives: representativesOf(institutions),
  };
  const byTenant = <T>(value: (institutions: FixtureInstitution[]) => T) =>
    unitIds.map((id) => ({
      tenant_id: id,
      shortname: unitShortname(id),
      ...value(institutionsIn(id)),
    }));
  const byType = <T>(value: (institutions: FixtureInstitution[]) => T) =>
    types.map((type) => ({
      type_id: type.id,
      title: type.title,
      ...value(institutions.filter((institution) => institution.typeId === type.id)),
    }));

  return {
    coverage: { period: statisticsPeriod, types, tenants, totals },
    meetings: {
      period: statisticsPeriod,
      total_meetings: totals.meetings_count,
      meetings_by_type: byType((ofType) => {
        const meetings = meetingsOf(ofType);

        return {
          total: meetings.length,
          complete: count(meetings, (meeting) => meeting.completion === 'complete'),
          incomplete: count(meetings, (meeting) => meeting.completion === 'incomplete'),
          no_items: count(meetings, (meeting) => meeting.completion === 'no_items'),
          unavailable: 0,
          ...formatsOf(meetings),
        };
      }).sort((a, b) => b.total - a.total),
      formats_by_tenant: byTenant((ofUnit) => ({
        ...formatsOf(meetingsOf(ofUnit)),
        total: meetingsOf(ofUnit).length,
      })),
      outcomes: {
        totals: outcomesOf(institutions),
        by_tenant: byTenant(outcomesOf),
        by_type: byType(outcomesOf),
      },
      timeliness: { totals: timelinessOf(institutions), by_tenant: byTenant(timelinessOf) },
      activity_requests: { totals: requestsOf(institutions), by_tenant: byTenant(requestsOf) },
    },
  };
}

export interface UnitRates {
  /** Institutions that met at least once. */
  met: number;
  aligned: number;
  timely: number;
  filled: number;
  /** Null for a past term: login history isn't kept. */
  active: number | null;
}

const percent = (part: number, whole: number) => (whole > 0 ? Math.round((part / whole) * 100) : 0);

function ratesOf(institutions: FixtureInstitution[], past = false): UnitRates {
  const counts = countsOf(institutions);
  const outcomes = outcomesOf(institutions);
  const timeliness = timelinessOf(institutions);
  const reps = representativesOf(institutions);

  return {
    met: percent(counts.met, counts.institutions_total),
    aligned: percent(
      outcomes.aligned,
      outcomes.aligned + outcomes.misaligned + outcomes.mixed + outcomes.neutral + outcomes.unknown,
    ),
    timely: percent(timeliness.within_week, timeliness.total),
    filled: percent(counts.duties_total - counts.duties_vacant, counts.duties_total),
    active: past ? null : percent(reps.active_last_30_days, reps.total),
  };
}

export const unitRates = (tenantId: number): UnitRates => ratesOf(unitInstitutions(tenantId));

/** The period's daily tallies, drifting from many overdue institutions to fewer. */
export function statusHistoryFor(
  unitIds: number[] = allUnitIds,
  typeIds: number[] = [],
  days = 173,
): InstitutionStatusHistory {
  const all = sum(unitIds.map((id) => ofTypes(unitInstitutions(id), typeIds).length));
  const random = randomFrom(all + days);
  const end = new Date('2026-12-20T12:00:00Z');

  return {
    pending: false,
    missingDates: [],
    baselineDate: null,
    points: Array.from({ length: days }, (_, day) => {
      const date = new Date(end);
      date.setUTCDate(end.getUTCDate() - (days - 1 - day));
      const progress = day / (days - 1);
      const overdue = Math.round(all * (0.3 - 0.16 * progress + 0.03 * Math.sin(day / 6)));
      const approaching = Math.round(all * (0.12 + 0.03 * Math.sin(day / 9)));
      const checkedIn = Math.round(all * 0.08);
      const noActivity = Math.round(all * (0.14 - 0.06 * progress));

      return {
        date: date.toISOString().slice(0, 10),
        all,
        overdue,
        approaching,
        recent_check_in: checkedIn,
        no_activity: noActivity,
        current: all - overdue - approaching - checkedIn - noActivity,
        needs_attention: overdue + approaching + noActivity,
        meetings_registered: Math.floor(random() * 4),
        check_ins_registered: Math.floor(random() * 2),
        entered_attention: Math.floor(random() * 3),
        left_attention: Math.floor(random() * 4),
      };
    }),
  };
}

export function recordsFor(unitIds: number[], typeIds: number[] = []): StatisticsRecords {
  return {
    period: statisticsPeriod,
    meetings: ofTypes(unitIds.flatMap(unitInstitutions), typeIds).flatMap((institution) =>
      institution.meetings.map((meeting, index) => {
        const { aligned, mixed, neutral, misaligned, unknown, discussed } = meeting.outcome;

        return {
          id: `${institution.id}-${index}`,
          date: meeting.date,
          format: meeting.format,
          institution_ids: [institution.id],
          filled: meeting.completion === 'complete' && unknown === 0,
          votes: { aligned, mixed, neutral, misaligned, unknown },
          discussed,
        };
      }),
    ),
  };
}

export function comparisonFor(unitIds: number[], typeIds: number[] = []): StatisticsComparison {
  const before = (ids: number[]) =>
    ofTypes(
      ids.flatMap((id) => previousByUnit.get(id) ?? []),
      typeIds,
    );
  const { met, aligned, timely, filled } = ratesOf(before(unitIds), true);

  return {
    period: statisticsPeriod,
    rates: ratesOf(ofTypes(unitIds.flatMap(unitInstitutions), typeIds)),
    averages: {
      units: allUnitIds.length,
      rates: ratesOf(ofTypes(allUnitIds.flatMap(unitInstitutions), typeIds)),
    },
    previous: {
      label: '2025–2026',
      rates: { met, aligned, timely, filled },
      meetings_count: meetingsOf(before(unitIds)).length,
      units: unitIds.map((id) => {
        const outcome = outcomesOf(before([id]));

        return {
          tenant_id: id,
          aligned: ratesOf(before([id]), true).aligned,
          votes:
            outcome.aligned +
            outcome.misaligned +
            outcome.mixed +
            outcome.neutral +
            outcome.unknown,
        };
      }),
    },
  };
}

const agendaItems = [
  {
    id: '1',
    title: 'Pavasario semestro tvarkaraščiai',
    type: 'voting',
    votes: [{ decision: 'positive', student_vote: 'positive', is_consensus: false }],
  },
  {
    id: '2',
    title: 'Baigiamųjų darbų gynimo tvarka',
    type: 'voting',
    votes: [{ decision: 'positive', student_vote: 'negative', is_consensus: false }],
  },
  { id: '3', title: 'Studentų apklausos rezultatai', type: 'informational', votes: [] },
  { id: '4', title: 'Pasirenkamųjų dalykų sąrašas', type: 'voting', votes: [] },
];

/** The type whose bodies offer the staff evaluation template. */
export const templatedTypeId = 4;

const positionNames: Record<string, string> = {
  professor: 'Profesorius',
  associate_professor: 'Docentas',
  assistant: 'Asistentas',
  chief_researcher: 'Vyriausiasis mokslo darbuotojas',
};

export function templatesFor(unitIds: number[]): StatisticsTemplates {
  const positions = [
    'professor',
    'associate_professor',
    'associate_professor',
    'assistant',
    'assistant',
    'chief_researcher',
  ];
  const items = unitIds
    .flatMap(unitInstitutions)
    .filter(({ typeId }) => typeId === templatedTypeId)
    .flatMap((institution) => {
      const random = randomFrom(institution.tenantId * 31 + 5);
      random();

      return Array.from({ length: 2 + Math.floor(random() * 4) }, (_, index) => {
        const position = positions[Math.floor(random() * positions.length)]!;
        const roll = random();
        const decision =
          roll < 0.78 ? 'positive' : roll < 0.9 ? 'negative' : roll < 0.95 ? 'neutral' : null;
        const onward =
          decision === 'positive' && ['professor', 'chief_researcher'].includes(position);

        const procedure = random() < 0.55 ? 'attestation' : 'competition';
        const person = `${firstNames[(institution.tenantId + index * 5) % firstNames.length]} ${lastNames[(institution.tenantId * 3 + index) % lastNames.length]}`;

        return {
          title: `${person} — ${positionNames[position]!.toLowerCase()} (${procedure === 'attestation' ? 'atestacija' : 'konkursas pareigoms eiti'})`,
          url: `/mano/agendaItems/${institution.id}-${index}`,
          date: dateOfWeek(9 + index * 3, 2),
          institution: `${unitShortname(institution.tenantId).replace('VU SA', 'VU')} PAK`,
          tenant_id: institution.tenantId,
          values: { position, procedure },
          decision,
          student_vote: random() < 0.82 ? (decision ?? 'positive') : 'negative',
          passed: onward ? (random() < 0.5 ? ('waiting' as const) : ('listed' as const)) : null,
        };
      });
    });

  return {
    period: statisticsPeriod,
    templates: [
      {
        key: 'staff_evaluation',
        label: 'Darbuotojo atestacija ar konkursas',
        dimensions: [
          {
            key: 'position',
            label: 'Pareigos',
            options: Object.entries(positionNames).map(([value, label]) => ({ value, label })),
          },
          {
            key: 'procedure',
            label: 'Procedūra',
            options: [
              { value: 'attestation', label: 'Atestacija' },
              { value: 'competition', label: 'Konkursas pareigoms eiti' },
            ],
          },
        ],
        items,
        plain: 6,
      },
    ],
  };
}

/** The ViSAK statistics page's requests, answered for the picked units. */
export function statisticsRoutes(
  unitIds: number[] = allUnitIds,
  typeIds: number[] = [],
): ApiRoutes {
  const datasets = statisticsFor(unitIds, typeIds);

  return {
    'visak.statistics?group=coverage': { data: datasets.coverage },
    'visak.statistics?group=meetings': { data: datasets.meetings },
    'visak.statistics?group=records': { data: recordsFor(unitIds, typeIds) },
    'visak.statistics?group=comparison': { data: comparisonFor(unitIds, typeIds) },
    'visak.statistics?group=templates': { data: templatesFor(unitIds) },
    'visak.timeline.history': { data: statusHistoryFor(unitIds, typeIds) },
    'atstovavimas.meetings.agenda': {
      data: { agenda_items: agendaItems, agenda_items_count: agendaItems.length },
    },
  };
}

/** The page props that go with `statisticsRoutes`. */
export const statisticsPageProps = (
  selectedTenantIds: number[] = allUnitIds,
  visibleTenantIds: number[] = allUnitIds,
) => ({
  tenantOptions: tenantOptions.filter((tenant) => visibleTenantIds.includes(tenant.id)),
  selectedTenantIds,
  cadenceOptions,
  period: statisticsPeriod,
  canViewStatistics: true,
  canScopeStatusHistoryByType: true,
  typeOptions: statisticsTypes,
  selectedTypeIds: [] as number[],
});

// Weekdays carry the traffic, and the admission results in late November bring a peak.
const siteViews = Array.from({ length: 30 }, (_, day) => {
  const date = new Date('2026-11-21T12:00:00Z');
  date.setUTCDate(date.getUTCDate() + day);
  const weekend = [0, 6].includes(date.getUTCDay());
  const peak = Math.max(0, 420 - Math.abs(day - 9) * 130);

  return {
    date: `${date.toISOString().slice(0, 10)} 00:00:00`,
    pageviews: Math.round((weekend ? 95 : 210) + 28 * Math.sin(day * 1.7) + peak),
  };
});

export const siteAnalytics: AnalyticsOverviewData = {
  available: true,
  period: '30d',
  hostname: 'mif.vusa.lt',
  totals: {
    pageviews: sum(siteViews.map((point) => point.pageviews)),
    visitors: 3126,
    visits: 4210,
    bounces: 1642,
    totaltime: 398400,
  },
  series: siteViews.map((point) => ({ ...point, visitors: Math.round(point.pageviews * 0.58) })),
  topPages: [
    { path: '/lt', kind: 'home', views: 1842, title: null, editUrl: null },
    {
      path: '/lt/naujiena/stipendiju-konkurso-rezultatai',
      kind: 'news',
      views: 1204,
      title: 'Stipendijų konkurso rezultatai',
      editUrl: '/mano/news/1/edit',
    },
    {
      path: '/lt/kontaktai',
      kind: 'page',
      views: 731,
      title: 'Kontaktai',
      editUrl: '/mano/pages/2/edit',
    },
    {
      path: '/lt/kalendorius/2026/mifo-dienos',
      kind: 'event',
      views: 512,
      title: 'MIF’o dienos',
      editUrl: '/mano/calendar/3/edit',
    },
    {
      path: '/lt/bendrabuciai',
      kind: 'page',
      views: 388,
      title: 'Bendrabučiai',
      editUrl: '/mano/pages/4/edit',
    },
    {
      path: '/lt/naujiena/kaip-pasiruosti-sesijai',
      kind: 'news',
      views: 274,
      title: 'Kaip pasiruošti sesijai',
      editUrl: '/mano/news/5/edit',
    },
  ],
  sources: {
    channels: [
      { channel: 'organicSocial', visitors: 1286 },
      { channel: 'organicSearch', visitors: 904 },
      { channel: 'direct', visitors: 588 },
      { channel: 'referral', visitors: 241 },
      { channel: 'email', visitors: 107 },
    ],
    referrers: [
      { domain: 'facebook.com', visitors: 812 },
      { domain: 'instagram.com', visitors: 474 },
      { domain: 'mif.vu.lt', visitors: 169 },
    ],
  },
};

export const repMetrics: TenantRepMetrics = {
  currentPeriod: {
    cadenceId: 'cadence-2026',
    label: '2026–2027',
    from: '2026-07-01',
    until: '2026-12-20',
  },
  baselinePeriod: {
    cadenceId: 'cadence-2025',
    label: '2025–2026',
    from: '2025-07-01',
    until: '2025-12-20',
  },
  trendSince: '2026-12-06',
  metrics: [
    {
      key: 'recorded_within_week',
      now: 71.4,
      part: 45,
      whole: 63,
      baseline: 58.1,
      baselinePart: 25,
      baselineWhole: 43,
      previous: 66.7,
    },
    {
      key: 'agenda_completion',
      now: 64.2,
      part: 122,
      whole: 190,
      baseline: 69.8,
      baselinePart: 90,
      baselineWhole: 129,
      previous: 65.9,
    },
    {
      key: 'active_reps',
      now: 55.6,
      part: 15,
      whole: 27,
      baseline: null,
      baselinePart: 0,
      baselineWhole: 0,
      previous: 55.3,
    },
    {
      key: 'task_completion',
      now: null,
      part: 0,
      whole: 0,
      baseline: 40,
      baselinePart: 8,
      baselineWhole: 20,
      previous: null,
    },
  ],
};
