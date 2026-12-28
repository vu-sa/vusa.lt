<template>
  <CollectionRow
    :actions="hideActions ? [] : (actions ?? getTaskRowActions(task))"
    :class="['px-3 py-2.5 sm:px-4', task.completed_at && ROW_MUTED_CLASS]"
    data-slot="task-row"
    @select="(key) => emit('action', key as TaskActionKey)"
  >
    <template #lead>
      <TaskCompletionControl :task :loading @toggle="emit('action', 'complete')" />
    </template>

    <CollectionPrimaryCell :title-lines="2" clickable @open="emit('open')">
      <span :class="task.completed_at && 'line-through'">{{ task.name }}</span>
      <template #sub>
        <span class="flex items-center gap-1">
          <span class="min-w-0 truncate">{{ subject }}</span>
          <template v-if="task.cancelled_at">
            <span aria-hidden="true" class="shrink-0">·</span>
            <span class="shrink-0">{{ $t('tasks.cancelled') }}</span>
          </template>
          <template v-else-if="task.is_overdue && !task.completed_at">
            <span aria-hidden="true" class="shrink-0">·</span>
            <StatusText :status="taskStatuses.overdue" class="shrink-0 font-medium" />
            <template v-if="task.due_date">
              <span aria-hidden="true" class="shrink-0">·</span>
              <span class="shrink-0">{{ dueDateLabel }}</span>
            </template>
          </template>
          <template v-else-if="task.due_date">
            <span aria-hidden="true" class="shrink-0">·</span>
            <StatusText v-if="dueSoonStatus" :status="dueSoonStatus" class="shrink-0" />
            <span v-else class="shrink-0">{{ dueDateLabel }}</span>
          </template>
        </span>
      </template>
    </CollectionPrimaryCell>
  </CollectionRow>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_MUTED_CLASS } from '@/Components/Collection/rowList';
import { StatusText } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import {
  formatTaskDueDate,
  isOrphanedTask,
  isTaskDueSoon,
  type TaskDisplayData,
} from '@/Composables/useTaskPresentation';
import { taskStatuses, type StatusPresentation } from '@/Constants/statusIcons';

import { getTaskRowActions, type TaskActionKey } from './taskActions';
import TaskCompletionControl from './TaskCompletionControl.vue';

/**
 * One task as a list row: the collection's rows view and every embedded task list on a record
 * page (meeting, institution, user) draw the same thing.
 */
const props = defineProps<{
  task: TaskDisplayData;
  actions?: CollectionRowAction[];
  loading?: boolean;
  /** Beside the preview pane the row only selects; the pane carries the actions. */
  hideActions?: boolean;
}>();

const emit = defineEmits<{
  open: [];
  action: [key: TaskActionKey];
}>();

const { locale: dateLocale } = useDateFormatter();

const subject = computed(() =>
  isOrphanedTask(props.task)
    ? $t('tasks.orphaned')
    : (props.task.taskable?.name ?? props.task.taskable_type),
);

const dueDateLabel = computed(() => formatTaskDueDate(props.task.due_date, dateLocale.value));
const dueSoonStatus = computed<StatusPresentation | null>(() =>
  isTaskDueSoon(props.task) ? { ...taskStatuses.due_soon, label: dueDateLabel.value } : null,
);
</script>
