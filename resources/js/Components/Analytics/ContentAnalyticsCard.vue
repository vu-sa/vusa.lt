<template>
  <FormPanel :title="$t('analytics.title')" :icon="Eye" flush class="text-card-foreground">
    <template v-if="data?.partial" #action>
      <TooltipProvider>
        <Tooltip>
          <TooltipTrigger as-child>
            <button type="button" class="text-muted-foreground hover:text-foreground pointer-coarse:p-3" :aria-label="$t('analytics.partial_tooltip', { date: data.dataSince })">
              <Info class="size-3.5" />
            </button>
          </TooltipTrigger>
          <TooltipContent class="max-w-xs">
            {{ $t('analytics.partial_tooltip', { date: data.dataSince }) }}
          </TooltipContent>
        </Tooltip>
      </TooltipProvider>
    </template>

    <div v-if="isFetching && !data" class="flex flex-col gap-3 p-4" aria-hidden="true">
      <div class="grid grid-cols-2 gap-4">
        <Skeleton class="h-10" />
        <Skeleton class="h-10" />
      </div>
      <Skeleton class="h-16 w-full" />
    </div>

    <div v-else-if="!data?.available || !data.totals" class="p-4 text-xs text-muted-foreground">
      {{ $t('analytics.unavailable_title') }}
    </div>

    <div v-else class="flex flex-col divide-y divide-border" data-slot="content-analytics">
      <div class="flex flex-col gap-3 p-4">
        <TrafficFigures :figures compact />
        <TrafficTrendChart v-if="data.series.length > 1" :series="data.series" :summary compact />
        <p class="text-xs text-muted-foreground">
          {{ $t('analytics.since_published') }}: {{ formatRecordDate(data.since) }}
        </p>
      </div>

      <div v-if="data.totals.pageviews > 0" class="flex flex-col gap-2 p-4">
        <h4 class="text-xs font-medium text-muted-foreground">
          {{ $t('analytics.sources.title') }}
        </h4>
        <TrafficSourcesBreakdown :sources="data.sources" compact :referrer-limit="3" />
      </div>
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { Eye, Info } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { FormPanel } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useApi } from '@/Composables/useApi';
import type { ContentAnalyticsData } from '@/Types/api.d';
import { formatRecordDate } from '@/Utils/dateTime';

import TrafficFigures, { type TrafficFigure } from './TrafficFigures.vue';
import TrafficSourcesBreakdown from './TrafficSourcesBreakdown.vue';
import TrafficTrendChart from './TrafficTrendChart.vue';

const props = defineProps<{
  type: 'news' | 'page' | 'calendar';
  id: number | string;
}>();

const { data, isFetching } = useApi<ContentAnalyticsData>(
  route('api.v1.admin.analytics.content', { type: props.type, id: props.id }),
  // The card states its own unavailable case; a toast on every edit page when Umami is
  // down would be noise.
  { showErrorToast: false },
);

const figures = computed<TrafficFigure[]>(() => {
  const totals = data.value?.totals;

  if (!totals) {
    return [];
  }

  return [
    { key: 'pageviews', label: $t('analytics.pageviews'), value: totals.pageviews },
    { key: 'visitors', label: $t('analytics.visitors'), value: totals.visitors },
    ...(data.value?.firstWeek == null ? [] : [{ key: 'first_week', label: $t('analytics.first_week'), value: data.value.firstWeek }]),
  ];
});

// The sparkline's text twin (O17).
const summary = computed(() => {
  const series = data.value?.series ?? [];
  const peak = series.reduce((best, point) => Math.max(best, point.pageviews), 0);

  return $t('analytics.content_summary', {
    views: String(data.value?.totals?.pageviews ?? 0),
    date: formatRecordDate(data.value?.since ?? ''),
    peak: String(peak),
  });
});
</script>
