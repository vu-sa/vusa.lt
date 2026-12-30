<template>
  <CollectionPage
    :row-actions="taskRowActions"
    :source
    :collection="`tasks-${scope}`"
    :eyebrow
    :title="$t('tasks.collection.title')"
    default-view="preview"
    :available-views="['preview', 'table', 'rows']"
    :item-key="taskKey"
    :columns
    record-dates
    table-fixed
    :quick-filters
    :search-placeholder="entityText('search', 'task')"
    @row-action="(item, key) => runAction(item, key as TaskActionKey)"
    @quick-filter="toggleQuickFilter"
  >
    <template v-if="scope === 'mine' && canViewAllTasks" #actions>
      <Button as-child variant="outline" size="lg">
        <Link :href="route('tasks.summary')">
          {{ entityText('all', 'task') }}
          <ArrowRight aria-hidden="true" />
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <TaskRow
        :task="item"
        :actions="view === 'preview' ? [] : recordActions"
        :loading="loadingTaskId === item.id"
        :hide-actions="view === 'preview'"
        @open="detailDialogs.openTaskDetail(item)"
        @action="(key) => runAction(item, key)"
      />
    </template>

    <template #cell="{ item, column }">
      <TaskCompletionControl
        v-if="column.key === 'status'"
        :task="item"
        :loading="loadingTaskId === item.id"
        @toggle="toggleCompletion(item)"
      />

      <CollectionPrimaryCell
        v-else-if="column.key === 'name'"
        clickable
        :title-lines="2"
        :sub="item.description ?? undefined"
        @open="detailDialogs.openTaskDetail(item)"
      >
        <span :class="item.completed_at && 'text-muted-foreground line-through'">{{
          item.name
        }}</span>
      </CollectionPrimaryCell>

      <template v-else-if="column.key === 'subject'">
        <span
          v-if="isOrphanedTask(item)"
          class="text-xs text-muted-foreground"
          :title="$t('tasks.orphaned_description')"
        >
          {{ $t('tasks.orphaned') }}
        </span>
        <Link
          v-else-if="getTaskableUrl(item)"
          :href="getTaskableUrl(item)!"
          class="line-clamp-2 text-sm hover:text-brand"
        >
          {{ subjectLabel(item) }}
        </Link>
        <span v-else class="line-clamp-2 text-sm">{{ subjectLabel(item) }}</span>
      </template>

      <UsersAvatarGroup
        v-else-if="column.key === 'users'"
        :users="item.users ?? []"
        :size="28"
        :max="3"
      />

      <div v-else-if="column.key === 'due_date'" class="flex flex-col gap-0.5 text-sm tabular-nums">
        <StatusText
          v-if="item.is_overdue && !item.completed_at"
          :status="taskStatuses.overdue"
          class="text-xs font-medium"
        />
        <StatusText
          v-if="item.due_date && isTaskDueSoon(item)"
          :status="{
            ...taskStatuses.due_soon,
            label: formatTaskDueDate(item.due_date, dateLocale),
          }"
        />
        <span v-else>{{ item.due_date ? formatTaskDueDate(item.due_date, dateLocale) : '—' }}</span>
      </div>
    </template>

    <template #preview="{ item }">
      <TaskPreview
        :key="item.id"
        :task="item"
        :actions="taskPreviewActions(item)"
        @select="(key) => runAction(item, key)"
      />
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :title="$t('tasks.collection.empty_title')"
        :description="emptyDescription"
      />
    </template>
  </CollectionPage>

  <ConfirmDialog
    :open="taskPendingDeletion !== null"
    :title="$t('tasks.delete_confirm_title')"
    :description="$t('tasks.delete_confirm_description', { name: taskPendingDeletion?.name ?? '' })"
    :confirm-label="$t('common.delete')"
    destructive
    @update:open="!$event && (taskPendingDeletion = null)"
    @confirm="deleteTask"
  />

  <TaskDetailDialog
    v-if="detailDialogs.selectedDetailTask.value"
    :open="detailDialogs.showTaskDetail.value"
    :task="detailDialogs.selectedDetailTask.value"
    :actions="taskPreviewActions(detailDialogs.selectedDetailTask.value)"
    @close="detailDialogs.closeTaskDetail"
    @report="detailDialogs.reportFromDetail"
    @action="runDetailAction"
  />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState, StatusText } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  useDatabaseCollectionSource,
  type DatabaseFacetDefinition,
} from '@/Composables/useCollectionSource';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { withOptimisticRollback } from '@/Composables/useOptimisticVisit';
import { useTaskActionDialogs } from '@/Composables/useTaskActionDialogs';
import {
  canCompleteByHand,
  formatTaskDueDate,
  getTaskableUrl,
  isOrphanedTask,
  isTaskDueSoon,
  type TaskDisplayData as TaskPresentationData,
} from '@/Composables/useTaskPresentation';
import { taskStatuses } from '@/Constants/statusIcons';
import {
  getTaskActions,
  getTaskRowActions,
  type TaskAction,
  type TaskActionKey,
} from '@/Features/Admin/TaskManager/taskActions';
import TaskCompletionControl from '@/Features/Admin/TaskManager/TaskCompletionControl.vue';
import TaskPreview from '@/Features/Admin/TaskManager/TaskPreview.vue';
import TaskRow from '@/Features/Admin/TaskManager/TaskRow.vue';
import { TaskActionType } from '@/Types/TaskTypes';
import { entityText } from '@/Utils/entityText';

