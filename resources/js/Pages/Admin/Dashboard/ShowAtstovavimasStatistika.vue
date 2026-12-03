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

    <!-- A hairline band, not the header's actions: period and units are this page's filters, and the title needs its width. -->
    <div
      v-if="canViewStatistics"
      class="flex flex-wrap items-center gap-3 border-y border-border py-3"
      data-slot="statistics-filters"
    >
      <NativeSelect
        :model-value="period.cadence_id ?? ''"
        :options="cadenceSelectOptions"
        :aria-label="$t('visak.statistics.cadence')"
        size="sm"
        class="w-36"
        @update:model-value="changeCadence"
      />
      <FormSegmentedControl
        :model-value="periodPart"
        :options="periodPartOptions"
        :label="$t('visak.statistics.period_part')"
        voice="sentence"
        class="w-full sm:w-auto"
        @update:model-value="changePeriodPart"
      />
      <TenantScopeSelector
        compact
        :label="$t('visak.tenant_scope.stats_label')"
        :tenants="tenantOptions"
        :selected-tenants="selectedTenantKeys"
        @update:selected-tenants="changeTenants"
      />
    </div>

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

        <OverviewSection :title="$t('visak.statistics.matrix_title')" :icon="Grid3x3" class="min-w-0">
          <TenantTypeMatrix :types="visibleTypes" :tenants="statistics.tenants" />
        </OverviewSection>

        <div class="grid gap-8 lg:grid-cols-2 lg:gap-10">
          <OverviewSection :title="$t('visak.statistics.meetings_by_type')" :icon="ChartColumn" class="min-w-0">
            <OverviewChart :summary="meetingsByTypeSummary">
              <StatsBarChart :data="meetingsByType" :label="$t('visak.statistics.meetings_by_type')" />
            </OverviewChart>
          </OverviewSection>
          <OverviewSection :title="$t('visak.statistics.representatives_title')" :icon="Users" class="min-w-0">
            <OverviewChart :summary="representativesSummary(statistics.totals.representatives)">
              <StatsBarChart :data="representativeBars(statistics.totals.representatives)" :label="$t('visak.statistics.representatives_title')" />
            </OverviewChart>
          </OverviewSection>
        </div>

        <OverviewSection :title="$t('visak.statistics.tenants_title')" :icon="Building2" class="min-w-0">
          <UnitChartLegend class="mb-4" />
          <div class="grid gap-6 xl:grid-cols-2">
            <SectionCard
              v-for="tenant in tenantsWithInstitutions"
              :id="`tenant-${tenant.id}`"
              :key="tenant.id"
              :title="tenant.shortname"
              :count="tenantMeetings(tenant)"
              class="min-w-0 scroll-mt-24"
              :data-tenant-panel="tenant.id"
            >
              <div class="flex flex-col gap-5">
                <OverviewChart :summary="tenantSummary(tenant)">
                  <InstitutionUnitChart
                    :types="visibleTypes"
                    :institutions="tenant.institutions"
                    hide-legend
                    :label="$t('visak.statistics.unit_chart_label', { tenant: tenant.shortname })"
                  />
                </OverviewChart>
                <p class="text-sm text-muted-foreground" data-testid="tenant-representatives">
                  {{ representativesSummary(tenant.representatives) }}
                </p>
              </div>
            </SectionCard>
          </div>
          <p v-if="tenantsWithoutInstitutions.length" class="mt-4 text-sm text-muted-foreground" data-testid="tenants-without-institutions">
            {{ $t('visak.statistics.tenants_without_institutions', { tenants: tenantsWithoutInstitutions.map(tenant => tenant.shortname).join(', ') }) }}
          </p>
        </OverviewSection>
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
import { Building2, ChartArea, ChartColumn, Download, Grid3x3, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewChart from '@/Components/Overview/OverviewChart.vue';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import FormSegmentedControl from '@/Components/Patterns/FormSegmentedControl.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import SectionCard from '@/Components/Patterns/SectionCard.vue';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { formatRecordDate } from '@/Utils/dateTime';

import InstitutionStatusTrendChart from './Components/InstitutionStatusTrendChart.vue';
import InstitutionUnitChart from './Components/Statistics/InstitutionUnitChart.vue';
import StatisticsSkeleton from './Components/Statistics/StatisticsSkeleton.vue';
import StatsBarChart from './Components/Statistics/StatsBarChart.vue';
import TenantTypeMatrix from './Components/Statistics/TenantTypeMatrix.vue';
import UnitChartLegend from './Components/Statistics/UnitChartLegend.vue';
import type { BarDatum, StatisticsRepresentatives, StatisticsTenant, StatisticsType } from './Components/Statistics/types';
import TenantScopeSelector from './Components/TenantScopeSelector.vue';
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

type PeriodPart = 'whole' | 'autumn' | 'spring';

const props = defineProps<{
  tenantOptions: AtstovavimasTenant[];
  selectedTenantIds: number[];
  cadenceOptions: CadenceOption[];
  period: StatisticsPeriod;
  canViewStatistics: boolean;
  statistics?: StatisticsPayload;
}>();

const page = usePage();
const selectedTenantKeys = computed(() => props.selectedTenantIds.map(String));
const selectedCadence = computed(() => props.cadenceOptions.find(cadence => cadence.id === props.period.cadence_id) ?? null);

const cadenceSelectOptions = computed(() => props.cadenceOptions.map(cadence => ({ value: cadence.id, label: cadence.label })));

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

const periodPartOptions = computed(() => [
  { value: 'whole' as const, label: $t('visak.statistics.part.whole') },
  { value: 'autumn' as const, label: $t('visak.statistics.part.autumn') },
  { value: 'spring' as const, label: $t('visak.statistics.part.spring') },
]);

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
    tenant_ids: props.selectedTenantIds,
    ...overrides,
  };

  return Object.fromEntries(Object.entries(merged).filter((entry): entry is [string, string | number[]] => entry[1] !== undefined));
}

