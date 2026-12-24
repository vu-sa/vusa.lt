<template>
  <OverviewPage
    eyebrow="ViSAK"
    :title="$t('visak.statistics.title')"
    :head-title="`ViSAK · ${$t('visak.statistics.title')}`"
    :lead="canViewStatistics ? periodLead : undefined"
  >
    <template v-if="canViewStatistics" #actions>
      <Button as-child variant="outline" size="sm" voice="sentence">
        <a :href="exportHref" data-testid="statistics-export">
          <Download class="size-4" aria-hidden="true" />
          {{ $t('visak.statistics.export_xlsx') }}
        </a>
      </Button>
    </template>

    <div v-if="canViewStatistics" class="flex flex-col gap-4">
      <SegmentedToggle
        :model-value="view"
        class="self-start"
        voice="sentence"
        :label="$t('visak.statistics.term.view')"
        :options="[
          { value: 'numbers', label: $t('visak.statistics.term.numbers'), icon: ChartColumn, testId: 'statistics-view-numbers' },
          { value: 'eiga', label: $t('visak.statistics.term.tab'), icon: Route, testId: 'statistics-view-term' },
        ]"
        @update:model-value="showView"
      />
      <StatisticsFilterBar v-bind="filterBar" />
    </div>

    <EmptyState
      v-if="!canViewStatistics"
      heading-tag="h2"
      :icon="ChartColumn"
      :title="$t('visak.statistics.no_access_title')"
      :description="$t('visak.statistics.no_access_description')"
      data-testid="statistics-no-access"
    />

    <template v-else-if="view === 'eiga'">
      <StatisticsLoadState v-if="!coverage || !records || !comparison" :failed="coverageFailed || recordsFailed || comparisonFailed" @retry="retryCoverage(); retryRecords(); retryComparison()" />
      <EmptyState
        v-else-if="records.meetings.length === 0"
        :icon="ChartColumn"
        :title="$t('visak.statistics.empty_title')"
        :description="$t('visak.statistics.empty_description')"
      />
      <TermStory
        v-else
        :key="JSON.stringify(datasetFilters)"
        :name="storyName"
        :rows
        :records="records.meetings"
        :coverage
        :single="singleUnit"
        :period="records.period"
        :rates="unitProfile(comparison, voteCounts(records.meetings))"
        :average="comparison.averages.rates.aligned"
        :tenant-ids="selectedTenantIds"
        :fill-href
        @close="showView('numbers')"
      />
    </template>

    <template v-else>
      <template v-if="singleUnit">
        <UnitProfilePanel v-if="comparison && records" :comparison :votes="voteCounts(records.meetings)" />
        <StatisticsLoadState v-else :failed="comparisonFailed || recordsFailed" @retry="retryComparison(); retryRecords()" />
      </template>
      <OverviewNumbers v-else-if="overview" :numbers />
      <StatisticsLoadState v-else :failed="overviewFailed" @retry="retryOverview" />

      <OverviewChapterNav v-if="chapters.length > 1" :chapters :label="$t('visak.statistics.chapters.label')" @stuck="stuck => stuck || (filtersOpen = false)">
        <template #end="{ stuck }">
          <template v-if="stuck">
            <p class="hidden min-w-0 truncate text-sm text-muted-foreground lg:block" data-testid="statistics-filter-summary">
              {{ filterSummary }}
            </p>
            <Button
              variant="outline"
              size="sm"
              voice="sentence"
              :aria-expanded="isAtLeastMd ? filtersOpen : sheetOpen"
              data-testid="statistics-filters-reopen"
              @click="toggleFilters"
            >
              <SlidersHorizontal class="size-4" aria-hidden="true" />
              <span class="max-md:sr-only">{{ filtersOpen && isAtLeastMd ? $t('visak.statistics.filters_hide') : $t('visak.statistics.filters_change') }}</span>
              <span v-if="activeFilterCount > 0" :class="controlCountClass">{{ activeFilterCount }}</span>
            </Button>
          </template>
        </template>
        <template #below="{ stuck }">
          <div v-if="stuck && filtersOpen && isAtLeastMd" class="pb-3">
            <StatisticsFilterBar v-bind="filterBar" />
          </div>
        </template>
      </OverviewChapterNav>

      <section id="aprepties" ref="coverageAnchor" :style="coverageLoadingStyle" aria-labelledby="aprepties-heading" :class="CHAPTER_CLASS">
        <header class="border-b border-border pb-2" data-slot="statistics-chapter-heading">
          <h2 id="aprepties-heading" class="text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-3xl">
            {{ $t('visak.statistics.chapters.coverage') }}
          </h2>
        </header>
        <InstitutionCoveragePanels v-if="coverage?.totals.institutions_total" :statistics="coverage" />
        <EmptyState v-else-if="coverage" :icon="ChartColumn" :title="$t('visak.statistics.empty_coverage')" />
        <StatisticsLoadState v-else :failed="coverageFailed" @retry="retryCoverage" />
      </section>

      <section id="posedziai" ref="meetingsAnchor" :style="meetingsLoadingStyle" aria-labelledby="posedziai-heading" :class="CHAPTER_CLASS">
        <header class="border-b border-border pb-2" data-slot="statistics-chapter-heading">
          <h2 id="posedziai-heading" class="text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-3xl">
            {{ $t('visak.statistics.chapters.meetings') }}
          </h2>
        </header>
        <StatisticsLoadState v-if="!coverage || !records" :failed="coverageFailed || recordsFailed" @retry="retryCoverage(); retryRecords()" />
        <EmptyState
          v-else-if="records.meetings.length === 0"
          :icon="ChartColumn"
          :title="$t('visak.statistics.empty_title')"
          :description="$t('visak.statistics.empty_description')"
        />
        <template v-else>
          <VotesPanel
            :rows
            :records="records.meetings"
            :single="singleUnit"
            :period="period.label"
            :average="comparison?.averages.rates.aligned ?? null"
            :previous="comparison?.previous ?? null"
            :fill-href
            @select-unit="id => visit(query({ tenant_ids: [id] }))"
          />
          <MeetingRhythmPanel :rows :records="records.meetings" :types="coverage.types" :single="singleUnit" :period="records.period" :statistics="meetings" />
        </template>
      </section>

      <section id="zmones" ref="peopleAnchor" :style="peopleLoadingStyle" aria-labelledby="zmones-heading" :class="CHAPTER_CLASS">
        <header class="border-b border-border pb-2" data-slot="statistics-chapter-heading">
          <h2 id="zmones-heading" class="text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-3xl">
            {{ $t('visak.statistics.chapters.people') }}
          </h2>
        </header>
        <StatisticsLoadState v-if="!coverage" :failed="coverageFailed" @retry="retryCoverage" />
        <EmptyState v-else-if="!coverage.totals.institutions_total" :icon="ChartColumn" :title="$t('visak.statistics.empty_coverage')" />
        <SeatsPanel v-else :rows :single="singleUnit" />
      </section>
    </template>

    <!-- Chapter 4: Rolling Status Trend -->
    <section v-if="canViewStatistics && view === 'numbers'" id="tendencija" ref="trendAnchor" aria-labelledby="tendencija-heading" :class="CHAPTER_CLASS">
      <header class="flex items-baseline justify-between gap-4 border-b border-border pb-2" data-slot="statistics-chapter-heading">
        <h2 id="tendencija-heading" class="text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-3xl">
          {{ $t('visak.statistics.chapters.trend') }}
        </h2>
      </header>

      <StatisticsLoadState v-if="!trendEnabled" :failed="false" />
      <InstitutionStatusTrendPanel
        v-else
        :tenant-ids="selectedTenantKeys"
        :type-ids="historyTypeKeys"
        :can-scope-status-history-by-type
      />
    </section>

    <Sheet v-if="canViewStatistics && !isAtLeastMd" v-model:open="sheetOpen">
      <SheetContent side="bottom" class="max-h-[85dvh] overflow-y-auto">
        <SheetHeader>
          <SheetTitle>{{ $t('Filtrai') }}</SheetTitle>
          <SheetDescription class="sr-only">
            {{ filterSummary }}
          </SheetDescription>
        </SheetHeader>
        <div class="px-4 pb-6">
          <StatisticsFilterBar v-bind="filterBar" />
        </div>
      </SheetContent>
    </Sheet>
  </OverviewPage>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ChartColumn, Download, Route, SlidersHorizontal } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch, type Ref } from 'vue';

