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

    <StatisticsFilterBar v-if="canViewStatistics" v-bind="filterBar" />

    <EmptyState
      v-if="!canViewStatistics"
      :icon="ChartColumn"
      :title="$t('visak.statistics.no_access_title')"
      :description="$t('visak.statistics.no_access_description')"
      data-testid="statistics-no-access"
    />

    <Deferred v-else data="statistics">
      <template #fallback>
        <StatisticsSkeleton />
      </template>

      <template v-if="statistics">
        <OverviewNumbers :numbers />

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
                @click="isAtLeastMd ? filtersOpen = !filtersOpen : sheetOpen = true"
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

        <!-- Chapter 1: Institutions & Representation Coverage -->
        <section v-if="hasCoverage" id="aprepties" aria-labelledby="aprepties-heading" :class="CHAPTER_CLASS">
          <header class="flex items-baseline justify-between gap-4 border-b border-border pb-2" data-slot="statistics-chapter-heading">
            <h2 id="aprepties-heading" class="text-xl font-semibold tracking-[-0.015em] text-foreground">
              {{ $t('visak.statistics.chapters.coverage') }}
            </h2>
          </header>

          <StatisticsPanel
            v-if="gridTenants.length > 0 && columns.grid.length > 0"
            :title="$t('visak.statistics.matrix_title')"
            :icon="Grid3x3"
            :summary="matrixSummary"
          >
            <template #actions>
              <div class="flex flex-wrap items-center gap-2">
                <CollectionQuickFilters
                  :filters="gridViewFilters"
                  data-testid="grid-view-toggle"
                  @toggle="id => gridViewMode = id as GridViewMode"
                />
                <span class="hidden h-5 w-px bg-border sm:block" aria-hidden="true" />
                <CollectionQuickFilters
                  :filters="gridColorFilters"
                  data-testid="grid-color-toggle"
                  @toggle="id => gridColorMode = id as GridColorMode"
                />
              </div>
            </template>

            <div class="flex flex-col gap-3">
              <UnitChartLegend :color-mode="gridColorMode" />
              <TenantTypeGrid
                :columns="columns.grid"
                :tenants="gridTenants"
                :totals="statistics.totals"
                :view-mode="gridViewMode"
                :color-mode="gridColorMode"
                :label="$t('visak.statistics.matrix_title')"
                @jump-multi="expandAndScrollMulti"
              />
            </div>

            <template v-if="tenantsWithoutInstitutions.length" #footer>
              <p data-testid="tenants-without-institutions">
                {{ $t('visak.statistics.tenants_without_institutions', { tenants: tenantsWithoutInstitutions.map(tenant => tenant.shortname).join(', ') }) }}
              </p>
            </template>
          </StatisticsPanel>

          <StatisticsPanel
            v-for="column in columns.multi"
            :key="multiKey(column)"
            :title="column.title"
            :icon="Grid3x3"
            :headline="multiHeadline(column)"
            :summary="multiSummary(column)"
            collapsible
            :open="Boolean(expandedMultiTypes[multiKey(column)])"
            :data-multi-type="multiKey(column)"
            @update:open="value => setMultiOpen(multiKey(column), value)"
          >
            <InstitutionUnitChart :rows="multiRows(column)" :label="column.title" :color-mode="gridColorMode" />
          </StatisticsPanel>
        </section>

        <!-- Chapter 2: Meetings, Format, Outcomes & Quality -->
        <section id="posedziai" aria-labelledby="posedziai-heading" :class="CHAPTER_CLASS">
          <header class="flex items-baseline justify-between gap-4 border-b border-border pb-2" data-slot="statistics-chapter-heading">
            <h2 id="posedziai-heading" class="text-xl font-semibold tracking-[-0.015em] text-foreground">
              {{ $t('visak.statistics.chapters.meetings') }}
            </h2>
          </header>

          <EmptyState
            v-if="charts.totalMeetings.value === 0"
            :icon="ChartColumn"
            :title="$t('visak.statistics.empty_title')"
            :description="$t('visak.statistics.empty_description')"
          />

          <template v-else>
            <div class="grid items-stretch gap-6 lg:grid-cols-12">
              <StatisticsPanel
                class="lg:col-span-7"
                :title="$t('visak.statistics.meetings_by_type')"
                :icon="ChartColumn"
                :headline="charts.meetingsHeadline.value"
                :summary="charts.meetingsByTypeSummary.value"
              >
                <SegmentedBarChart
                  :rows="charts.meetingsByTypeRows.value"
                  :series="charts.completionSeries.value"
                  :totals="charts.meetingsByTypeTotals.value"
                  :label="$t('visak.statistics.meetings_by_type')"
                  label-width="11.5rem"
                  figure-width="4rem"
                  data-testid="meetings-by-type-chart"
                />
              </StatisticsPanel>

              <StatisticsPanel
                class="lg:col-span-5"
                :title="$t('visak.statistics.formats.title')"
                :icon="Video"
                :summary="charts.formatsSummary.value"
              >
                <template #actions>
                  <CollectionQuickFilters
                    :filters="charts.formatModeFilters.value"
                    data-testid="format-mode-toggle"
                    @toggle="id => charts.formatMode.value = id as FormatMode"
                  />
                </template>

                <DonutShareChart
                  v-if="charts.formatMode.value === 'summary'"
                  :segments="charts.formatDonutSegments.value"
                  :label="$t('visak.statistics.formats.title')"
                  :center-label="$t('visak.statistics.numbers.meetings')"
                  data-testid="formats-donut-chart"
                />
                <SegmentedBarChart
                  v-else-if="charts.formatMode.value === 'type'"
                  :rows="charts.formatRows.value"
                  :series="charts.formatSeries.value"
                  :totals="charts.formatTotalsRow.value"
                  mode="normalized"
                  :label="$t('visak.statistics.formats.title')"
                  label-width="10rem"
                  figure-width="3.5rem"
                  data-testid="formats-chart"
                />
                <VerticalColumnChart
                  v-else
                  :rows="charts.formatRows.value"
                  :series="charts.formatSeries.value"
                  mode="normalized"
                  :label="$t('visak.statistics.formats.title')"
                  data-testid="formats-column-chart"
                />
              </StatisticsPanel>
            </div>

            <StatisticsPanel
              :title="$t('visak.statistics.outcomes.title')"
              :icon="Scale"
              :headline="charts.hasVotingOutcomes.value ? charts.outcomesHeadline.value : undefined"
              :headline-tone="charts.hasVotingOutcomes.value ? charts.outcomesHeadlineTone.value : undefined"
              :summary="charts.hasVotingOutcomes.value ? charts.outcomesSummary.value : undefined"
              :footnote="charts.hasVotingOutcomes.value ? charts.outcomesFootnote.value : undefined"
            >
              <template v-if="charts.hasVotingOutcomes.value" #actions>
                <CollectionQuickFilters
                  :filters="charts.outcomeModeFilters.value"
                  data-testid="outcome-mode-toggle"
                  @toggle="id => charts.outcomeMode.value = id as BreakdownMode"
                />
              </template>
              <p v-if="!charts.hasVotingOutcomes.value" class="py-4 text-sm text-muted-foreground">
                {{ $t('visak.statistics.outcomes.empty') }}
              </p>
              <VerticalColumnChart
                v-else-if="charts.outcomeMode.value === 'tenant'"
                :rows="charts.outcomeRows.value"
                :series="charts.outcomeSeries.value"
                :label="$t('visak.statistics.outcomes.title')"
                data-testid="outcomes-chart"
              />
              <SegmentedBarChart
                v-else
                :rows="charts.outcomeRows.value"
                :series="charts.outcomeSeries.value"
                :totals="charts.outcomeTotalsRow.value"
                :label="$t('visak.statistics.outcomes.title')"
                label-width="13rem"
                figure-width="4.5rem"
                data-testid="outcomes-type-chart"
              />
            </StatisticsPanel>

            <StatisticsPanel
              :title="$t('visak.statistics.quality.title')"
              :icon="Clock"
              :headline="charts.qualityHeadline.value"
              :headline-tone="charts.qualityHeadlineTone.value"
              :summary="charts.qualityMode.value === 'requests' && !charts.hasActivityRequests.value ? undefined : charts.qualitySummary.value"
            >
              <template #actions>
                <CollectionQuickFilters
                  :filters="charts.qualityModeFilters.value"
                  data-testid="quality-mode-toggle"
                  @toggle="id => charts.qualityMode.value = id as QualityMode"
                />
              </template>
              <p v-if="charts.qualityMode.value === 'requests' && !charts.hasActivityRequests.value" class="py-4 text-sm text-muted-foreground">
                {{ $t('visak.statistics.quality.requests_empty') }}
              </p>
              <LollipopRateChart
                v-else-if="charts.qualityMode.value === 'timeliness'"
                :items="charts.timelinessLollipopItems.value"
                :label="$t('visak.statistics.quality.title')"
                :average-pct="charts.timelinessAveragePct.value"
                :average-label="charts.timelinessAveragePct.value !== null ? $t('visak.statistics.quality.average', { pct: String(charts.timelinessAveragePct.value) }) : undefined"
                data-testid="quality-chart"
              />
              <VerticalColumnChart
                v-else
                :rows="charts.qualityRows.value"
                :series="charts.qualitySeries.value"
                :label="$t('visak.statistics.quality.title')"
                data-testid="quality-requests-chart"
              />
            </StatisticsPanel>
          </template>
        </section>

        <!-- Chapter 3: People & Seats -->
        <section v-if="gridTenants.length > 0" id="zmones" aria-labelledby="zmones-heading" :class="CHAPTER_CLASS">
          <header class="flex items-baseline justify-between gap-4 border-b border-border pb-2" data-slot="statistics-chapter-heading">
            <h2 id="zmones-heading" class="text-xl font-semibold tracking-[-0.015em] text-foreground">
              {{ $t('visak.statistics.chapters.people') }}
            </h2>
          </header>

          <StatisticsPanel
            :title="$t('visak.statistics.seats.title')"
            :icon="Briefcase"
            :headline="charts.seatsHeadline.value"
            :headline-tone="charts.seatsHeadlineTone.value"
            :summary="charts.seatsSummary.value"
          >
            <VerticalColumnChart
              :rows="charts.seatRows.value"
              :series="charts.seatSeries.value"
              :label="$t('visak.statistics.seats.title')"
              data-testid="seats-chart"
            />
          </StatisticsPanel>

          <StatisticsPanel
            :title="$t('visak.statistics.representatives_title')"
            :icon="Users"
            :badge="$t('visak.statistics.live_badge')"
            :headline="charts.representativesHeadline.value"
            :headline-tone="charts.representativesHeadlineTone.value"
            :summary="charts.representativesSummary(statistics.totals.representatives)"
          >
            <div class="flex flex-col gap-4">
              <RepresentativeShareBar
                v-if="charts.representativeShareSegments.value.length > 0"
                :segments="charts.representativeShareSegments.value"
              />
              <VerticalColumnChart
                :rows="charts.representativeRows.value"
                :series="charts.representativeSeries.value"
                mode="normalized"
                hide-legend
                :reference-value="charts.representativesAverageActive30Pct.value"
                :reference-label="repsAverageLabel"
                :label="$t('visak.statistics.representatives_title')"
                data-testid="representatives-chart"
              />
            </div>

            <template #footer>
              <p data-testid="reps-live-note">
                {{ $t('visak.statistics.live_snapshot_note') }}
              </p>
            </template>
          </StatisticsPanel>
        </section>
      </template>
    </Deferred>

    <!-- Chapter 4: Rolling Status Trend -->
    <section v-if="canViewStatistics" id="tendencija" aria-labelledby="tendencija-heading" :class="CHAPTER_CLASS">
      <header class="flex items-baseline justify-between gap-4 border-b border-border pb-2" data-slot="statistics-chapter-heading">
        <h2 id="tendencija-heading" class="text-xl font-semibold tracking-[-0.015em] text-foreground">
          {{ $t('visak.statistics.chapters.trend') }}
        </h2>
      </header>

      <StatisticsPanel
        :title="$t('visak.institution_summary.title')"
        :icon="ChartArea"
      >
        <template #actions>
          <div class="flex flex-wrap gap-1.5" role="group" :aria-label="$t('visak.overview.trend.title')">
            <button
              v-for="option in historyRangeOptions"
              :key="option"
              type="button"
              :data-testid="`trend-range-${option}`"
              :class="controlVariants({ size: 'sm', active: historyDays === option, voice: 'sentence' })"
              :aria-pressed="historyDays === option"
              @click="historyDays = option"
            >
              {{ $t('visak.institution_summary.trend_range_days', { days: String(option) }) }}
            </button>
          </div>
        </template>

        <InstitutionStatusTrendChart
          :data="statusHistory.data.value ?? []"
          :missing-dates="statusHistory.missingDates.value"
          :days="historyDays"
          :loading="statusHistory.isFetching.value"
          :baseline-date="statusHistory.baselineDate.value"
          hide-range-controls
          summary-placement="top"
          @update:days="historyDays = $event"
        />
        <p v-if="statusHistory.pending.value" class="mt-2 text-sm text-muted-foreground" role="status">
          {{ $t('metrics.history.pending') }}
        </p>
        <p v-if="statusHistory.error.value" class="mt-2 text-sm text-status-danger" role="alert">
          {{ $t('metrics.history.error') }}
        </p>

        <template v-if="!canScopeStatusHistoryByType && selectedTypeIds.length > 0" #footer>
          <p data-testid="trend-all-types-note">
            {{ $t('visak.statistics.trend_all_types_note') }}
          </p>
        </template>
      </StatisticsPanel>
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
import { Deferred, router, usePage } from '@inertiajs/vue3';
import { Briefcase, ChartArea, ChartColumn, Clock, Download, Grid3x3, Scale, SlidersHorizontal, Users, Video } from '@lucide/vue';
import { useMediaQuery } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, reactive, ref, toRef, watch } from 'vue';

