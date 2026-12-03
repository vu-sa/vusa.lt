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

    <StatisticsFilterBar
      v-if="canViewStatistics"
      :cadences="cadenceOptions"
      :cadence-id="period.cadence_id"
      :part="periodPart"
      :tenants="tenantFilterOptions"
      :filtered-tenant-ids
      :types="typeOptions"
      :filtered-type-ids="selectedTypeIds"
      :can-clear
      @part="changePeriodPart"
      @cadence="changeCadence"
      @toggle-tenant="toggleTenant"
      @toggle-type="toggleType"
      @clear="visit({})"
    />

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

        <EmptyState
          v-if="totalMeetings === 0"
          :icon="ChartColumn"
          :title="$t('visak.statistics.empty_title')"
          :description="$t('visak.statistics.empty_description')"
        />

        <OverviewSection
          v-if="gridTenants.length > 0"
          :title="$t('visak.statistics.matrix_title')"
          :icon="Grid3x3"
          class="min-w-0"
        >
          <div class="flex flex-col gap-4">
            <UnitChartLegend />
            <TenantTypeGrid
              :columns="columns.single"
              :tenants="gridTenants"
              :totals="statistics.totals"
              :label="$t('visak.statistics.matrix_title')"
            />
            <p v-if="tenantsWithoutInstitutions.length" class="text-sm text-muted-foreground" data-testid="tenants-without-institutions">
              {{ $t('visak.statistics.tenants_without_institutions', { tenants: tenantsWithoutInstitutions.map(tenant => tenant.shortname).join(', ') }) }}
            </p>
          </div>
        </OverviewSection>

        <OverviewSection
          v-for="column in columns.multi"
          :key="column.id ?? 'other'"
          :title="column.title"
          :icon="Grid3x3"
          class="min-w-0"
          :data-multi-type="column.id ?? 'other'"
        >
          <OverviewChart :summary="multiSummary(column)">
            <InstitutionUnitChart :rows="multiRows(column)" :label="column.title" />
          </OverviewChart>
        </OverviewSection>

        <div class="grid gap-8 lg:grid-cols-2 lg:gap-10">
          <OverviewSection :title="$t('visak.statistics.meetings_by_type')" :icon="ChartColumn" class="min-w-0">
            <OverviewChart :summary="meetingsByTypeSummary">
              <StatsBarChart :data="meetingsByType" :label="$t('visak.statistics.meetings_by_type')" />
            </OverviewChart>
          </OverviewSection>
          <OverviewSection id="representative-statistics" :title="$t('visak.statistics.representatives_title')" :icon="Users" class="min-w-0">
            <OverviewChart :summary="representativesSummary(statistics.totals.representatives)">
              <StatsBarChart :data="representativeBars(statistics.totals.representatives)" :label="$t('visak.statistics.representatives_title')" />
            </OverviewChart>
          </OverviewSection>
        </div>
      </template>
    </Deferred>

    <OverviewSection v-if="canViewStatistics" :title="$t('visak.overview.trend.title')" :icon="ChartArea" class="min-w-0">
      <InstitutionStatusTrendChart
        :data="statusHistory.data.value ?? []"
        :missing-dates="statusHistory.missingDates.value"
        :days="historyDays"
        :loading="statusHistory.isFetching.value"
        :baseline-date="statusHistory.baselineDate.value"
        @update:days="historyDays = $event"
      />
      <p v-if="statusHistory.pending.value" class="mt-2 text-sm text-muted-foreground" role="status">
        {{ $t('metrics.history.pending') }}
      </p>
      <p v-if="statusHistory.error.value" class="mt-2 text-sm text-status-danger" role="alert">
        {{ $t('metrics.history.error') }}
      </p>
    </OverviewSection>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, router, usePage } from '@inertiajs/vue3';