import { useAtLeast } from '@/Composables/useAtLeast';
import { useCollectionControls } from '@/Composables/useCollectionControls';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import OverviewChapterNav, { type OverviewChapter } from '@/Components/Patterns/OverviewChapterNav.vue';
import { Button } from '@/Components/ui/button';
import { controlCountClass } from '@/Components/ui/control';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import InstitutionCoveragePanels from '@/Features/Admin/VisakStatistics/InstitutionCoveragePanels.vue';
import InstitutionStatusTrendPanel from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendPanel.vue';
import MeetingRhythmPanel from '@/Features/Admin/VisakStatistics/MeetingRhythmPanel.vue';
import SeatsPanel from '@/Features/Admin/VisakStatistics/SeatsPanel.vue';
import StatisticsFilterBar, { type PeriodPart } from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import StatisticsLoadState from '@/Features/Admin/VisakStatistics/StatisticsLoadState.vue';
import UnitProfilePanel from '@/Features/Admin/VisakStatistics/UnitProfilePanel.vue';
import VotesPanel from '@/Features/Admin/VisakStatistics/VotesPanel.vue';
import { filledDuties } from '@/Features/Admin/VisakStatistics/statisticsLayout';
import { statisticsRows, voteCounts } from '@/Features/Admin/VisakStatistics/statisticsViews';
import TermStory from '@/Features/Admin/VisakStatistics/term/TermStory.vue';
import { unitProfile } from '@/Features/Admin/VisakStatistics/unitProfile';
import type { StatisticsPeriod, StatisticsType } from '@/Features/Admin/VisakStatistics/types';
import { useStatisticsDataset, type StatisticsQuery } from '@/Features/Admin/VisakStatistics/useStatisticsDataset';
import { formatRecordDate } from '@/Utils/dateTime';

