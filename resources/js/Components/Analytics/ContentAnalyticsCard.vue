<template>
  <FormPanel :title="$t('analytics.title')" :icon="Eye" flush class="text-card-foreground">
    <template v-if="data?.partial" #action>
      <TooltipProvider>
        <Tooltip>
          <TooltipTrigger as-child>
            <button
              type="button"
              class="text-muted-foreground hover:text-foreground pointer-coarse:p-3"
              :aria-label="$t('analytics.partial_tooltip', { date: data.dataSince })"
            >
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
      <Skeleton class="h-7 w-2/3" />
      <Skeleton class="h-16 w-full" />
    </div>

    <div v-else-if="!data?.available || !data.totals" class="p-4 text-xs text-muted-foreground">
      {{ $t('analytics.unavailable_title') }}
    </div>

    <div v-else class="flex flex-col gap-3 p-4" data-slot="content-analytics">
      <p
        class="flex flex-wrap items-baseline gap-x-2 text-sm text-muted-foreground"
        data-figure="pageviews"
      >
        <span class="text-2xl leading-none font-semibold text-foreground tabular-nums">{{
          data.totals.pageviews
        }}</span>
        {{
          $tChoice('analytics.views_since', data.totals.pageviews, {
            date: formatRecordDate(data.since),
          })
        }}
      </p>
      <ViewsLine
        v-if="data.series.length > 1 && data.totals.pageviews > 0"
        :series="data.series"
        compact
        :label="summary"
      />
      <p v-if="leader" class="text-xs text-muted-foreground" data-testid="sources-summary">
        {{
          $t('analytics.sources.leading', {
            group: $t(`analytics.sources.groups.${leader.group}`),
            share: String(leader.share),
          })
        }}
      </p>
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { Eye, Info } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { FormPanel } from '@/Components/Patterns';
import ViewsLine from '@/Components/Statistics/charts/ViewsLine.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useApi } from '@/Composables/useApi';
import type { ContentAnalyticsData } from '@/Types/api.d';
import { formatRecordDate } from '@/Utils/dateTime';

import { groupChannels, leadingChannel } from './trafficSources';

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

const leader = computed(() => leadingChannel(groupChannels(data.value?.sources.channels ?? [])));

// The line's text twin (O17).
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
