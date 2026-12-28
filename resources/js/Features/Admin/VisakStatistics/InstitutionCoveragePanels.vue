<template>
  <div ref="root" class="flex min-w-0 flex-col gap-6 lg:gap-8">
    <StatisticsPanel
      v-if="single"
      :title="$t('visak.statistics.panels.by_type')"
      :icon="Grid3x3"
      :summary="matrixSummary"
      data-testid="institutions-by-type"
    >
      <template #actions>
        <StatisticsModeSwitch
          :options="gridColorFilters"
          :label="$t('visak.statistics.toggle.color_label')"
          @toggle="(id) => (gridColorMode = id as GridColorMode)"
        />
      </template>
      <UnitChartLegend :color-mode="gridColorMode" />
      <InstitutionUnitChart
        :rows="typeRows"
        :label="$t('visak.statistics.panels.by_type')"
        :color-mode="gridColorMode"
        :label-width="isAtLeastMd ? 260 : 132"
      />
    </StatisticsPanel>

    <StatisticsPanel
      v-else-if="gridTenants.length > 0 && columns.grid.length > 0"
      :title="$t('visak.statistics.matrix_title')"
      :icon="Grid3x3"
      :summary="matrixSummary"
    >
      <template #actions>
        <div class="flex flex-wrap items-center gap-2">
          <StatisticsModeSwitch
            :options="gridViewFilters"
            :label="$t('visak.statistics.toggle.view_label')"
            data-testid="grid-view-toggle"
            @toggle="(id) => (gridViewMode = id as GridViewMode)"
          />
          <span class="hidden h-5 w-px bg-border sm:block" aria-hidden="true" />
          <StatisticsModeSwitch
            :options="gridColorFilters"
            :label="$t('visak.statistics.toggle.color_label')"
            data-testid="grid-color-toggle"
            @toggle="(id) => (gridColorMode = id as GridColorMode)"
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
          {{
            $t('visak.statistics.tenants_without_institutions', {
              tenants: tenantsWithoutInstitutions.map((tenant) => tenant.shortname).join(' · '),
            })
          }}
        </p>
      </template>
    </StatisticsPanel>

    <StatisticsPanel
      v-for="column in single ? [] : columns.multi"
      :key="multiKey(column)"
      :title="column.title"
      :icon="Grid3x3"
      :headline="collapsedTypes[multiKey(column)] ? multiHeadline(column) : undefined"
      :summary="multiSummary(column)"
      collapsible
      :open="!collapsedTypes[multiKey(column)]"
      :data-multi-type="multiKey(column)"
      @update:open="(value) => setMultiOpen(multiKey(column), value)"
    >
      <InstitutionUnitChart
        :rows="multiRows(column)"
        :label="column.title"
        :color-mode="gridColorMode"
      />
    </StatisticsPanel>
  </div>
</template>

<script setup lang="ts">
import { Grid3x3 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, reactive, ref } from 'vue';

import type { CollectionQuickFilter } from '@/Components/Collection/types';
import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';
import { useAtLeast } from '@/Composables/useAtLeast';

import InstitutionUnitChart, { type UnitChartRow } from './InstitutionUnitChart.vue';
import {
  columnHeading,
  institutionsOf,
  splitColumns,
  unrepresentedCount,
  type StatisticsColumn,
} from './statisticsLayout';
import TenantTypeGrid from './TenantTypeGrid.vue';
import type { GridColorMode, GridViewMode, StatisticsCoverage, StatisticsType } from './types';
import UnitChartLegend from './UnitChartLegend.vue';
import { unitLabel } from './unitLabel';

const props = defineProps<{ statistics: StatisticsCoverage }>();

const visibleTypes = computed<StatisticsType[]>(() => {
  const { statistics } = props;
  if (!statistics) {
    return [];
  }
  const present = new Set(
    statistics.tenants.flatMap((tenant) => tenant.cells.map((cell) => cell.type_id)),
  );

  return statistics.types.filter((type) => present.has(type.id));
});

const gridViewMode = ref<GridViewMode>('summed');
const gridColorMode = ref<GridColorMode>('period');

const gridViewFilters = computed<CollectionQuickFilter[]>(() => [
  {
    id: 'summed',
    label: $t('visak.statistics.toggle.summed'),
    active: gridViewMode.value === 'summed',
  },
  {
    id: 'expanded',
    label: $t('visak.statistics.toggle.expanded'),
    active: gridViewMode.value === 'expanded',
  },
]);

const gridColorFilters = computed<CollectionQuickFilter[]>(() => [
  {
    id: 'period',
    label: $t('visak.statistics.toggle.color_period'),
    active: gridColorMode.value === 'period',
  },
  {
    id: 'status',
    label: $t('visak.statistics.toggle.color_status'),
    active: gridColorMode.value === 'status',
  },
]);

const columns = computed(() =>
  splitColumns(
    visibleTypes.value,
    props.statistics?.tenants ?? [],
    $t('visak.statistics.other_type'),
  ),
);
const gridTenants = computed(
  () => props.statistics?.tenants.filter((tenant) => tenant.institutions.length > 0) ?? [],
);
const tenantsWithoutInstitutions = computed(
  () => props.statistics?.tenants.filter((tenant) => tenant.institutions.length === 0) ?? [],
);

/** One unit would be a grid of a single row, so its institutions stand by type, one square each. */
const isAtLeastMd = useAtLeast('md');
const single = computed(() => props.statistics.tenants.length === 1);
const typeRows = computed<UnitChartRow[]>(() =>
  columns.value.grid.map((column) => ({
    key: multiKey(column),
    label: isAtLeastMd.value ? column.title : columnHeading(column),
    institutions: props.statistics.tenants.flatMap((tenant) => institutionsOf(tenant, column.id)),
  })),
);

const root = ref<HTMLElement>();
const collapsedTypes = reactive<Record<string, boolean>>({});
const multiKey = (column: StatisticsColumn) => String(column.id ?? 'other');

function setMultiOpen(key: string, open: boolean): void {
  collapsedTypes[key] = !open;
}

async function expandAndScrollMulti(typeKey: string): Promise<void> {
  collapsedTypes[typeKey] = false;
  await nextTick();
  root.value
    ?.querySelector(`[data-multi-type="${typeKey}"]`)
    ?.scrollIntoView?.({ behavior: 'smooth', block: 'start' });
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
  return gridTenants.value.map((tenant) => ({
    key: String(tenant.id),
    label: unitLabel(tenant.shortname),
    institutions: institutionsOf(tenant, column.id),
  }));
}

function multiHeadline(column: StatisticsColumn): string {
  const institutions = gridTenants.value.flatMap((tenant) => institutionsOf(tenant, column.id));
  const met = institutions.filter((institution) => institution.state === 'met').length;

  return `${met} / ${institutions.length}`;
}

function multiSummary(column: StatisticsColumn): string {
  const institutions = gridTenants.value.flatMap((tenant) => institutionsOf(tenant, column.id));
  const count = (state: string) =>
    institutions.filter((institution) => institution.state === state).length;

  return $t('visak.statistics.multi_summary', {
    met: String(count('met')),
    total: String(institutions.length),
    meetings: String(
      institutions.reduce((sum, institution) => sum + institution.meetings_count, 0),
    ),
    no_info: String(count('no_info')),
    unrepresented: String(unrepresentedCount(institutions)),
  });
}
</script>