import type { AtstovavimasTenant } from './types';

interface CadenceOption {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
}

const props = defineProps<{
  tenantOptions: AtstovavimasTenant[];
  selectedTenantIds: number[];
  cadenceOptions: CadenceOption[];
  period: StatisticsPeriod;
  canViewStatistics: boolean;
  canScopeStatusHistoryByType?: boolean;
  typeOptions: StatisticsType[];
  /** Empty means every type. */
  selectedTypeIds: number[];
}>();

const page = usePage();
const selectedTenantKeys = computed(() => props.selectedTenantIds.map(String));
const selectedCadence = computed(() => props.cadenceOptions.find(cadence => cadence.id === props.period.cadence_id) ?? null);

const tenantFilterOptions = computed(() => props.tenantOptions.map(tenant => ({ id: Number(tenant.id), shortname: tenant.shortname })));

/** Every visible unit selected is no filter at all, as on the index pages. */
const filteredTenantIds = computed(() => (props.selectedTenantIds.length < props.tenantOptions.length ? props.selectedTenantIds : []));

const selectedTenantShortnames = computed(() => {
  if (filteredTenantIds.value.length === 0) {
    return undefined;
  }
  const names = props.tenantOptions
    .filter(tenant => filteredTenantIds.value.includes(Number(tenant.id)))
    .map(tenant => tenant.shortname);

  return names.length > 0 ? names.join(',') : undefined;
});

const canClear = computed(() => ['cadence_id', 'from', 'to', 'tenant_ids[0]', 'tenant_ids[]', 'type_ids[0]', 'type_ids[]'].some(key => requestedParam(key) !== undefined));

