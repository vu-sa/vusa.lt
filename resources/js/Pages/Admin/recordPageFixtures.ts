import type { ProblemSummary } from '@/Components/Problems/ProblemSummaryList.vue';
import { ActionType } from '@/Types/enums';
import type { InstitutionPastDuty, PastMemberTerm } from '@/Types/InstitutionPage';
import type { MeetingFile } from '@/Types/MeetingPage';
import type { InstitutionPageDuty, InstitutionUser } from '@/Types/ShowInstitutionPage';
import type { TaskRow } from '@/Types/TaskRow';

const DAY = 24 * 60 * 60 * 1000;

/** A moment `offset` days from now, so "upcoming" and "overdue" stay true whenever a story is opened. */
export const at = (offset: number) => new Date(Date.now() + offset * DAY).toISOString();
export const dayAt = (offset: number) => at(offset).slice(0, 10);

const NAMES = [
  'Jonas Jonaitis',
  'Ona Onaitė',
  'Petras Petraitis',
  'Austėja Kazlauskaitė',
  'Matas Stankevičius',
  'Gabija Žukauskienė',
  'Lukas Butkus',
  'Emilija Paulauskaitė',
  'Dominykas Urbonavičius',
  'Ugnė Kavaliauskaitė',
  'Nojus Navickas',
  'Kamilė Ramanauskaitė',
];

export const people = (count: number): InstitutionUser[] =>
  NAMES.slice(0, count).map((name, index) => ({
    id: `user-${index}`,
    name,
    profile_photo_path: null,
    profile_photo_focal_point: null,
  }));

/** A holder as a duty lists them: the person and their term. */
const holders = (count: number, from = 0): InstitutionPageDuty['current_users'] =>
  people(NAMES.length)
    .slice(from, from + count)
    .map((person) => ({
      ...person,
      duty_pronouns: { lt: '', en: '' },
      pivot: {
        id: `term-${person.id}`,
        start_date: dayAt(-120),
        end_date: dayAt(240),
        use_original_duty_name: false,
      },
    }));

export const duty = (
  order: number,
  name: string,
  places: number | null,
  held: number,
  from = 0,
): InstitutionPageDuty => ({
  id: `duty-${order}`,
  name,
  description: null,
  institution_id: 'institution-1',
  order,
  email: order === 1 ? 'pirmininkas@vusa.lt' : null,
  contacts_grouping: 'none',
  places_to_occupy: places,
  is_active: true,
  created_at: at(-400),
  updated_at: at(-30),
  deleted_at: null,
  current_users: holders(held, from),
  upcoming_users: [],
});

/** Every occupancy a duty row can show: one holder, several, more than fit, partly filled and vacant. */
export const duties: InstitutionPageDuty[] = [
  duty(1, 'Tarybos pirmininkas', 1, 1),
  duty(2, 'Tarybos narys', 4, 3, 1),
  duty(3, 'Studijų programos komiteto narys', 12, 8, 4),
  duty(4, 'Sekretorius', 1, 0),
];

const task = (
  id: string,
  name: string,
  overrides: Partial<TaskRow>,
  taskable: NonNullable<TaskRow['taskable']>,
): TaskRow => ({
  id,
  name,
  description: null,
  due_date: at(5),
  completed_at: null,
  cancelled_at: null,
  created_at: at(-10),
  updated_at: at(-2),
  action_type: ActionType.Manual,
  metadata: null,
  progress: null,
  is_overdue: false,
  can_be_manually_completed: true,
  can_update: true,
  icon: 'task',
  color: 'neutral',
  taskable,
  taskable_type: taskable.type,
  taskable_id: String(taskable.id),
  users: people(2).map(({ id, name: userName, profile_photo_path }) => ({
    id,
    name: userName,
    profile_photo_path,
  })),
  ...overrides,
});

