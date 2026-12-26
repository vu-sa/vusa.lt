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

    <EmptyState
      v-if="!canViewStatistics"
      heading-tag="h2"
      :icon="ChartColumn"
      :title="$t('visak.statistics.no_access_title')"
      :description="$t('visak.statistics.no_access_description')"
      data-testid="statistics-no-access"
    />

    <PageTabs v-else :model-value="view" :tabs :label="$t('visak.statistics.tabs.label')" @update:model-value="showView">
      <template #filters>
        <StatisticsFilterBar v-if="isAtLeastMd" v-bind="filterBar" />
        <button
          v-else
          type="button"
          :class="[controlVariants({ size: 'sm', active: activeFilterCount > 0, voice: 'sentence' }), 'w-full justify-start']"
          aria-haspopup="dialog"
          :aria-expanded="sheetOpen"
          data-testid="statistics-filters-open"
          @click="sheetOpen = true"
        >
          <SlidersHorizontal class="size-4 shrink-0" aria-hidden="true" />
          <span class="sr-only">{{ $t('visak.statistics.filters_change') }}:</span>
          <span class="truncate">{{ filterSummary }}</span>
        </button>
      </template>

      <div ref="content" class="flex min-w-0 flex-col gap-6 lg:gap-8" :style="loading && heldHeight ? { minHeight: `${heldHeight}px` } : undefined">
        <template v-if="view === 'apzvalga'">
          <StatisticsLoadState v-if="!comparison || !records || (!singleUnit && !overview)" :failed="comparisonFailed || recordsFailed || overviewFailed" @retry="retryComparison(); retryRecords(); retryOverview()" />
          <UnitProfilePanel v-else-if="singleUnit" :comparison :votes="voteCounts(records.meetings)" />
          <OverviewNumbers v-else :numbers flush :against="comparison.previous?.label" :info-title="$t('visak.statistics.tabs.overview')">
            <template #info>
              <dl class="space-y-1">
                <div v-for="count in counts" :key="count.key" class="flex justify-between gap-4">
                  <dt class="text-muted-foreground">
                    {{ count.label }}
                  </dt>
                  <dd class="shrink-0 font-medium tabular-nums">
                    {{ count.value }}
                  </dd>
                </div>
              </dl>
              <p v-if="comparisonNote">
                {{ comparisonNote }}
              </p>
            </template>
          </OverviewNumbers>

          <template v-if="templates">
            <AgendaTemplatePanel v-for="template in shownTemplates" :key="template.key" :template :tenants="tenantFilterOptions" :single="singleUnit" />
          </template>
          <StatisticsLoadState v-else-if="templatesFailed" failed @retry="retryTemplates" />

          <InstitutionCoveragePanels v-if="coverage?.totals.institutions_total" :statistics="coverage" />
          <EmptyState v-else-if="coverage" :icon="ChartColumn" :title="$t('visak.statistics.empty_coverage')" />
          <StatisticsLoadState v-else :failed="coverageFailed" @retry="retryCoverage" />

          <InstitutionStatusTrendPanel
            v-if="mounted"
            :tenant-ids="selectedTenantKeys"
            :type-ids="selectedTypeIds.map(String)"
            :from="period.from"
            :to="period.to"
            :can-scope-status-history-by-type
          />
        </template>

        <template v-else-if="view === 'atstovai'">
          <StatisticsLoadState v-if="!coverage" :failed="coverageFailed" @retry="retryCoverage" />
          <EmptyState v-else-if="!coverage.totals.institutions_total" :icon="ChartColumn" :title="$t('visak.statistics.empty_coverage')" />
          <SeatsPanel v-else :rows :single="singleUnit" />
        </template>

        <template v-else>
          <StatisticsLoadState v-if="!coverage || !records || !comparison" :failed="coverageFailed || recordsFailed || comparisonFailed" @retry="retryCoverage(); retryRecords(); retryComparison()" />
          <EmptyState
            v-else-if="records.meetings.length === 0"
            :icon="ChartColumn"
            :title="$t('visak.statistics.empty_title')"
            :description="$t('visak.statistics.empty_description')"
          />
          <template v-else-if="view === 'posedziai'">
            <VotesPanel
              :rows
              :records="records.meetings"
              :single="singleUnit"
              :period="period.label"
              :average="comparison.averages.rates.aligned"
              :previous="comparison.previous"
              :fill-href
              @select-unit="id => visit(query({ tenant_ids: [id] }))"
            />
            <MeetingRhythmPanel :rows :records="records.meetings" :types="coverage.types" :single="singleUnit" :period="records.period" :statistics="meetings" />
          </template>
          <TermStory
            v-else
            :name="storyName"
            :rows
            :records="records.meetings"
            :coverage
            :single="singleUnit"
            :period="records.period"
            :rates="unitProfile(comparison, voteCounts(records.meetings))"
            :average="comparison.averages.rates.aligned"
            :previous="comparison.previous"
            :tenant-ids="selectedTenantIds"
            :links="{ fill: fillHref, silent: silentHref, vacant: route('duties.index', { data_quality: 'vacant' }) }"
            @close="showView('apzvalga')"
          />
        </template>
      </div>
    </PageTabs>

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
import { CalendarDays, ChartColumn, Download, LayoutDashboard, Route, SlidersHorizontal, UsersRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch } from 'vue';

