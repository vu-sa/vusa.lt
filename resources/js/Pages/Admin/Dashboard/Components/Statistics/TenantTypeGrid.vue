<template>
  <!-- Drawn at its own size and scrolled on phones: scaled down, the figures in the squares stop being readable. -->
  <div class="overflow-x-auto" data-slot="tenant-type-grid">
    <svg
      ref="svgRef"
      :width="layout.width"
      :height="layout.height"
      :viewBox="`0 0 ${layout.width} ${layout.height}`"
      class="block max-w-none"
      role="img"
      :aria-label="label"
    >
      <g data-slot="grid-header">
        <text
          v-for="(column, index) in columns"
          :key="column.id ?? 'other'"
          :transform="`rotate(-40, ${columnX(index) + CELL / 2}, ${header - 10})`"
          :x="columnX(index) + CELL / 2"
          :y="header - 10"
          class="fill-muted-foreground text-[12px]"
        >
          {{ column.title }}
        </text>
        <text
          v-for="(heading, index) in figureHeadings"
          :key="heading"
          :x="figureX(index) + FIGURE - 8"
          :y="header - 10"
          text-anchor="end"
          class="fill-muted-foreground text-[12px]"
        >
          {{ heading }}
        </text>
      </g>

      <g
        v-for="(row, rowIndex) in rows"
        :key="row.tenant.id"
        :transform="`translate(0, ${header + rowIndex * CELL})`"
        :data-tenant="row.tenant.id"
      >
        <line :x1="0" :x2="layout.width" :y1="0" :y2="0" class="stroke-border" />
        <text :x="0" :y="CELL / 2" dominant-baseline="central" class="fill-foreground text-[13px] font-semibold">
          {{ unitLabel(row.tenant.shortname) }}
        </text>
        <template v-for="(cell, columnIndex) in row.cells" :key="columns[columnIndex]?.id ?? 'other'">
          <UnitSquare
            v-if="cell"
            :square="cell"
            :x="columnX(columnIndex) + (CELL - SQUARE) / 2"
            :y="(CELL - SQUARE) / 2"
            :size="SQUARE"
          />
          <circle v-else :cx="columnX(columnIndex) + CELL / 2" :cy="CELL / 2" r="2" class="fill-border" data-missing />
        </template>
        <text
          v-for="(figure, index) in row.figures"
          :key="index"
          :x="figureX(index) + FIGURE - 8"
          :y="CELL / 2"
          dominant-baseline="central"
          text-anchor="end"
          :class="['text-[13px] tabular-nums', index === 0 ? 'fill-foreground font-semibold' : 'fill-muted-foreground']"
          :data-figure="figureKeys[index]"
        >
          {{ figure }}
        </text>
      </g>

      <g :transform="`translate(0, ${header + rows.length * CELL})`" data-slot="grid-totals">
        <line :x1="0" :x2="layout.width" :y1="0" :y2="0" class="stroke-foreground/40" />
        <text :x="0" :y="CELL / 2" dominant-baseline="central" class="fill-foreground text-[13px] font-semibold">
          {{ $t('visak.statistics.total') }}
        </text>
        <text
          v-for="(total, index) in columnTotals"
          :key="index"
          :x="columnX(index) + CELL / 2"
          :y="CELL / 2"
          dominant-baseline="central"
          text-anchor="middle"
          class="fill-muted-foreground text-[11px] tabular-nums"
          :data-column-total="columns[index]?.id ?? 'other'"
        >
          {{ total }}
        </text>
        <text
          v-for="(figure, index) in totalFigures"
          :key="index"
          :x="figureX(index) + FIGURE - 8"
          :y="CELL / 2"
          dominant-baseline="central"
          text-anchor="end"
          :class="['text-[13px] tabular-nums', index === 0 ? 'fill-foreground font-semibold' : 'fill-muted-foreground']"
          :data-total-figure="figureKeys[index]"
        >
          {{ figure }}
        </text>
      </g>
    </svg>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { institutionsOf, squareFor, tenantMeetings, unrepresentedCount, type StatisticsColumn, type UnitSquareModel } from './statisticsLayout';
import type { StatisticsRepresentatives, StatisticsTenant } from './types';
import UnitSquare from './UnitSquare.vue';
import { unitLabel } from './unitLabel';

/** Units × types: a square per unit and type, so a column reads as "how did every unit's Taryba do"; several bodies of a type are summed. */
const props = defineProps<{
  columns: StatisticsColumn[];
  tenants: StatisticsTenant[];
  /** The payload's totals: a rep in two units is one person, so per-unit counts don't add up. */
  totals: { meetings_count: number; duties_total: number; duties_vacant: number; representatives: StatisticsRepresentatives };
  /** The chart's accessible name. */
  label: string;
}>();

const LABEL = 96;
const CELL = 44;
const SQUARE = 34;
const FIGURE = 104;

/** Room for the longest rotated type title, so a filtered grid doesn't float under an empty band. */
const header = computed(() => {
  const longest = Math.max(0, ...props.columns.map(column => column.title.length));

  return Math.min(170, Math.max(44, Math.ceil(longest * 6.2 * Math.sin(Math.PI * 40 / 180)) + 28));
});

const figureKeys = ['meetings', 'unrepresented', 'vacant', 'active'] as const;
const figureHeadings = computed(() => [
  $t('visak.statistics.grid.meetings'),
  $t('visak.statistics.grid.unrepresented'),
  $t('visak.statistics.grid.vacant'),
  $t('visak.statistics.grid.active'),
]);

const svgRef = ref<SVGSVGElement | null>(null);

const columnX = (index: number) => LABEL + index * CELL;
const figureX = (index: number) => LABEL + props.columns.length * CELL + index * FIGURE;

const rows = computed(() => props.tenants.map(tenant => ({
  tenant,
  cells: props.columns.map((column): UnitSquareModel | undefined => {
    const institutions = institutionsOf(tenant, column.id);

    return institutions.length > 0 ? squareFor(`${tenant.id}-${column.id ?? 'other'}`, institutions, `${unitLabel(tenant.shortname)} · ${column.title}`) : undefined;
  }),
  figures: [
    String(tenantMeetings(tenant)),
    `${unrepresentedCount(tenant.institutions)} / ${tenant.institutions.length}`,
    `${tenant.duties_vacant} / ${tenant.duties_total}`,
    `${tenant.representatives.active_last_30_days} / ${tenant.representatives.total}`,
  ],
})));

/** Per column: units whose bodies of the type met, out of units that have one. */
const columnTotals = computed(() => props.columns.map((_, index) => {
  const cells = rows.value.map(row => row.cells[index]).filter((cell): cell is UnitSquareModel => cell !== undefined);

  return `${cells.filter(cell => cell.state === 'met').length}/${cells.length}`;
}));

const totalFigures = computed(() => [
  String(props.totals.meetings_count),
  `${unrepresentedCount(props.tenants.flatMap(tenant => tenant.institutions))} / ${props.tenants.reduce((sum, tenant) => sum + tenant.institutions.length, 0)}`,
  `${props.totals.duties_vacant} / ${props.totals.duties_total}`,
  `${props.totals.representatives.active_last_30_days} / ${props.totals.representatives.total}`,
]);

const layout = computed(() => ({
  width: figureX(figureKeys.length),
  height: header.value + (rows.value.length + 1) * CELL,
}));

defineExpose({ svg: svgRef });
</script>
