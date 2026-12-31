import type { ActivityPreviewEntry } from '@/Components/ActionWindow/useActivityRequestAskability';
import type {
  ActionWindowContextData,
  ActionWindowInstitution,
} from '@/Composables/useActionWindowData';
import type { TaskDisplayData } from '@/Composables/useTaskPresentation';
import type { PermissionCatalog } from '@/Features/Admin/PermissionMatrix/types';
import { at, dayAt } from '@/Pages/Admin/recordPageFixtures';
import { InstitutionScope } from '@/Types/enums';
import type { InstitutionActivityStatus } from '@/Types/InstitutionActivity';
import { TaskActionType } from '@/Types/TaskTypes';

import type { ApiRoutes } from './emptyApi';
import { people } from './formFixtures';
import catalog from './permissionCatalog.json';

/** `PermissionMatrixPresenter::toFrontend()` in Lithuanian. */
export const permissionCatalog = catalog as unknown as PermissionCatalog;

/** Every permission at the unit's scope in the given workspaces. */
export const grantedIn = (...areas: string[]): string[] =>
  permissionCatalog.resources
    .filter(({ area }) => areas.includes(area))
    .flatMap(({ key, abilities }) =>
      Object.entries(abilities)
        .filter(([, scopes]) => scopes.includes('padalinys'))
        .map(([ability]) => `${key}.${ability}.padalinys`),
    );

const activity = (status: Partial<InstitutionActivityStatus>): InstitutionActivityStatus => ({
  status: 'healthy',
  requires_action: false,
  priority: 0,
  periodicity_days: 30,
  effective_days_since_activity: 12,
  progress_percentage: 40,
  last_activity_type: 'meeting',
  last_activity_at: at(-12),
  last_meeting_at: at(-12),
  next_meeting_at: null,
  active_check_in_until: null,
  last_completed_check_in_at: null,
  ...status,
});

const overdue = activity({
  status: 'overdue',
  requires_action: true,
  priority: 3,
  effective_days_since_activity: 64,
  progress_percentage: 213,
  last_activity_at: at(-64),
  last_meeting_at: at(-64),
});
const approaching = activity({
  status: 'approaching',
  requires_action: true,
  priority: 2,
  effective_days_since_activity: 26,
  progress_percentage: 87,
  last_activity_at: at(-26),
  last_meeting_at: at(-26),
});
const upcoming = activity({ status: 'covered_by_upcoming_meeting', next_meeting_at: at(5) });

const institution = (
  id: string,
  name: string,
  status: InstitutionActivityStatus,
  isInternal = false,
): ActionWindowInstitution => ({
  id,
  name,
  is_active: true,
  tracks_periodicity: true,
  tenant_shortname: 'VU SA MIF',
  is_internal: isInternal,
  meeting_pattern: { weekday: 2, time: '18:00' },
  activity_status: status,
  // `ResolveCheckInStarts`: the day after the last meeting.
  check_in_from: status.last_meeting_at
    ? new Date(Date.parse(status.last_meeting_at) + 86_400_000).toISOString().slice(0, 10)
    : null,
  check_in_from_reason: status.last_meeting_at ? 'last_meeting' : null,
});

const institutions = [
  institution('inst-1', 'MIF taryba', overdue),
  institution('inst-3', 'Informatikos SPK', approaching),
  institution('inst-8', 'VU SA MIF', upcoming, true),
];

/** Rows of Pradžia's „Institucijos, kurioms reikia dėmesio“. */
export const institutionsNeedingAttention = institutions
  .filter(({ activity_status }) => activity_status.requires_action)
  .map(({ id, name, activity_status }) => ({
    id,
    name,
    is_active: true,
    governance_scope: InstitutionScope.University,
    ...activity_status,
  }));

const windowContext: ActionWindowContextData = {
  institutions,
  meetingsNeedingAttention: [
    {
      id: 'meeting-1',
      title: 'MIF tarybos posėdis',
      start_time: at(-6),
      institution_id: 'inst-1',
      institution_name: 'MIF taryba',
      completion_status: 'no_items',
    },
    {
      id: 'meeting-2',
      title: 'Informatikos SPK posėdis',
      start_time: at(-26),
      institution_id: 'inst-3',
      institution_name: 'Informatikos SPK',
      completion_status: 'incomplete',
    },
  ],
  institutionSearch: {
    enabled: true,
    tenant_ids: [3],
    internal_type_ids: [5],
    external_type_ids: [1, 2, 3, 4],
  },
};

const candidates = institutions
  .slice(0, 2)
  .map(({ id, name, tenant_shortname, tracks_periodicity, activity_status }) => ({
    id,
    name,
    tenant_id: 3,
    tenant_shortname,
    governance_scope: InstitutionScope.University,
    tracks_periodicity,
    activity_status,
  }));