const TaskDetailDialog = defineAsyncComponent(
  () => import('@/Features/Admin/TaskManager/TaskDetailDialog.vue'),
);

type TaskDisplayData = TaskPresentationData & { updated_at?: string | null };

type Scope = 'mine' | 'tenant';

interface TaskCounts {
  pending: number;
  overdue: number;
  auto: number;
  assigned: number;
  completed: number;
  past_terms: number;
  /** Own automatic tasks left off the list because their deadline is still far away. */
  later: number;
}

const props = defineProps<{
  scope: Scope;
  data: TaskDisplayData[];
  meta: { total: number; per_page: number; current_page: number; last_page: number };
  /** The `?item=` task, resolved in scope even when it is not on the first page. */
  linkedTask?: TaskDisplayData | null;
  taskCounts: TaskCounts;
  canViewAllTasks: boolean;
  tenants: { id: number; shortname: string }[];
}>();

const { locale: dateLocale } = useDateFormatter();
const detailDialogs = useTaskActionDialogs();

const eyebrow = computed(() =>
  props.scope === 'tenant'
    ? $t('shell.workspaces.atstovavimas.title')
    : $t('shell.workspaces.pradzia.title'),
);

const taskKey = (task: TaskDisplayData) => String(task.id);

// A linked task past the first page leads the list, so the preview can open on it.
const initialItems = computed(() => {
  const linked = props.linkedTask;
  if (!linked || props.data.some((task) => task.id === linked.id)) {
    return props.data;
  }

  return [linked, ...props.data];
});

const facets = computed<DatabaseFacetDefinition[]>(() => [
  {
    field: 'completion',
    label: $t('tasks.collection.facet_completion'),
    single: true,
    values: [
      { value: 'pending', label: $t('tasks.collection.pending') },
      { value: 'completed', label: $t('tasks.collection.completed') },
      { value: 'all', label: $t('tasks.collection.all') },
    ],
  },
  {
    field: 'action_type',
    label: $t('tasks.collection.facet_type'),
    values: Object.values(TaskActionType).map((type) => ({
      value: type,
      label: $t(`tasks.collection.types.${type}`),
    })),
  },
  {
    field: 'taskable_type',
    label: $t('tasks.collection.facet_subject'),
    values: [
      { value: 'institution', label: $t('Institucijos') },
      { value: 'meeting', label: $t('Posėdžiai') },
      { value: 'reservation', label: $t('Rezervacijos') },
    ],
  },
  ...(props.scope === 'tenant' && props.tenants.length > 1
    ? [
        {
          field: 'tenant',
          label: $t('forms.fields.tenant'),
          values: props.tenants.map((tenant) => ({
            value: String(tenant.id),
            label: tenant.shortname,
          })),
        },
      ]
    : []),
  {
    field: 'overdue',
    label: $t('tasks.collection.facet_deadline'),
    single: true,
    values: [{ value: '1', label: $t('tasks.collection.overdue') }],
  },
  {
    field: 'auto',
    label: $t('tasks.collection.facet_completing'),
    single: true,
    values: [{ value: '1', label: $t('tasks.collection.automatic') }],
  },
  ...(props.scope === 'tenant'
    ? [
        {
          field: 'assigned',
          label: $t('tasks.collection.facet_assigned'),
          single: true,
          values: [{ value: 'me', label: $t('tasks.collection.assigned_to_me') }],
        },
      ]
    : [
        {
          field: 'later',
          label: $t('tasks.collection.facet_later'),
          single: true,
          forget: true,
          values: [{ value: '1', label: $t('tasks.collection.later') }],
        },
        {
          field: 'past_terms',
          label: $t('tasks.collection.facet_term'),
          single: true,
          forget: true,
          values: [{ value: '1', label: $t('tasks.collection.past_terms') }],
        },
      ]),
]);

