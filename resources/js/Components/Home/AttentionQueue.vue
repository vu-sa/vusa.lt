<template>
  <OverviewSection
    data-slot="attention-queue"
    data-tour="tasks-card"
    :title="$t('home.tasks_title')"
    :count="stats.total"
    variant="editorial"
    content-ruled
    :href="moreHref"
    :href-label="remainingCount > 0 ? $t('ir dar :count', { count: String(remainingCount) }) : $t('Visos užduotys')"
    :empty="tasks.length === 0"
    :empty-text="stats.total > 0 ? $t('Artimiausiu metu užduočių nėra') : $t('Šiuo metu nieko nelaukia')"
  >
    <CollectionRowList
      :items="rows"
      class="overflow-hidden rounded-sm border-x border-border bg-card/25"
      frame="rules"
      :item-key="task => task.id"
      :row-hover="task => Boolean(task.href)"
    >
      <template #default="{ item: task }">
        <component
          :is="task.href ? Link : 'div'"
          :href="task.href ?? undefined"
          :prefetch="task.href ? true : undefined"
          :class="[ROW_LINK_CLASS, 'flex-col gap-1! px-4! py-3! sm:flex-row sm:items-center! sm:gap-4!']"
        >
          <span class="min-w-0 flex-1">
            <span class="block text-pretty text-[0.9375rem] font-semibold text-foreground">{{ task.name }}</span>
            <span v-if="task.context" class="mt-1 block text-[0.8125rem] text-muted-foreground">{{ task.context }}</span>
          </span>
          <time
            v-if="task.due"
            :datetime="task.dueAt"
            :title="formatDateTime(task.dueAt)"
            :aria-label="task.isOverdue ? $t('home.overdue_due_date', { date: formatDateTime(task.dueAt) }) : undefined"
            :class="[
              'inline-flex shrink-0 items-center gap-1.5 rounded-sm py-1 text-xs font-medium tabular-nums',
              task.isOverdue ? 'bg-status-danger-surface px-2 text-status-danger' : 'text-muted-foreground sm:pr-2',
            ]"
          >
            <component :is="task.isOverdue ? CircleAlert : CalendarClock" class="size-3.5" aria-hidden="true" />
            {{ task.due }}
          </time>
        </component>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarClock, CircleAlert } from '@lucide/vue';
import { computed } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { getMeetingAgendaUrl, getTaskableUrl } from '@/Composables/useTaskPresentation';
import { useDateFormatter } from '@/Composables/useDateFormatter';

import type { HomeTask } from './types';

const props = defineProps<{
  tasks: HomeTask[];
  stats: { total: number; overdue: number; dueSoon: number };
  remainingCount?: number;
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
    return formatNearDate(task.due_date, { thresholdDays: 9999, granularity: task.has_timed_deadline === false ? 'day' : 'time' });
  }

  const days = Math.floor((Date.now() - new Date(task.due_date).getTime()) / DAY_MS);

  return days > 0 ? $t('home.overdue_by', { days: String(days) }) : $t('home.overdue');
};

const rows = computed(() => props.tasks.map((task) => {
  return {
    id: task.id,
    name: task.name,
    context: task.taskable?.name ?? null,
    // A meeting task lands on the agenda tab, ready to fill: one tap to the exact screen (R-a).
    href: task.taskable ? (getMeetingAgendaUrl(task) ?? getTaskableUrl(task)) : null,
    isOverdue: task.is_overdue,
    dueAt: task.due_date,
    due: dueLabel(task),
  };
}));
</script>
