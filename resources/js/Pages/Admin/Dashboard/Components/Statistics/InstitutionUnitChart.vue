<template>
  <div class="flex flex-col gap-3" data-slot="institution-unit-chart">
    <svg
      ref="svgRef"
      :viewBox="`0 0 ${WIDTH} ${layout.height}`"
      class="block h-auto w-full max-w-2xl"
      role="img"
      :aria-label="label"
    >
      <g v-for="row in layout.rows" :key="row.type.id ?? 'other'" :transform="`translate(0, ${row.y})`" :data-type="row.type.id ?? 'other'">
        <text :x="0" :y="SQUARE / 2" dominant-baseline="central" class="fill-foreground text-[13px]">
          {{ row.type.title }}
        </text>
        <text :x="0" :y="SQUARE / 2 + 16" dominant-baseline="central" class="fill-muted-foreground text-[12px]">
          {{ $t('visak.statistics.meetings_short', { count: String(row.meetings) }) }}
        </text>
        <g
          v-for="unit in row.units"
          :key="unit.institution.id"
          :transform="`translate(${unit.x}, ${unit.y})`"
          :data-unit="unit.institution.id"
          :data-state="unit.institution.state"
        >
          <title>{{ unitTitle(unit.institution) }}</title>
          <rect
            :width="SQUARE"
            :height="SQUARE"
            rx="3"
            :stroke-width="isUnstaffed(unit.institution) ? 1.5 : 1"
            :stroke-dasharray="isUnstaffed(unit.institution) ? '3 2' : undefined"
            :class="periodStates[unit.institution.state].squareClass"
            :data-unstaffed="isUnstaffed(unit.institution) || undefined"
          />
          <path
            v-if="!isUnstaffed(unit.institution) && unit.institution.duties_vacant > 0"
            :d="`M ${SQUARE - 9} 0 H ${SQUARE - 3} Q ${SQUARE} 0 ${SQUARE} 3 V 9 Z`"
            class="fill-status-danger"
            data-vacancy-mark
          />
          <text
            v-if="unit.institution.state === 'met'"
            :x="SQUARE / 2"
            :y="SQUARE / 2"
            dominant-baseline="central"
            text-anchor="middle"
            :class="['text-[12px] font-semibold tabular-nums', periodStates[unit.institution.state].inkClass]"
          >
            {{ unit.institution.meetings_count }}
          </text>
        </g>
      </g>
      <g v-if="!hideLegend" :transform="`translate(0, ${layout.legendY})`" data-slot="unit-chart-legend">
        <g v-for="(state, index) in periodStateOrder" :key="state" :transform="`translate(${index * 160}, 0)`">
          <rect width="12" height="12" rx="2" stroke-width="1" :class="periodStates[state].squareClass" />
          <text x="18" y="6" dominant-baseline="central" class="fill-muted-foreground text-[12px]">
            {{ $t(periodStates[state].labelKey) }}
          </text>
        </g>
        <g transform="translate(0, 20)">
          <rect width="12" height="12" rx="2" stroke-width="1.5" stroke-dasharray="3 2" class="fill-transparent stroke-muted-foreground" />
          <text x="18" y="6" dominant-baseline="central" class="fill-muted-foreground text-[12px]">
            {{ $t('visak.statistics.vacancy.unstaffed') }}
          </text>
        </g>
        <g transform="translate(160, 20)">
          <path d="M 3 0 H 9 Q 12 0 12 3 V 9 Z" class="fill-status-danger" />
          <rect width="12" height="12" rx="2" stroke-width="1" class="fill-transparent stroke-muted-foreground" />
          <text x="18" y="6" dominant-baseline="central" class="fill-muted-foreground text-[12px]">
            {{ $t('visak.statistics.vacancy.some_vacant') }}
          </text>
        </g>
      </g>
    </svg>

    <!-- The squares' names live in an SVG title (hover only), so every name is also reachable here. -->
    <details class="group text-sm" data-slot="unit-chart-names">
      <summary class="flex min-h-11 cursor-pointer items-center text-muted-foreground hover:text-foreground pointer-coarse:min-h-11 md:min-h-0">
        {{ $t('visak.statistics.show_institutions') }}
      </summary>
      <ul class="mt-2 grid gap-x-6 gap-y-1 sm:grid-cols-2">
        <li v-for="institution in sortedInstitutions" :key="institution.id" class="flex items-baseline justify-between gap-3 border-b border-border py-1">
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
    </details>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { statusRoleParts } from '@/Constants/statuses';

import { periodStateOrder, periodStates } from './periodStates';
import type { StatisticsInstitution, StatisticsType } from './types';

/** One square per institution, grouped by type: shows a body's state and its meetings at once (SPK and single bodies alike). */
const props = defineProps<{
  types: StatisticsType[];
  institutions: StatisticsInstitution[];
  /** The chart's accessible name. */
  label: string;
  /** Where several charts share one legend on the page; a chart exported on its own keeps it. */
  hideLegend?: boolean;
}>();

const WIDTH = 560;
const LABEL_WIDTH = 190;
const SQUARE = 26;
const GAP = 4;
const ROW_GAP = 14;
const PER_LINE = Math.floor((WIDTH - LABEL_WIDTH + GAP) / (SQUARE + GAP));
const LABEL_BLOCK = 36;

const svgRef = ref<SVGSVGElement | null>(null);

const stateRank = (institution: StatisticsInstitution) => periodStateOrder.indexOf(institution.state);

const layout = computed(() => {
  let y = 0;
  // A body typed only with the student-rep root has no column; it still gets a square.
  const hasUntyped = props.institutions.some(institution => institution.type_id === null);
  const rowTypes: Array<{ id: number | null; title: string }> = hasUntyped
    ? [...props.types, { id: null, title: $t('visak.statistics.other_type') }]
    : props.types;
  const rows = rowTypes
    .map((type) => {
      const units = props.institutions
        .filter(institution => institution.type_id === type.id)
        .sort((a, b) => stateRank(a) - stateRank(b) || b.meetings_count - a.meetings_count);

      return { type, units };
    })
    .filter(row => row.units.length > 0)
    .map((row) => {
      const lines = Math.ceil(row.units.length / PER_LINE);
      const placed = {
        type: row.type,
        y,
        meetings: row.units.reduce((sum, institution) => sum + institution.meetings_count, 0),
        units: row.units.map((institution, index) => ({
          institution,
          x: LABEL_WIDTH + (index % PER_LINE) * (SQUARE + GAP),
          y: Math.floor(index / PER_LINE) * (SQUARE + GAP),
        })),
      };
      y += Math.max(LABEL_BLOCK, lines * (SQUARE + GAP) - GAP) + ROW_GAP;

      return placed;
    });

  return { rows, legendY: y + 4, height: !props.hideLegend ? y + 40 : Math.max(y - ROW_GAP, SQUARE) };
});

/** No one holds any of its duties: the body is unrepresented, whatever its meeting state. */
function isUnstaffed(institution: StatisticsInstitution): boolean {
  return institution.duties_total > 0 && institution.duties_vacant === institution.duties_total;
}

function unitTitle(institution: StatisticsInstitution): string {
  const parts = [institution.name, $t(periodStates[institution.state].labelKey), String(institution.meetings_count)];
  if (institution.duties_vacant > 0) {
    parts.push($t('visak.statistics.vacancy.count', { vacant: String(institution.duties_vacant), total: String(institution.duties_total) }));
  }

  return parts.join(' · ');
}

const sortedInstitutions = computed(() => [...props.institutions].sort((a, b) => a.name.localeCompare(b.name, 'lt')));

defineExpose({ svg: svgRef });
</script>