const source = useDatabaseCollectionSource<TaskDisplayData>({
  endpoint: route('api.v1.admin.tasks.index', { scope: props.scope }),
  initial: {
    items: initialItems.value,
    total: props.meta.total,
    perPage: props.meta.per_page,
    currentPage: props.meta.current_page,
    lastPage: props.meta.last_page,
  },
  defaultSort: 'due_date:asc',
  sortOptions: () => [
    { value: 'due_date:asc', label: $t('tasks.collection.sort_due') },
    { value: 'created_at:desc', label: $t('tasks.collection.sort_newest') },
    { value: 'created_at:asc', label: `${$t('Sukurta')} · ↑` },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} · ↑` },
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} · ↓` },
  ],
  facets,
});

// The action window reloads the page after it saves; refetch through the source so the list keeps
// the filters it shows rather than whatever URL Inertia reloaded.
watch(
  () => props.data,
  () => source.refresh(),
);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'status', label: '', class: 'w-12', pinned: true },
  { key: 'name', label: $t('tasks.collection.column_task'), pinned: true },
  { key: 'subject', label: $t('tasks.collection.column_subject'), class: 'w-44' },
  { key: 'users', label: $t('tasks.collection.column_assignees'), class: 'w-36' },
  { key: 'due_date', label: $t('tasks.collection.column_due'), class: 'w-32' },
]);

// --- Quick filters carry their counts; they replace the old stat cards --------------------------

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  const filters = source.filters.value;

  return [
    {
      id: 'overdue',
      label: quickFilterLabel($t('tasks.collection.overdue'), props.taskCounts.overdue),
      active: filters.overdue === '1',
    },
    ...(props.scope === 'tenant'
      ? [
          {
            id: 'assigned',
            label: quickFilterLabel(
              $t('tasks.collection.assigned_to_me'),
              props.taskCounts.assigned,
            ),
            active: filters.assigned === 'me',
          },
        ]
      : []),
    {
      id: 'auto',
      label: quickFilterLabel($t('tasks.collection.automatic'), props.taskCounts.auto),
      active: filters.auto === '1',
    },
    {
      id: 'completed',
      label: quickFilterLabel($t('tasks.collection.completed'), props.taskCounts.completed),
      active: filters.completion === 'completed',
    },
    ...(props.scope === 'mine' && (props.taskCounts.later > 0 || filters.later === '1')
      ? [
          {
            id: 'later',
            label: quickFilterLabel($t('tasks.collection.later'), props.taskCounts.later),
            active: filters.later === '1',
          },
        ]
      : []),
    ...(props.scope === 'mine' && (props.taskCounts.past_terms > 0 || filters.past_terms === '1')
      ? [
          {
            id: 'past_terms',
            label: quickFilterLabel($t('tasks.collection.past_terms'), props.taskCounts.past_terms),
            active: filters.past_terms === '1',
          },
        ]
      : []),
  ];
});

