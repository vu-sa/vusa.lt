<template>
  <OverviewSection
    data-slot="attention-queue"
    data-tour="tasks-card"
    :title="$t('home.tasks_title')"
    :count="stats.total"
    :href="moreHref"
    :href-label="entityText('all', 'task')"
    :empty="tasks.length === 0"
    :empty-text="
      stats.total > 0 ? $t('Artimiausiu metu užduočių nėra') : $t('Šiuo metu nieko nelaukia')
    "
  >
    <CollectionRowList
      :items="rows"
      frame="panel"
      :item-key="(task) => task.id"
      :row-hover="(task) => Boolean(task.href)"
    >
      <template #default="{ item: task }">
        <component
          :is="task.href ? Link : 'div'"
          :href="task.href ?? undefined"
          :prefetch="task.href ? true : undefined"
          :class="cn(ROW_LINK_CLASS, 'flex-col gap-1 sm:flex-row sm:items-center sm:gap-4')"
        >
          <span class="min-w-0 flex-1">
            <span :class="[ROW_TITLE_CLASS, 'block font-semibold! text-pretty']">{{
              task.name
            }}</span>
            <span v-if="task.context" :class="[ROW_SUB_CLASS, 'mt-0.5 block']">{{
              task.context
            }}</span>
          </span>
          <StatusText
            v-if="task.due && task.isOverdue"
            :status="taskStatuses.overdue"
            class="shrink-0 py-1 text-xs font-medium tabular-nums sm:pr-2"
          >
            <time
              :datetime="task.dueAt"
              :title="formatDateTime(task.dueAt)"
              :aria-label="$t('home.overdue_due_date', { date: formatDateTime(task.dueAt) })"
              class="text-status-danger"
            >
              {{ task.due }}
            </time>
          </StatusText>
          <time
            v-else-if="task.due"
            :datetime="task.dueAt"
            :title="formatDateTime(task.dueAt)"
            class="inline-flex shrink-0 items-center gap-1.5 py-1 text-xs font-medium text-muted-foreground tabular-nums sm:pr-2"
          >
            <CalendarClock class="size-3.5" aria-hidden="true" />
            {{ task.due }}
          </time>
        </component>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection, StatusText } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { getMeetingAgendaUrl, getTaskableUrl } from '@/Composables/useTaskPresentation';
import { taskStatuses } from '@/Constants/statusIcons';
import { entityText } from '@/Utils/entityText';
import { cn } from '@/Utils/Shadcn/utils';

import type { HomeTask } from './types';

const props = defineProps<{
  tasks: HomeTask[];
  stats: { total: number; overdue: number; dueSoon: number };
  moreHref: string;
}>();

const { formatNearDate, formatDateTime } = useDateFormatter();

const DAY_MS = 86_400_000;

// A past due date reads "vėluoja 2 d.", not "prieš 2 d.", so it never looks like a creation time.
const dueLabel = (task: HomeTask): string | null => {
  if (!task.due_date) {
    return null;
  }

  if (!task.is_overdue) {
    return formatNearDate(task.due_date, {
      thresholdDays: 9999,
      granularity: task.has_timed_deadline === false ? 'day' : 'time',
    });
  }

  const days = Math.floor((Date.now() - new Date(task.due_date).getTime()) / DAY_MS);

  return days > 0 ? $t('home.overdue_by', { days: String(days) }) : $t('home.overdue');
};

const rows = computed(() =>
  props.tasks.map((task) => {
    return {
      id: task.id,
      name: task.name,
      context: task.taskable?.name ?? null,
      // A meeting task lands on the agenda tab, ready to fill: one tap to the exact screen (R-a).
      href: task.taskable ? (getMeetingAgendaUrl(task) ?? getTaskableUrl(task)) : null,
      isOverdue: task.is_overdue,
      dueAt: task.due_date ?? undefined,
      due: dueLabel(task),
    };
  }),
);
</script>
