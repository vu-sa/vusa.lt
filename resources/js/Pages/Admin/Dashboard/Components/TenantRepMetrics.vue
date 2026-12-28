<template>
  <div class="space-y-3" data-slot="tenant-rep-metrics">
    <div
      v-if="loading && !data"
      class="flex flex-col gap-3"
      data-slot="tenant-rep-metrics-loading"
      aria-hidden="true"
    >
      <Skeleton v-for="row in 3" :key="row" class="h-12 w-full" />
    </div>
    <p v-else-if="!data" class="border-y border-border py-6 text-sm text-muted-foreground">
      {{ $t('visak.tenant_overview.rep_metrics_empty') }}
    </p>
    <template v-else>
      <RateProfile :rates :before-label />
      <p
        v-if="data.trendSince"
        class="text-xs text-muted-foreground"
        data-slot="tenant-rep-metrics-trend-legend"
      >
        {{ $t('metrics.trend.legend', { date: formatDate(data.trendSince) }) }}
      </p>
      <details class="space-y-2 text-xs text-muted-foreground">
        <summary class="cursor-pointer py-2">
          {{ $t('metrics.table.details') }}
        </summary>
        <dl class="space-y-1" data-slot="tenant-rep-metrics-periods">
          <div v-for="period in periods" :key="period.key">
            <dt class="inline font-medium">{{ period.label }}:</dt>
            <dd class="inline">
              {{
                period.value
                  ? `${period.value.label} · ${formatDate(period.value.from)} – ${formatDate(period.value.until)}`
                  : $t('metrics.baseline.unavailable')
              }}
            </dd>
          </div>
        </dl>
        <p>{{ $t('metrics.table.recording_definition') }}</p>
        <p>{{ $t('metrics.table.agenda_definition') }}</p>
        <p>{{ $t('metrics.table.task_definition') }}</p>
        <p v-if="data.trendSince" data-slot="tenant-rep-metrics-trend">
          {{
            $t('metrics.table.trend_definition', { days: 14, date: formatDate(data.trendSince) })
          }}
        </p>
        <p data-slot="tenant-rep-metrics-baseline">
          {{ $t('metrics.table.retrospective') }}
        </p>
      </details>
    </template>
  </div>
</template>

<script setup lang="ts">
import {
  CalendarCheck,
  CircleHelp,
  ListChecks,
  ListTodo,
  PenLine,
  UserRoundCheck,
  Vote,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, type Component } from 'vue';

import { repMetricTrend } from '@/Components/Overview/repMetricTrend';
import RateProfile, { type Rate } from '@/Components/Statistics/charts/RateProfile.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { formatDate } from '@/Utils/dateTime';

import type { TenantRepMetrics } from '../types';

const props = defineProps<{ data: TenantRepMetrics | null; loading: boolean }>();
const compactPeriod = (label?: string) =>
  label?.replace(
    /(\d{4})–(\d{4})/,
    (_, start: string, end: string) => `${start}–${end.slice(2)}`,
  ) ?? '—';
const beforeLabel = computed(() =>
  props.data?.baselinePeriod
    ? $t('metrics.table.compared_with', { term: compactPeriod(props.data.baselinePeriod.label) })
    : undefined,
);

const icons: Record<string, Component> = {
  recorded_within_week: CalendarCheck,
  agenda_completion: ListChecks,
  vote_information: Vote,
  task_completion: ListTodo,
  active_reps: UserRoundCheck,
  periodicity_gap: CircleHelp,
  own_recording: PenLine,
};

const rates = computed<Rate[]>(() =>
  (props.data?.metrics ?? []).map((metric) => {
    const trend = props.data?.trendSince ? repMetricTrend(metric) : null;

    return {
      key: metric.key,
      label: $t(`metrics.metrics.${metric.key}`),
      icon: icons[metric.key] ?? CircleHelp,
      value: metric.now,
      before: metric.baseline,
      average: null,
      counts: metric.whole > 0 ? `${metric.part} / ${metric.whole}` : undefined,
      change:
        trend && trend.direction !== 'flat' && props.data?.trendSince
          ? { by: trend.delta, against: formatDate(props.data.trendSince) ?? '' }
          : null,
    };
  }),
);

const periods = computed(() => [
  { key: 'current', label: $t('metrics.table.current_cadence'), value: props.data?.currentPeriod },
  {
    key: 'baseline',
    label: $t('metrics.table.comparison_cadence'),
    value: props.data?.baselinePeriod,
  },
]);
</script>