function toggleQuickFilter(id: string): void {
  const active = quickFilters.value.find((filter) => filter.id === id)?.active ?? false;
  const values: Record<string, [string, string]> = {
    overdue: ['overdue', '1'],
    assigned: ['assigned', 'me'],
    auto: ['auto', '1'],
    completed: ['completion', 'completed'],
    later: ['later', '1'],
    past_terms: ['past_terms', '1'],
  };
  const [field, value] = values[id] ?? [];

  if (field) {
    source.setFilter(field, active ? undefined : value);
  }
}

const isFiltered = computed(
  () => source.query.value.trim() !== '' || source.activeFilterCount.value > 0,
);

const emptyDescription = computed(() => {
  if (props.scope === 'tenant') {
    return $t('tasks.collection.empty_description_tenant');
  }

  return props.taskCounts.later > 0
    ? $t('tasks.collection.empty_description_later')
    : $t('tasks.collection.empty_description_mine');
});

// --- Actions ------------------------------------------------------------------------------------

const subjectLabel = (task: TaskDisplayData): string =>
  isOrphanedTask(task) ? $t('tasks.orphaned') : (task.taskable?.name ?? task.taskable_type);

function runDetailAction(key: TaskActionKey): void {
  const task = detailDialogs.selectedDetailTask.value;
  detailDialogs.closeTaskDetail();
  if (task) {
    runAction(task, key);
  }
}

function runAction(task: TaskDisplayData, key: TaskActionKey): void {
  switch (key) {
    case 'open': {
      const url = new URL(window.location.href);
      url.searchParams.set('item', String(task.id));
      window.history.replaceState(window.history.state, '', url.toString());
      detailDialogs.openTaskDetail(task);
      break;
    }
    case 'report':
      detailDialogs.openReportWindow(task);
      break;
    case 'complete':
      toggleCompletion(task);
      break;
    case 'delete':
      taskPendingDeletion.value = task;
      break;
  }
}

const loadingTaskId = ref<string | null>(null);
const pendingActionKey = ref<TaskActionKey | null>(null);
const isPending = (id: string) => loadingTaskId.value === id;
const withPending = (task: TaskDisplayData, actions: TaskAction[]): TaskAction[] =>
  actions.map((action) => ({
    ...action,
    disabled: action.disabled || isPending(task.id),
    loading: action.loading || (isPending(task.id) && pendingActionKey.value === action.key),
  }));
const taskRowActions = (task: TaskDisplayData) => withPending(task, getTaskRowActions(task));
const taskPreviewActions = (task: TaskDisplayData) => withPending(task, getTaskActions(task));

/**
 * Optimistic: the row flips at once and stays in place, so unticking it again is the undo.
 * Only the counts reload; the list catches up on the next filter or refresh.
 */
function toggleCompletion(task: TaskDisplayData): void {
  if (loadingTaskId.value || !canCompleteByHand(task)) {
    return;
  }

  const completed = !task.completed_at;
  const undo = source.patchItems([String(task.id)], {
    completed_at: completed ? new Date().toISOString() : null,
  });
  loadingTaskId.value = task.id;
  pendingActionKey.value = 'complete';

  router.post(
    route('tasks.updateCompletionStatus', task.id),
    { completed },
    withOptimisticRollback(
      () => {
        undo();
        toast.error($t('tasks.collection.completing_failed'));
      },
      {
        only: ['taskCounts', 'flash'],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
          loadingTaskId.value = null;
          pendingActionKey.value = null;
        },
      },
      () => source.refresh(),
    ),
  );
}

const taskPendingDeletion = ref<TaskDisplayData | null>(null);

function deleteTask(): void {
  const task = taskPendingDeletion.value;
  taskPendingDeletion.value = null;
  if (!task || loadingTaskId.value) {
    return;
  }

  loadingTaskId.value = task.id;
  pendingActionKey.value = 'delete';
  const undo = source.hideItems([String(task.id)]);

  router.delete(
    route('tasks.destroy', task.id),
    withOptimisticRollback(
      undo,
      {
        only: ['taskCounts', 'flash'],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
          loadingTaskId.value = null;
          pendingActionKey.value = null;
        },
      },
      () => source.refresh(),
    ),
  );
}
</script>
