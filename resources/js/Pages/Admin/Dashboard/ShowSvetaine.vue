<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.svetaine.title')"
    :title="$t('svetaine.overview.title')"
    :head-title="`${$t('shell.workspaces.svetaine.title')} · ${$t('svetaine.overview.title')}`"
    :lead="$t('svetaine.overview.lead')"
  >
    <template v-if="tenants.length > 0" #actions>
      <NativeSelect
        class="w-48"
        :aria-label="$t('svetaine.overview.tenant')"
        :placeholder="$t('svetaine.overview.tenant')"
        :model-value="selectedTenantId"
        :options="tenantOptions"
        @update:model-value="handleTenantUpdateValue"
      />
    </template>

    <OverviewNumbers v-if="numbers.length > 0" :numbers />

    <WorkspaceSectionTiles workspace-key="svetaine" />

    <section v-if="tenants.length > 0" id="lankomumas" aria-labelledby="lankomumas-heading" class="flex min-w-0 flex-col gap-6 lg:gap-8">
      <header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3 border-b border-border pb-2" data-slot="statistics-chapter-heading">
        <div class="flex min-w-0 flex-col gap-1">
          <h2 id="lankomumas-heading" class="text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-3xl">
            {{ $t('svetaine.overview.traffic.title') }}
          </h2>
          <p class="text-sm text-muted-foreground">
            <span v-if="analytics?.hostname">{{ $t('analytics.hostname_hint', { hostname: analytics.hostname }) }}. </span>
            {{ $t('analytics.since_notice') }}
          </p>
        </div>
        <StatisticsModeSwitch
          :options="periodOptions"
          :label="$t('svetaine.overview.period')"
          test-id-prefix="traffic-period"
          @toggle="id => period = id as AnalyticsOverviewData['period']"
        />
      </header>

      <div v-if="isFetchingAnalytics && !analytics" class="flex flex-col gap-6" aria-hidden="true" data-slot="traffic-skeleton">
        <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-5">
          <Skeleton v-for="figure in 5" :key="figure" class="h-14" />
        </div>
        <Skeleton class="h-72 w-full" />
      </div>

      <EmptyState
        v-else-if="!analytics?.available"
        :icon="ChartArea"
        :title="$t('analytics.unavailable_title')"
        :description="$t('analytics.unavailable_description')"
      />

      <EmptyState
        v-else-if="!analytics.totals?.pageviews"
        :icon="ChartArea"
        :title="$t('analytics.empty_title')"
        :description="$t('analytics.empty_description')"
      />

      <template v-else>
        <TrafficFigures :figures="trafficFigures" />

        <StatisticsPanel :title="isMonthly ? $t('analytics.trend_monthly') : $t('analytics.trend')" :icon="ChartArea">
          <TrafficTrendChart :series="analytics.series" :summary="trafficSummary" />
        </StatisticsPanel>

        <div class="grid items-start gap-6 lg:grid-cols-12">
          <StatisticsPanel v-if="analytics.topPages.length > 0" :title="$t('svetaine.overview.top_pages')" :icon="FileText" class="lg:col-span-7">
            <TopPagesList :pages="analytics.topPages" />
          </StatisticsPanel>
          <StatisticsPanel :title="$t('analytics.sources.title')" :icon="Signpost" class="lg:col-span-5">
            <TrafficSourcesBreakdown :sources="analytics.sources" />
          </StatisticsPanel>
        </div>
      </template>
    </section>
  </OverviewPage>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChartArea, FileText, Signpost } from '@lucide/vue';
import { computed, ref } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import TrafficFigures, { type TrafficFigure } from '@/Components/Analytics/TrafficFigures.vue';
import TrafficSourcesBreakdown from '@/Components/Analytics/TrafficSourcesBreakdown.vue';
import TrafficTrendChart from '@/Components/Analytics/TrafficTrendChart.vue';
import { averageVisitSeconds, formatDuration, oneTimeVisitShare } from '@/Components/Analytics/trafficSources';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import WorkspaceSectionTiles from '@/Components/Overview/WorkspaceSectionTiles.vue';
import { EmptyState } from '@/Components/Patterns';
import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';
import { NativeSelect } from '@/Components/ui/native-select';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';
import TopPagesList from '@/Features/Admin/SiteAnalytics/TopPagesList.vue';
import type { AnalyticsOverviewData } from '@/Types/api.d';

import { summarizeTrafficTrend } from './Composables/trafficTrend';

const props = defineProps<{
  tenants: App.Entities.Tenant[];
  providedTenant: App.Entities.Tenant | null;
  counts: { newsDrafts: number | null; calendarDrafts: number | null; news: number | null; pages: number | null };
}>();

