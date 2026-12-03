<template>
  <div ref="containerRef" class="flex min-w-0 flex-col gap-3" data-slot="institution-unit-chart">
    <!-- Laid out for the measured width rather than scaled: scaled down, the figures in the squares stop being readable. -->
    <svg
      ref="svgRef"
      :width="layout.width"
      :height="layout.height"
      :viewBox="`0 0 ${layout.width} ${layout.height}`"
      class="block max-w-none"
      role="img"
      :aria-label="label"
    >
      <g v-for="row in layout.rows" :key="row.key" :transform="`translate(0, ${row.y})`" :data-row="row.key">
        <line v-if="row.y > 0" :x1="0" :x2="layout.width" :y1="-ROW_GAP / 2" :y2="-ROW_GAP / 2" class="stroke-border" />
        <text :x="0" :y="SQUARE / 2" dominant-baseline="central" class="fill-foreground text-[13px] font-semibold">
          {{ row.label }}
        </text>
        <text :x="0" :y="SQUARE / 2 + 16" dominant-baseline="central" class="fill-muted-foreground text-[12px]">
          {{ $t('visak.statistics.meetings_short', { count: String(row.meetings) }) }}
        </text>
        <UnitSquare
          v-for="unit in row.units"
          :key="unit.institution.id"
          :square="institutionSquare(unit.institution)"
          :x="unit.x"
          :y="unit.y"
          :size="SQUARE"
        />
      </g>
    </svg>

    <!-- The squares' names live in an SVG title (hover only), so every name is also reachable here. -->
    <details class="group text-sm" data-slot="unit-chart-names">
      <summary class="flex min-h-11 cursor-pointer items-center text-muted-foreground hover:text-foreground md:min-h-0">
        {{ $t('visak.statistics.show_institutions') }}
      </summary>
      <div v-for="row in rows" :key="row.key" class="mt-3">
        <h4 class="text-xs font-semibold text-muted-foreground">
          {{ row.label }}
        </h4>
        <ul class="mt-1 grid gap-x-6 gap-y-1 sm:grid-cols-2">
          <li v-for="institution in sortedByName(row.institutions)" :key="institution.id" class="flex items-baseline justify-between gap-3 border-b border-border py-1">
            <span class="min-w-0">{{ institution.name }}</span>
            <span class="flex shrink-0 items-baseline gap-3">
              <span v-if="institution.duties_vacant > 0" class="text-xs text-status-danger" data-slot="institution-vacancies">
                {{ $t('visak.statistics.vacancy.count', { vacant: String(institution.duties_vacant), total: String(institution.duties_total) }) }}
              </span>
              <span :class="['tabular-nums', statusRoleParts[periodStates[institution.state].role].text]">
                {{ institution.state === 'met' ? institution.meetings_count : $t(periodStates[institution.state].labelKey) }}
              </span>
            </span>
          </li>
        </ul>
      </div>
    </details>
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { statusRoleParts } from '@/Constants/statuses';

import { periodStateOrder, periodStates } from './periodStates';
import { institutionSquare, isUnstaffed } from './statisticsLayout';
import type { StatisticsInstitution } from './types';
import UnitSquare from './UnitSquare.vue';

export interface UnitChartRow {
  key: string;
  label: string;
  institutions: StatisticsInstitution[];
}

/** One square per body, a row per unit: for types a unit has many of (SPK), where a grid cell can't hold them. */
const props = defineProps<{
  rows: UnitChartRow[];
  /** The chart's accessible name. */
  label: string;
}>();

const LABEL = 96;
const SQUARE = 30;
const GAP = 4;
const ROW_GAP = 16;
const LABEL_BLOCK = 36;
/** jsdom measures 0; also the narrowest phone column. */
const MIN_WIDTH = 300;

const containerRef = ref<HTMLElement | null>(null);
const svgRef = ref<SVGSVGElement | null>(null);
const { width: containerWidth } = useElementSize(containerRef);

const stateRank = (institution: StatisticsInstitution) => periodStateOrder.indexOf(institution.state);

const layout = computed(() => {
  const width = Math.max(MIN_WIDTH, Math.floor(containerWidth.value));
  const perLine = Math.max(1, Math.floor((width - LABEL + GAP) / (SQUARE + GAP)));
  let y = 0;
  const rows = props.rows
    .filter(row => row.institutions.length > 0)
    .map((row) => {
      const units = [...row.institutions]
        // Bodies nobody represents close the row, so the gap reads as one block.
        .sort((a, b) => Number(isUnstaffed(a)) - Number(isUnstaffed(b)) || stateRank(a) - stateRank(b) || b.meetings_count - a.meetings_count)
        .map((institution, index) => ({
          institution,
          x: LABEL + (index % perLine) * (SQUARE + GAP),
          y: Math.floor(index / perLine) * (SQUARE + GAP),
        }));
      const placed = {
        key: row.key,
        label: row.label,
        y,
        meetings: row.institutions.reduce((sum, institution) => sum + institution.meetings_count, 0),
        units,
      };
      y += Math.max(LABEL_BLOCK, Math.ceil(units.length / perLine) * (SQUARE + GAP) - GAP) + ROW_GAP;

      return placed;
    });

  return { rows, width, height: Math.max(SQUARE, y - ROW_GAP) };
});

const sortedByName = (institutions: StatisticsInstitution[]) => [...institutions].sort((a, b) => a.name.localeCompare(b.name, 'lt'));

defineExpose({ svg: svgRef });
</script>
