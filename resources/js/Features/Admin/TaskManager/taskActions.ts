import {
  ArrowUpRight,
  Check,
  FileCheck,
  FilePlus2,
  Megaphone,
  RotateCcw,
  Trash2,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import {
  canCompleteByHand,
  getMeetingAgendaUrl,
  isAgendaCreationTask,
  isAgendaTask,
  isInstitutionTask,
  isMeetingTask,
  isOrphanedTask,
  isPeriodicityGapTask,
  type TaskDisplayData,
} from '@/Composables/useTaskPresentation';
import { entityText } from '@/Utils/entityText';

export type TaskActionKey = 'open' | 'report' | 'agenda' | 'complete' | 'delete';

export interface TaskAction extends CollectionRowAction {
  key: TaskActionKey;
  /** The workflow action that takes the labelled row slot. */
  primary?: boolean;
  /** One word, for the labelled first button of a row. */
  shortLabel: string;
}

/** Everything a person can do with a task, in the order the preview pane lists it. */
export function getTaskActions(task: TaskDisplayData): TaskAction[] {
  const actions: TaskAction[] = [];

  if (
    !task.completed_at &&
    isPeriodicityGapTask(task) &&
    isInstitutionTask(task) &&
    !isOrphanedTask(task)
  ) {
    // The action window then asks whether a meeting took place or there was none.
    actions.push({
      key: 'report',
      label: $t('tasks.periodicity_gap.report_no_meeting'),
      shortLabel: $t('tasks.short_actions.report'),
      icon: Megaphone,
      primary: true,
    });
  }

  const agendaUrl =
    !task.completed_at && isAgendaTask(task) && isMeetingTask(task) && !isOrphanedTask(task)
      ? getMeetingAgendaUrl(task)
      : null;
  if (agendaUrl) {
    const isCreation = isAgendaCreationTask(task);
    actions.push({
      key: 'agenda',
      label: isCreation ? entityText('add', 'agendaItem') : $t('tasks.agenda.action_view_agenda'),
      shortLabel: isCreation
        ? $t('tasks.short_actions.agenda_add')
        : $t('tasks.short_actions.agenda_view'),
      icon: isCreation ? FilePlus2 : FileCheck,
      href: agendaUrl,
      primary: true,
    });
  }

  if (canCompleteByHand(task)) {
    actions.push(
      task.completed_at
        ? {
            key: 'complete',
            label: $t('tasks.collection.reopen'),
            shortLabel: $t('tasks.short_actions.reopen'),
            icon: RotateCcw,
          }
        : {
            key: 'complete',
            label: $t('tasks.collection.complete'),
            shortLabel: $t('tasks.short_actions.complete'),
            icon: Check,
            primary: actions.length === 0,
          },
    );
  }

  if (task.can_delete) {
    actions.push({
      key: 'delete',
      label: $t('common.delete'),
      shortLabel: $t('common.delete'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
}

/** Completion stays on the row checkbox, so Atidaryti leads unless a workflow step is due. */
export function getTaskRowActions(task: TaskDisplayData): TaskAction[] {
  const actions = getTaskActions(task).filter((action) => action.key !== 'complete');
  const stepDue = actions.some((action) => action.primary);

  return [
    {
      key: 'open',
      label: $t('common.open'),
      shortLabel: $t('common.open'),
      role: 'open',
      icon: ArrowUpRight,
      primary: !stepDue,
      menuOnly: stepDue,
    },
    ...actions,
  ];
}