const tenantOptions = computed(() =>
  props.tenants.map(tenant => ({
    value: tenant.id,
    label: tenant.shortname,
  })));

const selectedTenantId = computed(() => props.providedTenant?.id ?? undefined);

const handleTenantUpdateValue = (value: number | string | null) => {
  if (value != null && value !== '') {
    router.reload({ data: { tenant_id: Number(value) } });
  }
};

// Each number opens the list it counts, narrowed to the same unit (O17).
const numbers = computed<OverviewNumberItem[]>(() => {
  const tenantId = props.providedTenant?.id;
  const listing = (routeName: string, filter: Record<string, unknown> = {}) =>
    route(routeName, { filters: JSON.stringify({ ...filter, tenant_id: tenantId }) });

  const candidates: (OverviewNumberItem & { hidden: boolean })[] = [
    {
      key: 'news_drafts',
      label: $t('svetaine.overview.numbers.news_drafts'),
      value: props.counts.newsDrafts ?? 0,
      href: listing('news.index', { draft: true }),
      tone: 'attention',
      hidden: props.counts.newsDrafts === null,
    },
    {
      key: 'calendar_drafts',
      label: $t('svetaine.overview.numbers.calendar_drafts'),
      value: props.counts.calendarDrafts ?? 0,
      href: listing('calendar.index', { is_draft: true }),
      tone: 'attention',
      hidden: props.counts.calendarDrafts === null,
    },
    {
      key: 'news',
      label: $t('svetaine.overview.numbers.news'),
      value: props.counts.news ?? 0,
      href: listing('news.index'),
      hidden: props.counts.news === null,
    },
    {
      key: 'pages',
      label: $t('svetaine.overview.numbers.pages'),
      value: props.counts.pages ?? 0,
      href: listing('pages.index'),
      hidden: props.counts.pages === null,
    },
  ];

  return candidates.filter(candidate => !candidate.hidden).map(({ hidden: _hidden, ...number }) => number);
});

/**
 * Tenant-scoped traffic from the self-hosted Umami instance. The URL is computed so that
 * changing either the tenant or the period re-fetches; `refetch` watches it.
 */
const period = ref<AnalyticsOverviewData['period']>('30d');

const periodOptions = computed(() => (['7d', '30d', '12m'] as const).map(id => ({
  id,
  label: $t(`analytics.period_${id}`),
  active: period.value === id,
})));

const analyticsUrl = computed(() => route('api.v1.admin.analytics.overview', {
  tenant_id: props.providedTenant?.id,
  period: period.value,
}));

const { data: analytics, isFetching: isFetchingAnalytics } = useApi<AnalyticsOverviewData>(
  analyticsUrl,
  {
    refetch: true,
    immediate: Boolean(props.providedTenant?.id),
    // The section renders its own unavailable state; a toast on every dashboard load
    // whenever Umami is down would be noise.
    showErrorToast: false,
  },
);

// The figure's text twin (O17): the plot alone must never be the only carrier of the message.
const trafficSummary = computed(() => {
  const totals = analytics.value?.totals;
  const trend = summarizeTrafficTrend(analytics.value?.series ?? []);

  if (!totals || !trend) {
    return '';
  }

  return `${$t('svetaine.overview.traffic.summary', {
    views: String(totals.pageviews),
    visitors: String(totals.visitors),
    date: trend.peakDate,
    peak: String(trend.peakViews),
  })} ${$t(`svetaine.overview.traffic.${trend.direction}`)}`;
});

/** 12 months come back per month; the panel title says which. */
const isMonthly = computed(() => (analytics.value?.series.length ?? 0) > 0 && period.value === '12m');

const trafficFigures = computed<TrafficFigure[]>(() => {
  const totals = analytics.value?.totals;

  if (!totals) {
    return [];
  }

  const averageVisit = averageVisitSeconds(totals);
  const onePage = oneTimeVisitShare(totals);

  return [
    { key: 'pageviews', label: $t('analytics.pageviews'), value: totals.pageviews },
    { key: 'visitors', label: $t('analytics.visitors'), value: totals.visitors },
    { key: 'visits', label: $t('analytics.visits'), value: totals.visits },
    { key: 'avg_visit', label: $t('analytics.avg_visit'), value: averageVisit === null ? '–' : formatDuration(averageVisit) },
    { key: 'one_page', label: $t('analytics.one_page_visits'), value: onePage === null ? '–' : `${onePage}%` },
  ];
});
</script>
