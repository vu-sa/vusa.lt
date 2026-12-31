import {
  ShieldCheck,
  Package,
  PackageCheck,
  ClipboardCheck,
  Clock,
  FilePlus2,
  FileCheck,
  type LucideIcon,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { FAMILY, type EntityCategory } from '@/Constants/entityTypes';
import type { TaskStatus } from '@/Constants/statuses';
import { TaskActionType, type TaskProgress } from '@/Types/TaskTypes';
import { addDaysIso, DEFAULT_LOCALE, formatDate, formatNearDate, todayIso } from '@/Utils/dateTime';

/**
 * Shared presentation rules for a task. TaskRow and the task collection render the
 * same task in two shapes, so every action-type switch lives here rather than in both.
 */

/** The shape every task list receives from the task endpoints. */
export interface TaskDisplayData {
  id: string;
  name: string;
  description?: string | null;
  due_date?: string | null;
  completed_at?: string | null;
  /** Set together with `completed_at` when a task closed because it no longer applied. */
  cancelled_at?: string | null;
  created_at?: string | null;
  action_type?: TaskActionType | string | null;
  /** `effective_days_since_activity` (periodicity-gap tasks) drives the check-in date suggestion. */
  metadata?: Record<string, unknown> | null;
  progress?: TaskProgress | null;
  is_overdue?: boolean;
  can_be_manually_completed?: boolean;
  /** Absent on payloads that predate it; only an explicit `false` withholds completion. */
  can_update?: boolean;
  can_delete?: boolean;
  taskable?: {
    id: string | number;
    name?: string | null;
    type?: string;
  } | null;
  taskable_type: string;
  taskable_id: string;
  users?: Array<{
    id: string;
    name: string;
    profile_photo_path?: string | null;
  }>;
}

type ActionType = TaskActionType | string | null | undefined;

interface ActionTypePresentation {
  icon: LucideIcon;
  /** What the task is about; urgency uses status roles separately. */
  family?: EntityCategory;
  /** Empty for types that carry no "Auto: …" label. */
  labelKey: string;
}

const ACTION_TYPE_PRESENTATION: Record<TaskActionType, ActionTypePresentation> = {
  [TaskActionType.Approval]: {
    icon: ShieldCheck,
    family: FAMILY.reservations,
    labelKey: 'Auto: approval',
  },
  [TaskActionType.Pickup]: { icon: Package, family: FAMILY.reservations, labelKey: 'Auto: pickup' },
  [TaskActionType.Return]: {
    icon: PackageCheck,
    family: FAMILY.reservations,
    labelKey: 'Auto: return',
  },
  [TaskActionType.PeriodicityGap]: {
    icon: Clock,
    family: FAMILY.representation,
    labelKey: 'Auto: periodicity',
  },
  [TaskActionType.AgendaCreation]: { icon: FilePlus2, family: FAMILY.representation, labelKey: '' },
  [TaskActionType.AgendaCompletion]: {
    icon: FileCheck,
    family: FAMILY.representation,
    labelKey: '',
  },
  [TaskActionType.Manual]: { icon: ClipboardCheck, labelKey: '' },
};

const FALLBACK_PRESENTATION: ActionTypePresentation = {
  icon: ClipboardCheck,
  labelKey: '',
};

function presentationFor(actionType: ActionType): ActionTypePresentation {
  if (!actionType) {
    return FALLBACK_PRESENTATION;
  }

  return ACTION_TYPE_PRESENTATION[actionType as TaskActionType] ?? FALLBACK_PRESENTATION;
}

export function getTaskActionIcon(actionType: ActionType): LucideIcon {
  return presentationFor(actionType).icon;
}

export function getTaskActionFamily(actionType: ActionType): EntityCategory | undefined {
  return presentationFor(actionType).family;
}

/** Empty string for action types that are not labelled as automatic in the UI. */
export function getTaskActionLabel(actionType: ActionType): string {
  const { labelKey } = presentationFor(actionType);

  return labelKey ? $t(labelKey) : '';
}

export function isPeriodicityGapTask(task: Pick<TaskDisplayData, 'action_type'>): boolean {
  return task.action_type === TaskActionType.PeriodicityGap;
}

/** A person, not the system, closes it — and this person may. */
export function canCompleteByHand(
  task: Pick<TaskDisplayData, 'can_be_manually_completed' | 'can_update'>,
): boolean {
  return task.can_be_manually_completed !== false && task.can_update !== false;
}

export function isAgendaCreationTask(task: Pick<TaskDisplayData, 'action_type'>): boolean {
  return task.action_type === TaskActionType.AgendaCreation;
}

export function isAgendaTask(task: Pick<TaskDisplayData, 'action_type'>): boolean {
  return isAgendaCreationTask(task) || task.action_type === TaskActionType.AgendaCompletion;
}

export function isInstitutionTask(task: Pick<TaskDisplayData, 'taskable_type'>): boolean {
  return task.taskable_type === 'institution';
}

export function isMeetingTask(task: Pick<TaskDisplayData, 'taskable_type'>): boolean {
  return task.taskable_type === 'meeting';
}

/**
 * A task whose subject was deleted underneath it. Automatic tasks in this state can no longer
 * complete themselves, which is why only a super admin can clear them away.
 */
export function isOrphanedTask(task: Pick<TaskDisplayData, 'taskable'>): boolean {
  return !task.taskable;
}

/** Link to the task's subject, or null when there is nothing left to link to. */
export function getTaskableUrl(
  task: Pick<TaskDisplayData, 'taskable' | 'taskable_type' | 'taskable_id'>,
): string | null {
  if (!task.taskable) {
    return null;
  }

  switch (task.taskable_type) {
    case 'meeting':
      return route('meetings.show', task.taskable_id);
    case 'reservation':
      return route('reservations.show', task.taskable_id);
    case 'institution':
      return route('institutions.show', task.taskable_id);
    case 'user':
      return route('users.show', task.taskable_id);
    case 'survey':
      return route('surveys.show', task.taskable_id);
    default:
      return null;
  }
}

/** Meeting agenda tab, optionally opening the "add agenda item" flow. */
export function getMeetingAgendaUrl(
  task: Pick<TaskDisplayData, 'taskable_type' | 'taskable_id' | 'action_type'>,
): string | null {
  if (!isMeetingTask(task) || !task.taskable_id) {
    return null;
  }

  const params = new URLSearchParams({ tab: 'agenda' });
  if (isAgendaCreationTask(task)) {
    params.set('action', 'add');
  }

  return `${route('meetings.show', task.taskable_id)}?${params.toString()}`;
}

/**
 * Relative calendar days ("šiandien", "po 3 d.") inside a week either way, an absolute date beyond
 * it — a fortnight-old due date reads as noise when phrased relatively.
 */
export function formatTaskDueDate(
  dueDate: string | null | undefined,
  locale: string = DEFAULT_LOCALE,
): string {
  if (!dueDate) {
    return '';
  }

  return formatNearDate(dueDate, { locale, granularity: 'day' }) || dueDate;
}

/** The one status a task shows; `null` for an open task with nothing pressing about it. */
export function getTaskStatus(
  task: Pick<TaskDisplayData, 'cancelled_at' | 'completed_at' | 'is_overdue' | 'due_date'>,
): TaskStatus | null {
  if (task.cancelled_at) {
    return 'cancelled';
  }
  if (task.completed_at) {
    return 'completed';
  }
  if (task.is_overdue) {
    return 'overdue';
  }

  return isTaskDueSoon(task) ? 'due_soon' : null;
}

/** Whether an open task's due date lands within three days; false once it is already overdue. */
export function isTaskDueSoon(task: Pick<TaskDisplayData, 'due_date' | 'is_overdue'>): boolean {
  if (!task.due_date || task.is_overdue) {
    return false;
  }

  const today = todayIso();
  const dueDay = formatDate(task.due_date, { format: 'iso' });

  return dueDay >= today && dueDay <= addDaysIso(today, 3);
}

const DAY_MS = 24 * 60 * 60 * 1000;

/**
 * Default period to suggest in the "no meeting happened" check-in dialog opened from a
 * periodicity-gap task.
 *
 * A periodicity-gap task's `due_date` is a deadline — created as roughly "today + N days" — not
 * the start of the gap being reported. Using it as the check-in's end date put the end before
 * the start as soon as the task went overdue (the ordinary case: these tasks are usually opened
 * *because* they are overdue). The end is always today; the start is reconstructed from how long
 * the institution had already gone without activity when the task was created
 * (`metadata.effective_days_since_activity`, set once by PeriodicityGapTaskHandler), carried
 * forward by the time elapsed since. Never returns a start after the end.
 */
export function getSuggestedCheckInRange(
  task: Pick<TaskDisplayData, 'created_at' | 'metadata'> | null | undefined,
): { start: Date; end: Date } {
  const end = new Date();
  const createdAt = task?.created_at ? new Date(task.created_at) : null;
  const rawDaysSinceActivity = task?.metadata?.effective_days_since_activity;
  const daysSinceActivityAtCreation =
    typeof rawDaysSinceActivity === 'number' ? rawDaysSinceActivity : null;

  let start: Date;
  if (createdAt && daysSinceActivityAtCreation !== null) {
    start = new Date(createdAt.getTime() - daysSinceActivityAtCreation * DAY_MS);
  } else if (createdAt) {
    start = createdAt;
  } else {
    start = new Date(end.getTime() - 14 * DAY_MS);
  }

  return start > end ? { start: end, end } : { start, end };
}