/** Open, overdue, automatic with progress, and done. */
export const tasksOf = (taskable: NonNullable<TaskRow['taskable']>): TaskRow[] => [
  task(
    'task-1',
    'Suderinti atstovų poziciją',
    { due_date: at(3), description: 'Aptarti su kuratoriais iki posėdžio.' },
    taskable,
  ),
  task('task-2', 'Įkelti protokolą', { due_date: at(-6), is_overdue: true }, taskable),
  task(
    'task-3',
    'Užpildyti darbotvarkę',
    {
      action_type: ActionType.AgendaCompletion,
      can_be_manually_completed: false,
      progress: { current: 2, total: 5, percentage: 40 },
    },
    taskable,
  ),
  task('task-4', 'Pranešti nariams apie posėdį', { completed_at: at(-1) }, taskable),
];

const file = (
  id: number,
  fileable: { type: string; id: string },
  name: string,
  type: string,
  overrides: Partial<MeetingFile> = {},
): MeetingFile => ({
  id: `file-${id}`,
  fileable_type: fileable.type,
  fileable_id: fileable.id,
  sharepoint_id: `sp-${id}`,
  sharepoint_path: `/Failai/${name}`,
  name,
  file_type: type,
  mime_type: 'application/pdf',
  size_bytes: 248_000,
  file_date: dayAt(-3),
  description: null,
  public_link: null,
  public_link_expires_at: null,
  last_synced_at: at(0),
  deleted_externally_at: null,
  created_at: at(-3),
  updated_at: at(-3),
  formatted_size: '248 KB',
  ...overrides,
});

export const filesOf = (fileable: { type: string; id: string }): MeetingFile[] => [
  file(1, fileable, 'Protokolas Nr. 4.pdf', 'Protokolai', {
    public_link: 'https://example.com/protokolas',
  }),
  file(2, fileable, 'Darbotvarkė.pdf', 'Darbotvarkės'),
  file(3, fileable, 'Studijų programos pakeitimų pristatymas.pptx', 'Pristatymai', {
    mime_type: 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    size_bytes: 4_100_000,
    formatted_size: '4,1 MB',
  }),
];

export const problems: ProblemSummary[] = [
  {
    id: 'problem-1',
    title: 'Pavėluotai skelbiami egzaminų tvarkaraščiai',
    status: 'open',
    occurred_at: dayAt(-40),
    resolved_at: null,
    tenant: { id: 1, shortname: 'VU SA FsF' },
    responsible_user: { id: 'user-0', name: NAMES[0]! },
  },
  {
    id: 'problem-2',
    title: 'Neprieinamos paskaitų medžiagos',
    status: 'in_progress',
    occurred_at: dayAt(-20),
    resolved_at: null,
    tenant: { id: 1, shortname: 'VU SA FsF' },
    responsible_user: null,
  },
  {
    id: 'problem-3',
    title: 'Trūksta vietų skaitykloje',
    status: 'resolved',
    occurred_at: dayAt(-90),
    resolved_at: dayAt(-10),
    tenant: { id: 1, shortname: 'VU SA' },
    responsible_user: { id: 'user-1', name: NAMES[1]! },
  },
];

const pastTerm = (
  index: number,
  start: string,
  end: string,
  dutyName: string | null = null,
): PastMemberTerm => {
  const { id, name, profile_photo_path } = people(index + 1)[index]!;

  return {
    id,
    name,
    profile_photo_path,
    profile_photo_focal_point: null,
    duty_name: dutyName,
    pivot: {
      id: `past-${id}-${start}`,
      start_date: start,
      end_date: end,
      additional_photo: null,
      additional_photo_focal_point: null,
    },
  };
};

export const pastMembers: InstitutionPastDuty[] = [
  {
    id: 'duty-1',
    name: 'Studentų atstovas',
    terms: [
      pastTerm(0, '2024-07-20', '2025-06-30'),
      pastTerm(1, '2022-06-01', '2023-07-03', 'Chemijos SPK narys'),
    ],
  },
  { id: 'duty-2', name: 'Pirmininkas', terms: [pastTerm(2, '2023-07-03', '2024-07-20')] },
];