/** A term runs from July: autumn ends with January, spring starts in February. */
function semesterBounds(cadence: CadenceOption): Record<Exclude<PeriodPart, 'whole'>, { from: string; to: string }> {
  const springStart = `${Number(cadence.start_date.slice(0, 4)) + 1}-02-01`;
  const autumnEnd = `${Number(cadence.start_date.slice(0, 4)) + 1}-01-31`;

  return {
    autumn: { from: cadence.start_date, to: autumnEnd },
    spring: { from: springStart, to: cadence.end_date },
  };
}

/** Read from the requested range, not the payload's: the server clamps `to` to today, so a running term and its autumn can look alike. */
const periodPart = computed<PeriodPart>(() => {
  const requestedFrom = requestedParam('from');
  if (!selectedCadence.value || !requestedFrom) {
    return 'whole';
  }

  return requestedFrom === semesterBounds(selectedCadence.value).spring.from ? 'spring' : 'autumn';
});

/** One unit is read by its institutions; several are compared with each other. */
const singleUnit = computed(() => props.selectedTenantIds.length === 1);
const unitName = computed(() => (singleUnit.value ? props.tenantOptions.find(tenant => Number(tenant.id) === props.selectedTenantIds[0])?.shortname : undefined));

const storyName = computed(() => unitName.value ?? $t(filteredTenantIds.value.length > 0 ? 'visak.statistics.term.some_units' : 'visak.statistics.term.all_units'));

const periodLead = computed(() => {
  const period = $t('visak.statistics.lead', { from: formatRecordDate(props.period.from), to: formatRecordDate(props.period.to) });

  return unitName.value ? `${unitName.value}. ${period}` : period;
});

function requestedParam(key: string): string | undefined {
  return new URLSearchParams(page.url.split('?')[1] ?? '').get(key) ?? undefined;
}

/** What was asked for, not the payload's period: the server clamps `to` to today, and carrying that would turn a whole term into a range. */
function query(overrides: StatisticsQuery = {}): Record<string, string | number[]> {
  const merged: StatisticsQuery = {
    cadence_id: props.period.cadence_id ?? undefined,
    from: requestedParam('from'),
    to: requestedParam('to'),
    tenant_ids: filteredTenantIds.value.length > 0 ? filteredTenantIds.value : undefined,
    type_ids: props.selectedTypeIds.length > 0 ? props.selectedTypeIds : undefined,
    ...overrides,
  };

  return Object.fromEntries(Object.entries(merged).filter((entry): entry is [string, string | number[]] => entry[1] !== undefined));
}

type StatisticsView = 'numbers' | 'eiga';

const view = computed<StatisticsView>(() => (requestedParam('view') === 'eiga' ? 'eiga' : 'numbers'));

/** Both views read the same data, so changing them is only a history entry. */
function showView(next: StatisticsView): void {
  const url = new URL(page.url, window.location.origin);
  if (next === 'numbers') {
    url.searchParams.delete('view');
  }
  else {
    url.searchParams.set('view', next);
  }
  router.push({ url: `${url.pathname}${url.search}`, preserveState: true });
}

function visit(filters: Record<string, string | number[]>): void {
  const params = view.value === 'numbers' ? filters : { ...filters, view: view.value };
  // Filters also change from the band stuck over the charts; the reader stays where they were.
  router.get(route('dashboard.atstovavimas.statistika'), params, {
    preserveState: true,
    preserveScroll: true,
    only: ['period', 'selectedTenantIds', 'selectedTypeIds', 'canViewStatistics', 'canScopeStatusHistoryByType'],
  });
}

function changeCadence(cadenceId: string): void {
  visit(query({ cadence_id: cadenceId, from: undefined, to: undefined }));
}

function changePeriodPart(part: PeriodPart): void {
  const cadence = selectedCadence.value;
  if (!cadence) {
    return;
  }
  const bounds = part === 'whole' ? { from: undefined, to: undefined } : semesterBounds(cadence)[part];
  visit(query(bounds));
}

/** No filter shows every value ticked, so a toggle starts from all of them; ending at all or none is no filter again. */
function toggledFilter(current: number[], all: number[], id: number): number[] | undefined {
  const from = current.length > 0 ? current : all;
  const next = from.includes(id) ? from.filter(value => value !== id) : [...from, id];

  return next.length > 0 && next.length < all.length ? next : undefined;
}