import { useAtLeast } from '@/Composables/useAtLeast';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewNumbers from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import PageTabs from '@/Components/Patterns/PageTabs.vue';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import AgendaTemplatePanel from '@/Features/Admin/VisakStatistics/AgendaTemplatePanel.vue';
import InstitutionCoveragePanels from '@/Features/Admin/VisakStatistics/InstitutionCoveragePanels.vue';
import InstitutionStatusTrendPanel from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendPanel.vue';
import MeetingRhythmPanel from '@/Features/Admin/VisakStatistics/MeetingRhythmPanel.vue';
import SeatsPanel from '@/Features/Admin/VisakStatistics/SeatsPanel.vue';
import StatisticsFilterBar, { type PeriodPart } from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import StatisticsLoadState from '@/Features/Admin/VisakStatistics/StatisticsLoadState.vue';
import UnitProfilePanel from '@/Features/Admin/VisakStatistics/UnitProfilePanel.vue';
import VotesPanel from '@/Features/Admin/VisakStatistics/VotesPanel.vue';
import { statisticsCounts, statisticsNumbers } from '@/Features/Admin/VisakStatistics/statisticsNumbers';
import { statisticsRows, voteCounts } from '@/Features/Admin/VisakStatistics/statisticsViews';
import TermStory from '@/Features/Admin/VisakStatistics/term/TermStory.vue';
import { unitProfile } from '@/Features/Admin/VisakStatistics/unitProfile';
import type { StatisticsPeriod, StatisticsType } from '@/Features/Admin/VisakStatistics/types';
import { useStatisticsDataset, type StatisticsQuery } from '@/Features/Admin/VisakStatistics/useStatisticsDataset';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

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

const storyName = computed(() => unitName.value ?? (filteredTenantIds.value.length > 0 ? $t('visak.statistics.term.some_units') : entityText('all', 'tenant')));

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

const views = ['apzvalga', 'posedziai', 'atstovai', 'eiga'] as const;
type StatisticsView = typeof views[number];

const view = computed<StatisticsView>(() => views.find(name => name === requestedParam('view')) ?? 'apzvalga');

const tabs = computed(() => [
  { value: 'apzvalga' as const, label: $t('visak.statistics.tabs.overview'), icon: LayoutDashboard },
  { value: 'posedziai' as const, label: $t('visak.statistics.tabs.meetings'), icon: CalendarDays },
  { value: 'atstovai' as const, label: $t('visak.statistics.tabs.people'), icon: UsersRound },
  { value: 'eiga' as const, label: $t('visak.statistics.tabs.term'), icon: Route },
]);

function urlOf(next: StatisticsView): string {
  const url = new URL(page.url, window.location.origin);
  if (next === 'apzvalga') {
    url.searchParams.delete('view');
  }
  else {
    url.searchParams.set('view', next);
  }

  return `${url.pathname}${url.search}`;
}

/** Every tab reads the same filters, so changing it is only a history entry. */
function showView(next: StatisticsView): void {
  if (next !== view.value) {
    router.push({ url: urlOf(next), preserveState: true, preserveScroll: true });
  }
}

/** The chapters of the earlier one-page layout, which shared links still name. */
const oldChapters: Record<string, StatisticsView> = { aprepties: 'apzvalga', posedziai: 'posedziai', zmones: 'atstovai', tendencija: 'apzvalga' };

function visit(filters: Record<string, string | number[]>): void {
  const params = view.value === 'apzvalga' ? filters : { ...filters, view: view.value };
  // The filters stick over the charts, so the reader stays where they were.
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

/** Ticking none or all of them is no filter. */
function changeFilter(key: 'tenant_ids' | 'type_ids', ids: number[], current: number[], all: number): void {
  const next = ids.length > 0 && ids.length < all ? ids : [];
  if (next.length !== current.length || next.some(id => !current.includes(id))) {
    visit(query({ [key]: next.length > 0 ? next : undefined }));
  }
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
  onTenants: (ids: number[]) => changeFilter('tenant_ids', ids, filteredTenantIds.value, props.tenantOptions.length),
  onTypes: (ids: number[]) => changeFilter('type_ids', ids, props.selectedTypeIds, props.typeOptions.length),
  onClear: () => visit({}),
}));