import { ChartArea, ChartColumn, Download, Grid3x3, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewChart from '@/Components/Overview/OverviewChart.vue';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { Button } from '@/Components/ui/button';
import { formatRecordDate } from '@/Utils/dateTime';

import InstitutionStatusTrendChart from './Components/InstitutionStatusTrendChart.vue';
import InstitutionUnitChart from './Components/Statistics/InstitutionUnitChart.vue';
import StatisticsFilterBar, { type PeriodPart } from './Components/Statistics/StatisticsFilterBar.vue';
import StatisticsSkeleton from './Components/Statistics/StatisticsSkeleton.vue';
import { institutionsOf, splitColumns, unrepresentedCount, type StatisticsColumn } from './Components/Statistics/statisticsLayout';
import StatsBarChart from './Components/Statistics/StatsBarChart.vue';
import TenantTypeGrid from './Components/Statistics/TenantTypeGrid.vue';
import type { BarDatum, StatisticsRepresentatives, StatisticsTenant, StatisticsType } from './Components/Statistics/types';
import UnitChartLegend from './Components/Statistics/UnitChartLegend.vue';
import type { UnitChartRow } from './Components/Statistics/InstitutionUnitChart.vue';
import { unitLabel } from './Components/Statistics/unitLabel';
import { useTenantStatusHistory } from './Composables/useTenantStatusHistory';
import type { AtstovavimasTenant } from './types';

interface CadenceOption {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
}

interface StatisticsPeriod {
  cadence_id: string | null;
  label: string;
  from: string;
  to: string;
}

interface StatisticsPayload {
  period: StatisticsPeriod;
  types: StatisticsType[];
  tenants: StatisticsTenant[];
  totals: {
    meetings_count: number;
    institutions_total: number;
    met: number;
    declared_none: number;
    no_info: number;
    duties_total: number;
    duties_vacant: number;
    representatives: StatisticsRepresentatives;
  };
}

const props = defineProps<{
  tenantOptions: AtstovavimasTenant[];
  selectedTenantIds: number[];
  cadenceOptions: CadenceOption[];
  period: StatisticsPeriod;
  canViewStatistics: boolean;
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
  router.get(route('dashboard.atstovavimas.statistika'), params, {
    preserveState: true,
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

function toggleType(typeId: number): void {
  const current = props.selectedTypeIds;
  const next = current.includes(typeId) ? current.filter(id => id !== typeId) : [...current, typeId];
  visit(query({ type_ids: next.length > 0 ? next : undefined }));
}

function toggleTenant(tenantId: number): void {
  const current = filteredTenantIds.value;
  const next = current.includes(tenantId) ? current.filter(id => id !== tenantId) : [...current, tenantId];
  visit(query({ tenant_ids: next.length > 0 ? next : undefined }));
}

const exportHref = computed(() => route('dashboard.atstovavimas.statistika.export', query()));

const totalMeetings = computed(() => props.statistics?.totals.meetings_count ?? 0);

const numbers = computed<OverviewNumberItem[]>(() => {
  const totals = props.statistics?.totals;
  if (!totals) {
    return [];
  }

  return [
    { key: 'meetings', label: $t('visak.statistics.numbers.meetings'), value: totals.meetings_count, href: route('meetings.index') },
    { key: 'institutions', label: $t('visak.statistics.numbers.institutions_met', { total: String(totals.institutions_total) }), value: totals.met, href: route('institutions.index') },
    { key: 'active', label: $t('visak.statistics.numbers.active_30', { total: String(totals.representatives.total) }), value: totals.representatives.active_last_30_days, href: '#representative-statistics' },
    { key: 'vacant', label: $t('visak.statistics.numbers.vacant', { total: String(totals.duties_total) }), value: totals.duties_vacant, href: route('duties.index', { data_quality: 'vacant' }), tone: 'attention' },
  ];
});

/** Types no selected unit has a body of are dropped from every view: a column of dots says nothing. */
const visibleTypes = computed<StatisticsType[]>(() => {
  const { statistics } = props;
  if (!statistics) {
    return [];
  }
  const present = new Set(statistics.tenants.flatMap(tenant => tenant.cells.map(cell => cell.type_id)));

  return statistics.types.filter(type => present.has(type.id));
});

const columns = computed(() => splitColumns(visibleTypes.value, props.statistics?.tenants ?? [], $t('visak.statistics.other_type')));

const gridTenants = computed(() => props.statistics?.tenants.filter(tenant => tenant.institutions.length > 0) ?? []);
const tenantsWithoutInstitutions = computed(() => props.statistics?.tenants.filter(tenant => tenant.institutions.length === 0) ?? []);

const meetingsByType = computed<BarDatum[]>(() => {
  const { statistics } = props;
  if (!statistics) {
    return [];
  }

  return visibleTypes.value.map(type => ({
    key: String(type.id),
    label: type.title,
    value: statistics.tenants.reduce((sum, tenant) => sum + (tenant.cells.find(cell => cell.type_id === type.id)?.meetings_count ?? 0), 0),
  }));
});

const meetingsByTypeSummary = computed(() => {
  const top = [...meetingsByType.value].sort((a, b) => b.value - a.value)[0];

  if (totalMeetings.value === 0) {
    return $t('visak.statistics.empty_title');
  }

  return top && top.value > 0
    ? $t('visak.statistics.meetings_by_type_summary', { total: String(totalMeetings.value), type: top.label, count: String(top.value) })
    : $t('visak.statistics.meetings_untyped_summary', { total: String(totalMeetings.value) });
});

function representativeBars(representatives: StatisticsRepresentatives): BarDatum[] {
  return [
    { key: 'total', label: $t('visak.statistics.reps.total'), value: representatives.total },
    { key: 'active_30', label: $t('visak.statistics.reps.active_30'), value: representatives.active_last_30_days },
    { key: 'active_7', label: $t('visak.statistics.reps.active_7'), value: representatives.active_last_7_days },
    { key: 'never', label: $t('visak.statistics.reps.never'), value: representatives.never_logged_in },
  ];
}

function representativesSummary(representatives: StatisticsRepresentatives): string {
  return $t('visak.statistics.reps.summary', {
    total: String(representatives.total),
    active_30: String(representatives.active_last_30_days),
    active_7: String(representatives.active_last_7_days),
    never: String(representatives.never_logged_in),
  });
}

function multiRows(column: StatisticsColumn): UnitChartRow[] {
  return gridTenants.value.map(tenant => ({
    key: String(tenant.id),
    label: unitLabel(tenant.shortname),
    institutions: institutionsOf(tenant, column.id),
  }));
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

const historyDays = ref(90);
const statusHistory = useTenantStatusHistory();

watch(
  () => [selectedTenantKeys.value.join(','), historyDays.value] as const,
  () => {
    if (props.canViewStatistics && selectedTenantKeys.value.length > 0) {
      statusHistory.load(selectedTenantKeys.value, historyDays.value);
    }
  },
  { immediate: true },
);
</script>