const askable = candidates.map((candidate, index) => ({
  candidate,
  person: people[index % people.length]!,
}));

interface PreviewRequest {
  institution_ids?: string[];
  recipients?: Array<{ institution_id: string; user_id: string }>;
}

const preview = ({
  institution_ids: ids = [],
  recipients,
}: PreviewRequest): { data: ActivityPreviewEntry[] } => ({
  data: askable
    .filter(
      ({ candidate, person }) =>
        ids.includes(candidate.id) &&
        (!recipients ||
          recipients.some(
            (pair) => pair.institution_id === candidate.id && pair.user_id === person.id,
          )),
    )
    .map(({ candidate, person }) => ({
      institution: { id: candidate.id, name: candidate.name },
      activity_status: candidate.activity_status,
      recipients: [
        {
          id: person.id,
          name: person.name,
          period_start: dayAt(-60),
          period_end: dayAt(0),
          delivery_mode: 'immediate',
          skip_reason: null,
          incomplete_meetings: [],
        },
      ],
      excluded_recipients: [],
      skip_reason: null,
    })),
});

/** Everything the action window asks the server for. */
export const actionWindowRoutes: ApiRoutes = {
  'actionWindow.context': { data: windowContext },
  'activityRequests.candidates': { data: candidates },
  'activityRequests.people': {
    data: askable.map(({ candidate, person }) => ({
      id: person.id,
      name: person.name,
      institutions: [candidate],
    })),
  },
  'activityRequests.preview': preview,
  meetingCadenceSuggestion: { data: { suggested_cadence: null } },
  pendingAgendaItems: { data: { items: [], dismissed: [], schemas: [] } },
  recordAbilities: {
    data: Object.fromEntries(
      institutions.map(({ id }) => [id, { recordMeeting: true, reportActivity: true }]),
    ),
  },
};

const assignees = (index: number) =>
  people.slice(index, index + 1).map(({ id, name }) => ({ id, name, profile_photo_path: null }));

export const taskRow = (
  id: string,
  name: string,
  task: Partial<TaskDisplayData> = {},
): TaskDisplayData & { updated_at: string } => ({
  id,
  name,
  description: null,
  due_date: at(5),
  completed_at: null,
  cancelled_at: null,
  created_at: at(-10),
  updated_at: at(-2),
  action_type: TaskActionType.Manual,
  metadata: null,
  progress: null,
  is_overdue: false,
  can_be_manually_completed: true,
  can_update: true,
  can_delete: true,
  taskable: { id: 'inst-1', name: 'MIF taryba', type: 'institution' },
  taskable_type: 'institution',
  taskable_id: 'inst-1',
  users: assignees(0),
  ...task,
});

const onMeeting = {
  taskable: { id: 'meeting-1', name: 'MIF tarybos posėdis', type: 'meeting' },
  taskable_type: 'meeting',
  taskable_id: 'meeting-1',
};
const onReservation = {
  taskable: { id: 'reservation-1', name: 'Pirmakursių stovykla', type: 'reservation' },
  taskable_type: 'reservation',
  taskable_id: 'reservation-1',
};
const automatic = { can_be_manually_completed: false, can_delete: false };

export const taskRows = [
  taskRow('task-1', 'Įkelti protokolą', {
    ...onMeeting,
    due_date: at(-6),
    is_overdue: true,
    description: 'Protokolą atsiųs fakulteto administracija.',
  }),
  taskRow('task-2', 'Užpildyti darbotvarkę', {
    ...onMeeting,
    ...automatic,
    action_type: TaskActionType.AgendaCompletion,
    due_date: at(1),
    progress: { current: 2, total: 5, percentage: 40 },
  }),
  taskRow('task-3', 'Pranešti apie institucijos posėdžius', {
    ...automatic,
    users: assignees(1),
    action_type: TaskActionType.PeriodicityGap,
    due_date: at(3),
    metadata: { effective_days_since_activity: 64 },
  }),
  taskRow('task-4', 'Grąžinti daiktus', {
    ...onReservation,
    ...automatic,
    users: assignees(1),
    action_type: TaskActionType.Return,
    due_date: at(9),
    progress: { current: 1, total: 3, percentage: 33 },
  }),
  taskRow('task-5', 'Suderinti atstovų poziciją su kuratoriais', {
    users: assignees(1),
    due_date: at(12),
  }),
];

export const laterTask = taskRow('task-7', 'Sukurti posėdžio darbotvarkės klausimus', {
  ...onMeeting,
  ...automatic,
  action_type: TaskActionType.AgendaCreation,
  due_date: at(24),
});

export const completedTask = taskRow('task-6', 'Paruošti semestro ataskaitą', {
  due_date: at(-20),
  completed_at: at(-22),
});