import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import type { CollectionQuickFilter } from '@/Components/Collection/types';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import OverviewChapterNav, { type OverviewChapter } from '@/Components/Patterns/OverviewChapterNav.vue';
import { Button } from '@/Components/ui/button';
import { controlCountClass, controlVariants } from '@/Components/ui/control';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import RepresentativeShareBar from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';
import { formatRecordDate } from '@/Utils/dateTime';

import InstitutionStatusTrendChart from './Components/InstitutionStatusTrendChart.vue';
import DonutShareChart from './Components/Statistics/DonutShareChart.vue';
import InstitutionUnitChart, { type UnitChartRow } from './Components/Statistics/InstitutionUnitChart.vue';
import LollipopRateChart from './Components/Statistics/LollipopRateChart.vue';
import SegmentedBarChart from './Components/Statistics/SegmentedBarChart.vue';
import StatisticsFilterBar, { type PeriodPart } from './Components/Statistics/StatisticsFilterBar.vue';
import StatisticsPanel from './Components/Statistics/StatisticsPanel.vue';
import StatisticsSkeleton from './Components/Statistics/StatisticsSkeleton.vue';
import { filledDuties, institutionsOf, splitColumns, unrepresentedCount, type StatisticsColumn } from './Components/Statistics/statisticsLayout';
import TenantTypeGrid from './Components/Statistics/TenantTypeGrid.vue';
import type { GridColorMode, GridViewMode, StatisticsPayload, StatisticsPeriod, StatisticsType } from './Components/Statistics/types';
import UnitChartLegend from './Components/Statistics/UnitChartLegend.vue';
import { unitLabel } from './Components/Statistics/unitLabel';
import { useStatisticsCharts, type BreakdownMode, type FormatMode, type QualityMode } from './Components/Statistics/useStatisticsCharts';
import VerticalColumnChart from './Components/Statistics/VerticalColumnChart.vue';
import { useTenantStatusHistory } from './Composables/useTenantStatusHistory';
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
  statistics?: StatisticsPayload;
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