function visit(params: Record<string, string | number[]>): void {
  router.get(route('dashboard.atstovavimas.statistika'), params, {
    preserveState: true,
    only: ['statistics', 'period', 'selectedTenantIds'],
  });
}

function changeCadence(value: string | number | null | undefined): void {
  if (value === null || value === undefined || value === '') {
    return;
  }
  visit(query({ cadence_id: String(value), from: undefined, to: undefined }));
}

function changePeriodPart(part: PeriodPart): void {
  const cadence = selectedCadence.value;
  if (!cadence) {
    return;
  }
  const bounds = part === 'whole' ? { from: undefined, to: undefined } : semesterBounds(cadence)[part];
  visit(query(bounds));
}

function changeTenants(tenantIds: string[]): void {
  visit(query({ tenant_ids: tenantIds.map(Number) }));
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
    { key: 'active', label: $t('visak.statistics.numbers.active_30', { total: String(totals.representatives.total) }), value: totals.representatives.active_last_30_days, href: route('representatives.index') },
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

const tenantsWithInstitutions = computed(() => props.statistics?.tenants.filter(tenant => tenant.institutions.length > 0) ?? []);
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

function tenantMeetings(tenant: StatisticsTenant): number {
  return tenant.institutions.reduce((sum, institution) => sum + institution.meetings_count, 0);
}

function tenantSummary(tenant: StatisticsTenant): string {
  const count = (state: string) => tenant.institutions.filter(institution => institution.state === state).length;

  return $t('visak.statistics.tenant_summary', {
    met: String(count('met')),
    declared: String(count('declared_none')),
    no_info: String(count('no_info')),
    total: String(tenant.institutions.length),
    meetings: String(tenantMeetings(tenant)),
    vacant: String(tenant.duties_vacant),
    duties: String(tenant.duties_total),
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