function toggleType(typeId: number): void {
  visit(query({ type_ids: toggledFilter(props.selectedTypeIds, props.typeOptions.map(type => type.id), typeId) }));
}

function toggleTenant(tenantId: number): void {
  visit(query({ tenant_ids: toggledFilter(filteredTenantIds.value, props.tenantOptions.map(tenant => Number(tenant.id)), tenantId) }));
}

const exportHref = computed(() => route('dashboard.atstovavimas.statistika.export', query()));

const filterBar = computed(() => ({
  cadences: props.cadenceOptions,
  cadenceId: props.period.cadence_id,
  part: periodPart.value,
  tenants: tenantFilterOptions.value,
  filteredTenantIds: filteredTenantIds.value,
  types: props.typeOptions,
  filteredTypeIds: props.selectedTypeIds,
  canClear: canClear.value,
  onPart: changePeriodPart,
  onCadence: changeCadence,
  onToggleTenant: toggleTenant,
  onToggleType: toggleType,
  onAllTenants: () => visit(query({ tenant_ids: undefined })),
  onAllTypes: () => visit(query({ type_ids: undefined })),
  onClear: () => visit({}),
}));

const isAtLeastMd = useAtLeast('md');
/** The filters reopened inside the stuck band (from md) or in a bottom sheet (phones). */
const filtersOpen = ref(false);
const { sheetOpen, toggleFilters } = useCollectionControls(isAtLeastMd, filtersOpen);

const activeFilterCount = computed(() => filteredTenantIds.value.length + props.selectedTypeIds.length);

/** What the filters scrolled out of view are set to, so a reader deep in the charts knows what they show. */
const filterSummary = computed(() => {
  const count = (label: string, value: number) => $t('visak.statistics.filters_summary_count', { label, count: String(value) });

  return [
    selectedCadence.value?.label ?? $t('visak.statistics.last_12_months'),
    periodPart.value === 'whole' ? null : $t(`visak.statistics.part.${periodPart.value}`),
    filteredTenantIds.value.length > 0 ? count($t('Padaliniai'), filteredTenantIds.value.length) : null,
    props.selectedTypeIds.length > 0 ? count($t('visak.statistics.types_filter'), props.selectedTypeIds.length) : null,
  ].filter(Boolean).join(' · ');
});

const numbers = computed<OverviewNumberItem[]>(() => {
  const totals = overview.value?.totals;
  if (!totals) {
    return [];
  }

  return [
    {
      key: 'meetings',
      label: $t('visak.statistics.numbers.meetings'),
      value: totals.meetings_count,
      href: route('meetings.index', selectedTenantShortnames.value ? { tenant_shortnames: selectedTenantShortnames.value } : {}),
    },
    {
      key: 'institutions',
      label: $t('visak.statistics.numbers.institutions_met', { total: String(totals.institutions_total) }),
      value: totals.met,
      href: route('institutions.index', selectedTenantShortnames.value ? { tenant_shortname: selectedTenantShortnames.value } : {}),
    },
    {
      key: 'active',
      label: $t('visak.statistics.numbers.active_30', { total: String(totals.representatives.total) }),
      value: totals.representatives.active_last_30_days,
      href: route('representatives.index', filteredTenantIds.value.length > 0 ? { tenants: filteredTenantIds.value } : {}),
    },
    {
      key: 'coverage',
      label: $t('visak.statistics.numbers.filled', {
        total: String(totals.duties_total),
        pct: String(totals.duties_total > 0 ? Math.round((filledDuties(totals.duties_total, totals.duties_vacant) / totals.duties_total) * 100) : 0),
      }),
      value: filledDuties(totals.duties_total, totals.duties_vacant),
      href: totals.duties_vacant > 0 ? route('duties.index', { data_quality: 'vacant' }) : route('duties.index'),
    },
  ];
});

const CHAPTER_CLASS = 'flex min-w-0 flex-col gap-6 lg:gap-8';