const isAtLeastMd = useAtLeast('md');
const sheetOpen = ref(false);
watch(isAtLeastMd, () => {
  sheetOpen.value = false;
});

const activeFilterCount = computed(() => filteredTenantIds.value.length + props.selectedTypeIds.length + (periodPart.value === 'whole' ? 0 : 1));

/** On a phone the filters are in a sheet, so their button says what they are set to. */
const filterSummary = computed(() => {
  const count = (label: string, value: number) => $t('visak.statistics.filters_summary_count', { label, count: String(value) });

  return [
    selectedCadence.value?.label ?? $t('visak.statistics.last_12_months'),
    selectedCadence.value ? $t(`visak.statistics.part.${periodPart.value}`) : null,
    filteredTenantIds.value.length > 0 ? count($t('forms.fields.tenants'), filteredTenantIds.value.length) : null,
    props.selectedTypeIds.length > 0 ? count($t('visak.statistics.types_filter'), props.selectedTypeIds.length) : null,
  ].filter(Boolean).join(' · ');
});

const numbers = computed(() => (overview.value && comparison.value && records.value
  ? statisticsNumbers(overview.value.totals, comparison.value, voteCounts(records.value.meetings), {
      meetings: route('meetings.index', selectedTenantShortnames.value ? { tenant_shortnames: selectedTenantShortnames.value } : {}),
      institutions: route('institutions.index', selectedTenantShortnames.value ? { tenant_shortname: selectedTenantShortnames.value } : {}),
      duties: route('duties.index', overview.value.totals.duties_vacant > 0 ? { data_quality: 'vacant' } : {}),
    })
  : []));
const counts = computed(() => (overview.value && records.value ? statisticsCounts(overview.value.totals, voteCounts(records.value.meetings)) : []));
const comparisonNote = computed(() => (comparison.value?.previous ? $t('visak.statistics.numbers.compared', { term: comparison.value.previous.label }) : undefined));

const mounted = ref(false);
onMounted(() => {
  mounted.value = true;
  const chapter = oldChapters[window.location.hash.slice(1)];
  if (chapter && chapter !== view.value) {
    router.replace({ url: urlOf(chapter), preserveState: true, preserveScroll: true });
  }
});
const enabled = computed(() => mounted.value && props.canViewStatistics);
const datasetFilters = computed<StatisticsQuery>((previous) => {
  const current: StatisticsQuery = {
    ...query(),
    from: props.period.from,
    to: props.period.to < props.period.from ? undefined : props.period.to,
  };

  return JSON.stringify(previous) === JSON.stringify(current) ? previous! : current;
});

const recordsNeeded = computed(() => enabled.value && view.value !== 'atstovai');

const { data: overview, failed: overviewFailed, retry: retryOverview } = useStatisticsDataset('overview', datasetFilters, computed(() => enabled.value && view.value === 'apzvalga' && !singleUnit.value));
const { data: coverage, failed: coverageFailed, retry: retryCoverage } = useStatisticsDataset('coverage', datasetFilters, enabled);
const { data: meetings } = useStatisticsDataset('meetings', datasetFilters, computed(() => enabled.value && view.value === 'posedziai'));
const { data: records, failed: recordsFailed, retry: retryRecords } = useStatisticsDataset('records', datasetFilters, recordsNeeded);
const { data: comparison, failed: comparisonFailed, retry: retryComparison } = useStatisticsDataset('comparison', datasetFilters, recordsNeeded);

/** A picked type may offer agenda templates, whose answers the general charts cannot show. */
const { data: templates, failed: templatesFailed, retry: retryTemplates } = useStatisticsDataset('templates', datasetFilters, computed(() => enabled.value && view.value === 'apzvalga' && props.selectedTypeIds.length > 0));
const shownTemplates = computed(() => templates.value?.templates.filter(template => template.items.length > 0 || template.plain > 0) ?? []);

const rows = computed(() => (coverage.value ? statisticsRows(coverage.value, records.value?.meetings ?? []) : []));
const fillHref = computed(() => route('meetings.index', {
  completion_status: 'incomplete',
  ...(selectedTenantShortnames.value ? { tenant_shortnames: selectedTenantShortnames.value } : {}),
}));

const silentHref = computed(() => route('institutions.index', {
  activity_status: 'overdue,no_activity',
  ...(selectedTenantShortnames.value ? { tenant_shortname: selectedTenantShortnames.value } : {}),
}));

const content = ref<HTMLElement>();
const heldHeight = ref(0);
const loading = computed(() => (!coverage.value && !coverageFailed.value) || (recordsNeeded.value && !records.value && !recordsFailed.value));
// A short skeleton would clamp the scroll position while filters reload a long tab.
watch(loading, (now) => {
  heldHeight.value = now ? content.value?.offsetHeight ?? 0 : 0;
});
watch(view, () => {
  heldHeight.value = 0;
});
</script>
