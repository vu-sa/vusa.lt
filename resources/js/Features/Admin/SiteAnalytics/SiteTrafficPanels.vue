<template>
  <ChartPanel
    :title="$t(isMonthly ? 'analytics.trend_monthly' : 'analytics.trend')"
    :icon="ChartArea"
    :views="trendViews"
    :table="trendTable"
    :summary
    data-testid="traffic-trend"
  >
    <template #default="{ view }">
      <ViewsCalendar
        v-if="view === 'calendar'"
        :series="analytics.series"
        :label="$t('analytics.trend')"
      />
      <ViewsLine
        v-else
        :series="analytics.series"
        :label="$t(isMonthly ? 'analytics.trend_monthly' : 'analytics.trend')"
      />
    </template>
  </ChartPanel>

  <div class="grid items-start gap-6 lg:grid-cols-12">
    <ChartPanel
      v-if="analytics.topPages.length > 0"
      :title="$t('svetaine.overview.top_pages')"
      :icon="FileText"
      :views="pageViews"
      :table="pageTable"
      class="lg:col-span-7"
      data-testid="traffic-pages"
    >
      <template #default="{ view }">
        <template v-if="view === 'areas'">
          <ul class="flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-muted-foreground">
            <li v-for="kind in shownKinds" :key="kind.id" class="flex items-center gap-1.5">
              <span
                class="size-3 rounded-sm"
                :style="{ background: `var(--plot-${kind.tone})` }"
                aria-hidden="true"
              />
              <component :is="kind.icon" class="size-3.5" aria-hidden="true" />
              {{ $t(`analytics.kinds.${kind.id}`) }}
            </li>
          </ul>
          <ShareTiles
            :parts="pageParts"
            plain
            :height="280"
            :label="$t('svetaine.overview.top_pages')"
          />
        </template>
        <TopPagesList v-else :pages="analytics.topPages" />
      </template>
    </ChartPanel>

    <ChartPanel
      :title="$t('analytics.sources.title')"
      :icon="Signpost"
      :views="[{ id: 'areas', label: $t('analytics.views.areas') }]"
      :table="sourceTable"
      class="lg:col-span-5"
      data-testid="traffic-sources"
    >
      <p v-if="sources.length === 0" class="text-sm text-muted-foreground">
        {{ $t('analytics.sources.empty') }}
      </p>
      <template v-else>
        <ShareTiles :parts="sources" :height="200" :label="$t('analytics.sources.title')" />
        <div v-if="analytics.sources.referrers.length > 0" class="flex flex-col gap-1.5">
          <h4 class="text-xs font-medium text-muted-foreground">
            {{ $t('analytics.sources.referrers') }}
          </h4>
          <ol
            class="divide-y divide-border border-y border-border text-sm"
            data-slot="traffic-referrers"
          >
            <li
              v-for="referrer in analytics.sources.referrers.slice(0, 8)"
              :key="referrer.domain"
              class="flex items-center justify-between gap-4 py-1.5"
            >
              <span class="truncate">{{ referrer.domain }}</span>
              <span class="shrink-0 tabular-nums">{{ referrer.visitors }}</span>
            </li>
          </ol>
        </div>
      </template>
    </ChartPanel>
  </div>
</template>

<script setup lang="ts">
import {
  CalendarDays,
  ChartArea,
  CircleDashed,
  FileText,
  House,
  Newspaper,
  Signpost,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { groupChannels } from '@/Components/Analytics/trafficSources';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import ShareTiles from '@/Components/Statistics/charts/ShareTiles.vue';
import ViewsCalendar from '@/Components/Statistics/charts/ViewsCalendar.vue';
import ViewsLine from '@/Components/Statistics/charts/ViewsLine.vue';
import { useBelow } from '@/Composables/useAtLeast';
import type { AnalyticsOverviewData } from '@/Types/api.d';

import TopPagesList from './TopPagesList.vue';

const props = defineProps<{ analytics: AnalyticsOverviewData; summary: string }>();

/** A year comes back by month, which a month's calendar can't show. */
const isMonthly = computed(() => props.analytics.period === '12m');
const trendViews = computed(() => [
  { id: 'line', label: $t('analytics.views.line') },
  ...(isMonthly.value ? [] : [{ id: 'calendar', label: $t('analytics.views.calendar') }]),
]);
const trendTable = computed(() => [
  [$t('analytics.date'), $t('analytics.pageviews'), $t('analytics.visitors')],
  ...props.analytics.series.map((point) => [
    point.date.slice(0, isMonthly.value ? 7 : 10),
    point.pageviews,
    point.visitors,
  ]),
]);

const kinds = [
  { id: 'home', tone: 'e', icon: House },
  { id: 'news', tone: 'a', icon: Newspaper },
  { id: 'page', tone: 'b', icon: FileText },
  { id: 'event', tone: 'c', icon: CalendarDays },
  { id: 'other', tone: 'd', icon: CircleDashed },
] as const;
const shownKinds = computed(() =>
  kinds.filter((kind) => props.analytics.topPages.some((page) => page.kind === kind.id)),
);

/** Most names don't fit their areas on a phone, so it gets the list alone. */
const isPhone = useBelow('sm');
const pageViews = computed(() => [
  ...(isPhone.value ? [] : [{ id: 'areas', label: $t('analytics.views.areas') }]),
  { id: 'list', label: $t('analytics.views.list') },
]);
const nameOf = (page: AnalyticsOverviewData['topPages'][number]) =>
  page.title ?? (page.kind === 'home' ? `${$t('analytics.kinds.home')} (${page.path})` : page.path);
const pageParts = computed(() =>
  props.analytics.topPages.map((page) => ({
    key: page.path,
    label: nameOf(page),
    value: page.views,
    tone: kinds.find((kind) => kind.id === page.kind)?.tone,
  })),
);
const pageTable = computed(() => [
  [$t('analytics.page'), $t('analytics.kind'), $t('analytics.pageviews')],
  ...props.analytics.topPages.map((page) => [
    nameOf(page),
    $t(`analytics.kinds.${page.kind}`),
    page.views,
  ]),
]);

const channels = computed(() => groupChannels(props.analytics.sources.channels));
const sources = computed(() =>
  channels.value.map(({ group, visitors, tone }) => ({
    key: group,
    label: $t(`analytics.sources.groups.${group}`),
    value: visitors,
    tone,
  })),
);
const sourceTable = computed(() => [
  [$t('analytics.source'), $t('analytics.visitors'), '%'],
  ...channels.value.map(({ group, visitors, share }) => [
    $t(`analytics.sources.groups.${group}`),
    visitors,
    share,
  ]),
]);
</script>