const periodLead = computed(() => $t('visak.statistics.lead', { from: formatRecordDate(props.period.from), to: formatRecordDate(props.period.to) }));

type StatisticsQuery = Record<string, string | number[] | undefined>;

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

function visit(params: Record<string, string | number[]>): void {
  // Filters also change from the band stuck over the charts; the reader stays where they were.
  router.get(route('dashboard.atstovavimas.statistika'), params, {
    preserveState: true,
    preserveScroll: true,
    only: ['statistics', 'period', 'selectedTenantIds', 'selectedTypeIds'],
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

const isAtLeastMd = useMediaQuery('(min-width: 768px)');
/** The filters reopened inside the stuck band (from md) or in a bottom sheet (phones). */
const filtersOpen = ref(false);
const sheetOpen = ref(false);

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
  const totals = props.statistics?.totals;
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

const visibleTypes = computed<StatisticsType[]>(() => {
  const { statistics } = props;
  if (!statistics) {
    return [];
  }
  const present = new Set(statistics.tenants.flatMap(tenant => tenant.cells.map(cell => cell.type_id)));

  return statistics.types.filter(type => present.has(type.id));
});

const gridViewMode = ref<GridViewMode>('summed');
const gridColorMode = ref<GridColorMode>('period');

const gridViewFilters = computed<CollectionQuickFilter[]>(() => [
  { id: 'summed', label: $t('visak.statistics.toggle.summed'), active: gridViewMode.value === 'summed' },
  { id: 'expanded', label: $t('visak.statistics.toggle.expanded'), active: gridViewMode.value === 'expanded' },
]);

const gridColorFilters = computed<CollectionQuickFilter[]>(() => [
  { id: 'period', label: $t('visak.statistics.toggle.color_period'), active: gridColorMode.value === 'period' },
  { id: 'status', label: $t('visak.statistics.toggle.color_status'), active: gridColorMode.value === 'status' },
]);

const columns = computed(() => splitColumns(visibleTypes.value, props.statistics?.tenants ?? [], $t('visak.statistics.other_type')));
const gridTenants = computed(() => props.statistics?.tenants.filter(tenant => tenant.institutions.length > 0) ?? []);
const tenantsWithoutInstitutions = computed(() => props.statistics?.tenants.filter(tenant => tenant.institutions.length === 0) ?? []);

const expandedMultiTypes = reactive<Record<string, boolean>>({});
const multiKey = (column: StatisticsColumn) => String(column.id ?? 'other');

function setMultiOpen(key: string, open: boolean): void {
  expandedMultiTypes[key] = open;
}

async function expandAndScrollMulti(typeKey: string): Promise<void> {
  expandedMultiTypes[typeKey] = true;
  await nextTick();
  document.querySelector(`[data-multi-type="${typeKey}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

const matrixSummary = computed(() => {
  const totals = props.statistics?.totals;
  if (!totals) {
    return '';
  }

  return $t('visak.statistics.matrix_summary', {
    met: String(totals.met),
    total: String(totals.institutions_total),
    meetings: String(totals.meetings_count),
    declared_none: String(totals.declared_none),
    no_info: String(totals.no_info),
  });
});

function multiRows(column: StatisticsColumn): UnitChartRow[] {
  return gridTenants.value.map(tenant => ({
    key: String(tenant.id),
    label: unitLabel(tenant.shortname),
    institutions: institutionsOf(tenant, column.id),
  }));
}

function multiHeadline(column: StatisticsColumn): string {
  const institutions = gridTenants.value.flatMap(tenant => institutionsOf(tenant, column.id));
  const met = institutions.filter(institution => institution.state === 'met').length;

  return `${met} / ${institutions.length}`;
}

function multiSummary(column: StatisticsColumn): string {
  const institutions = gridTenants.value.flatMap(tenant => institutionsOf(tenant, column.id));
  const count = (state: string) => institutions.filter(institution => institution.state === state).length;

  return $t('visak.statistics.multi_summary', {
    met: String(count('met')),
    total: String(institutions.length),
    meetings: String(institutions.reduce((sum, institution) => sum + institution.meetings_count, 0)),
    no_info: String(count('no_info')),
    unrepresented: String(unrepresentedCount(institutions)),
  });
}

const charts = useStatisticsCharts(toRef(props, 'statistics'), gridTenants);

const repsAverageLabel = computed(() => (
  charts.representativesAverageActive30Pct.value !== null
    ? $t('visak.statistics.reps.average_active', { pct: String(charts.representativesAverageActive30Pct.value) })
    : undefined
));

/** Compact dashboard spacing between hairline-bordered panels inside a chapter. */
const CHAPTER_CLASS = 'flex min-w-0 flex-col gap-6 lg:gap-8';

const hasCoverage = computed(() => (gridTenants.value.length > 0 && columns.value.grid.length > 0) || columns.value.multi.length > 0);

/** Listed once the statistics arrive, so a shared #hash lands on a rendered chapter. */
const chapters = computed<OverviewChapter[]>(() => {
  if (!props.statistics) {
    return [];
  }

  return [
    hasCoverage.value ? { id: 'aprepties', label: $t('visak.statistics.chapters.coverage') } : null,
    { id: 'posedziai', label: $t('visak.statistics.chapters.meetings') },
    gridTenants.value.length > 0 ? { id: 'zmones', label: $t('visak.statistics.chapters.people') } : null,
    { id: 'tendencija', label: $t('visak.statistics.chapters.trend') },
  ].filter((chapter): chapter is OverviewChapter => chapter !== null);
});

const historyRangeOptions = [30, 90, 180] as const;
const historyDays = ref(90);
const statusHistory = useTenantStatusHistory();
const historyTypeKeys = computed(() => (props.canScopeStatusHistoryByType ? props.selectedTypeIds.map(String) : []));

watch(
  () => [selectedTenantKeys.value.join(','), historyDays.value, historyTypeKeys.value.join(',')] as const,
  () => {
    if (props.canViewStatistics && selectedTenantKeys.value.length > 0) {
      statusHistory.load(selectedTenantKeys.value, historyDays.value, false, historyTypeKeys.value);
    }
  },
  { immediate: true },
);
</script>