const chapters = computed<OverviewChapter[]>(() => [
  { id: 'aprepties', label: $t('visak.statistics.chapters.coverage') },
  { id: 'posedziai', label: $t('visak.statistics.chapters.meetings') },
  { id: 'zmones', label: $t('visak.statistics.chapters.people') },
  { id: 'tendencija', label: $t('visak.statistics.chapters.trend') },
]);

function loadNearChapter(id: string) {
  const anchor = ref<HTMLElement>();
  const reached = ref(false);
  useIntersectionObserver(anchor, ([entry]) => {
    if (entry?.isIntersecting) {
      reached.value = true;
    }
  }, { rootMargin: '200px' });

  onMounted(() => {
    reached.value ||= typeof window.IntersectionObserver !== 'function' || window.location.hash === `#${id}`;
  });

  return [anchor, computed(() => props.canViewStatistics && reached.value)] as const;
}

const [coverageAnchor, coverageEnabled] = loadNearChapter('aprepties');
const [meetingsAnchor, meetingsEnabled] = loadNearChapter('posedziai');
const [peopleAnchor, peopleEnabled] = loadNearChapter('zmones');
const [trendAnchor, trendEnabled] = loadNearChapter('tendencija');
const mounted = ref(false);
onMounted(() => {
  mounted.value = true;
});
const overviewEnabled = computed(() => mounted.value && props.canViewStatistics);
const datasetFilters = computed<StatisticsQuery>((previous) => {
  const current: StatisticsQuery = {
    ...query(),
    from: props.period.from,
    to: props.period.to < props.period.from ? undefined : props.period.to,
  };

  return JSON.stringify(previous) === JSON.stringify(current) ? previous! : current;
});

const storyEnabled = computed(() => overviewEnabled.value && view.value === 'eiga');
const coverageNeeded = computed(() => storyEnabled.value || coverageEnabled.value || meetingsEnabled.value || peopleEnabled.value);
const recordsNeeded = computed(() => storyEnabled.value || meetingsEnabled.value || (overviewEnabled.value && singleUnit.value));

const { data: overview, failed: overviewFailed, retry: retryOverview } = useStatisticsDataset('overview', datasetFilters, overviewEnabled);
const { data: coverage, failed: coverageFailed, retry: retryCoverage } = useStatisticsDataset('coverage', datasetFilters, coverageNeeded);
const { data: meetings } = useStatisticsDataset('meetings', datasetFilters, meetingsEnabled);
const { data: records, failed: recordsFailed, retry: retryRecords } = useStatisticsDataset('records', datasetFilters, recordsNeeded);
const { data: comparison, failed: comparisonFailed, retry: retryComparison } = useStatisticsDataset('comparison', datasetFilters, recordsNeeded);

const rows = computed(() => (coverage.value ? statisticsRows(coverage.value, records.value?.meetings ?? []) : []));
const fillHref = computed(() => route('meetings.index', {
  completion_status: 'incomplete',
  ...(selectedTenantShortnames.value ? { tenant_shortnames: selectedTenantShortnames.value } : {}),
}));

const coverageLoadingStyle = keepSectionHeightWhileLoading(coverageAnchor, coverage, coverageFailed);
const meetingsLoadingStyle = keepSectionHeightWhileLoading(meetingsAnchor, records, recordsFailed);
const peopleLoadingStyle = keepSectionHeightWhileLoading(peopleAnchor, coverage, coverageFailed);

function keepSectionHeightWhileLoading(anchor: Ref<HTMLElement | undefined>, data: Ref<unknown>, failed: Ref<boolean>) {
  const height = ref(0);
  // A short skeleton would clamp the scroll position while filters reload a long chapter.
  watch(data, (current, previous) => {
    if (!current && previous) {
      height.value = anchor.value?.offsetHeight ?? 0;
    }
  });

  return computed(() => (!data.value && !failed.value && height.value ? { minHeight: `${height.value}px` } : undefined));
}

const historyTypeKeys = computed(() => props.selectedTypeIds.map(String));
</script>
