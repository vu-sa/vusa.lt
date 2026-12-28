<template>
  <div ref="containerRef" class="flex min-w-0 flex-col gap-3" data-slot="institution-unit-chart">
    <!-- Laid out for the measured width rather than scaled: scaled down, the figures in the squares stop being readable. -->
    <svg
      ref="svgRef"
      :width="layout.width"
      :height="layout.height"
      :viewBox="`0 0 ${layout.width} ${layout.height}`"
      class="block max-w-none"
      role="group"
      :aria-label="label"
    >
      <g
        v-for="row in layout.rows"
        :key="row.key"
        :transform="`translate(0, ${row.y})`"
        :data-row="row.key"
      >
        <rect
          v-if="hoveredRowKey === row.key"
          x="0"
          :y="-ROW_GAP / 2"
          :width="layout.width"
          :height="row.height + ROW_GAP"
          class="fill-secondary/50"
        />
        <line
          v-if="row.y > 0"
          :x1="0"
          :x2="layout.width"
          :y1="-ROW_GAP / 2"
          :y2="-ROW_GAP / 2"
          class="stroke-border"
        />
        <text
          :x="0"
          :y="SQUARE / 2"
          dominant-baseline="central"
          class="fill-foreground text-[13px] font-semibold"
        >
          {{ shorten(row.label) }}
        </text>
        <text
          :x="labelWidth - 10"
          :y="SQUARE / 2"
          dominant-baseline="central"
          text-anchor="end"
          class="fill-muted-foreground text-2xs tabular-nums"
        >
          {{ row.met }}/{{ row.total }}
        </text>
        <UnitSquare
          v-for="unit in row.units"
          :key="unit.institution.id"
          :square="unit.square"
          :x="unit.x"
          :y="unit.y"
          :size="SQUARE"
          :color-mode
          :active="hoveredUnitId === unit.institution.id"
          @hover="onUnitHover($event, row.key, unit.institution, unit.square)"
          @move="onUnitMove($event)"
          @focus="onUnitFocus($event, row.key, unit.institution, unit.square)"
          @leave="onUnitLeave"
          @select="onUnitSelect($event, row.label, unit.institution, unit.square)"
        />
      </g>
    </svg>

    <StatisticsTooltip
      :visible="tooltip.visible && !popover.open"
      :x="tooltip.x"
      :y="tooltip.y"
      :title="tooltip.title"
      :subtitle="tooltip.subtitle"
      :entries="tooltip.entries"
      :representatives="tooltip.representatives"
      :note="tooltip.note"
    />

    <UnitSquarePopover
      :open="popover.open"
      :x="popover.x"
      :y="popover.y"
      :title="popover.title"
      :subtitle="popover.subtitle"
      :institutions="popover.institutions"
      :color-mode
      @close="popover.open = false"
    />

    <!-- Every institution name is also reachable here as a direct link without needing to open each square. -->
    <details class="group text-sm" data-slot="unit-chart-names">
      <summary
        class="flex min-h-11 cursor-pointer items-center text-muted-foreground hover:text-foreground md:min-h-0"
      >
        {{ $t('visak.statistics.show_institutions') }}
      </summary>
      <div v-for="row in rows" :key="row.key" class="mt-3">
        <h4 class="text-xs font-semibold text-muted-foreground">
          {{ shorten(row.label) }}
        </h4>
        <ul class="mt-1 grid gap-x-6 gap-y-1 sm:grid-cols-2">
          <li
            v-for="institution in sortedByName(row.institutions)"
            :key="institution.id"
            class="flex items-baseline justify-between gap-3 border-b border-border py-1"
          >
            <Link
              :href="route('institutions.show', institution.id)"
              class="min-w-0 text-foreground underline-offset-4 hover:underline"
            >
              {{ institution.name }}
            </Link>
            <span class="flex shrink-0 items-baseline gap-3">
              <span
                v-if="institution.duties_total > 0"
                class="text-xs text-muted-foreground tabular-nums"
                data-slot="institution-coverage"
              >
                {{
                  $t('visak.statistics.coverage.count', {
                    filled: String(
                      filledDuties(institution.duties_total, institution.duties_vacant),
                    ),
                    total: String(institution.duties_total),
                  })
                }}
              </span>
              <span
                :class="[
                  'tabular-nums',
                  statusRoleParts[periodStates[institution.state].role].text,
                ]"
              >
                {{
                  institution.state === 'met'
                    ? institution.meetings_count
                    : $t(periodStates[institution.state].labelKey)
                }}
              </span>
            </span>
          </li>
        </ul>
      </div>
    </details>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useElementSize } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive, ref } from 'vue';

import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';
import { statusRoleParts } from '@/Constants/statuses';

import { activityStateOrder, periodStateOrder, periodStates } from './periodStates';
import {
  filledDuties,
  institutionSquare,
  isUnstaffed,
  squarePresentation,
  type UnitSquareModel,
} from './statisticsLayout';
import type { GridColorMode, InstitutionRep, StatisticsInstitution, TooltipEntry } from './types';
import UnitSquare from './UnitSquare.vue';
import UnitSquarePopover from './UnitSquarePopover.vue';

export interface UnitChartRow {
  key: string;
  label: string;
  institutions: StatisticsInstitution[];
}

/** One compact square per body, a row per unit: for types a unit has many of (SPK). */
const props = withDefaults(
  defineProps<{
    rows: UnitChartRow[];
    /** The chart's accessible name. */
    label: string;
    colorMode?: GridColorMode;
    labelWidth?: number;
  }>(),
  {
    labelWidth: 112,
    colorMode: 'period',
  },
);

const SQUARE = 22;
const GAP = 3;
const ROW_GAP = 8;
const LABEL_BLOCK = 24;
/** jsdom measures 0; also the narrowest phone column. */
const MIN_WIDTH = 300;

const containerRef = ref<HTMLElement | null>(null);
const svgRef = ref<SVGSVGElement | null>(null);
const { width: containerWidth } = useElementSize(containerRef);

const stateRank = (institution: StatisticsInstitution) =>
  periodStateOrder.indexOf(institution.state);
const activityRank = (institution: StatisticsInstitution) =>
  activityStateOrder.indexOf(institution.activity_status ?? 'no_activity');

/** The count sits at the column's right edge. */
function shorten(label: string): string {
  const room = Math.floor((props.labelWidth - 48) / 7);

  return label.length > room ? `${label.slice(0, room - 1).trimEnd()}…` : label;
}

const layout = computed(() => {
  const width = Math.max(MIN_WIDTH, Math.floor(containerWidth.value));
  const perLine = Math.max(1, Math.floor((width - props.labelWidth + GAP) / (SQUARE + GAP)));
  let y = 0;
  const rows = props.rows
    .filter((row) => row.institutions.length > 0)
    .map((row) => {
      const units = [...row.institutions]
        // Good states first in both modes; bodies nobody represents always close the row.
        .sort(
          (a, b) =>
            Number(isUnstaffed(a)) - Number(isUnstaffed(b)) ||
            (props.colorMode === 'status'
              ? activityRank(a) - activityRank(b)
              : stateRank(a) - stateRank(b)) ||
            b.meetings_count - a.meetings_count,
        )
        .map((institution, index) => ({
          institution,
          square: institutionSquare(institution),
          x: props.labelWidth + (index % perLine) * (SQUARE + GAP),
          y: Math.floor(index / perLine) * (SQUARE + GAP),
        }));
      const height = Math.max(
        LABEL_BLOCK,
        Math.ceil(units.length / perLine) * (SQUARE + GAP) - GAP,
      );
      const placed = {
        key: row.key,
        label: row.label,
        y,
        height,
        total: row.institutions.length,
        met: row.institutions.filter((institution) => institution.state === 'met').length,
        meetings: row.institutions.reduce(
          (sum, institution) => sum + institution.meetings_count,
          0,
        ),
        units,
      };
      y += height + ROW_GAP;

      return placed;
    });

  return { rows, width, height: Math.max(SQUARE, y - ROW_GAP) };
});

const sortedByName = (institutions: StatisticsInstitution[]) =>
  [...institutions].sort((a, b) => a.name.localeCompare(b.name, 'lt'));

const hoveredRowKey = ref<string | null>(null);
const hoveredUnitId = ref<string | null>(null);

const tooltip = reactive<{
  visible: boolean;
  x: number;
  y: number;
  title: string;
  subtitle?: string;
  entries: TooltipEntry[];
  representatives: InstitutionRep[];
  note?: string;
}>({ visible: false, x: 0, y: 0, title: '', entries: [], representatives: [] });

const popover = reactive<{
  open: boolean;
  x: number;
  y: number;
  title: string;
  subtitle?: string;
  institutions: StatisticsInstitution[];
}>({ open: false, x: 0, y: 0, title: '', institutions: [] });

function populateTooltip(
  institution: StatisticsInstitution,
  square: UnitSquareModel,
  x: number,
  y: number,
): void {
  const presentation = squarePresentation(square, props.colorMode);
  tooltip.title = institution.name;
  tooltip.subtitle = undefined;
  tooltip.entries = [
    {
      key: 'state',
      label: $t('visak.statistics.tooltip.status'),
      value: $t(presentation.labelKey),
      tone: presentation.role,
    },
    {
      key: 'meetings',
      label: $t('visak.statistics.grid.meetings'),
      value: institution.meetings_count,
    },
    ...(square.dutiesTotal > 0
      ? [
          {
            key: 'coverage',
            label: $t('visak.statistics.tooltip.coverage'),
            value: `${square.dutiesFilled} / ${square.dutiesTotal}`,
            tone:
              square.dutiesFilled === square.dutiesTotal
                ? ('success' as const)
                : ('attention' as const),
          },
        ]
      : []),
  ];
  tooltip.representatives = square.representatives;
  tooltip.note =
    square.unrepresented > 0
      ? $t('visak.statistics.vacancy.unstaffed')
      : $t('visak.statistics.tooltip.click_hint');
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onUnitHover(
  event: PointerEvent,
  rowKey: string,
  institution: StatisticsInstitution,
  square: UnitSquareModel,
): void {
  hoveredRowKey.value = rowKey;
  hoveredUnitId.value = institution.id;
  populateTooltip(institution, square, event.clientX, event.clientY);
}

function onUnitMove(event: PointerEvent): void {
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onUnitFocus(
  event: FocusEvent,
  rowKey: string,
  institution: StatisticsInstitution,
  square: UnitSquareModel,
): void {
  hoveredRowKey.value = rowKey;
  hoveredUnitId.value = institution.id;
  const rect = (event.currentTarget as SVGGElement | null)?.getBoundingClientRect();
  if (rect) {
    populateTooltip(institution, square, rect.left + rect.width / 2, rect.bottom);
  }
}

function onUnitLeave(): void {
  hoveredRowKey.value = null;
  hoveredUnitId.value = null;
  tooltip.visible = false;
}

function onUnitSelect(
  event: MouseEvent | KeyboardEvent,
  rowLabel: string,
  institution: StatisticsInstitution,
  square: UnitSquareModel,
): void {
  const target = event.currentTarget as SVGGElement | null;
  const rect = target?.getBoundingClientRect();
  const presentation = squarePresentation(square, props.colorMode);
  popover.title = `${rowLabel} · ${institution.name}`;
  popover.subtitle = `${$t(presentation.labelKey)} · ${$t('visak.statistics.meetings_short', { count: String(square.meetings) })}`;
  popover.institutions = [institution];
  popover.x = tooltip.visible
    ? tooltip.x
    : 'clientX' in event && event.clientX > 0
      ? event.clientX
      : rect
        ? rect.left + rect.width / 2
        : 160;
  popover.y = tooltip.visible
    ? tooltip.y
    : 'clientY' in event && event.clientY > 0
      ? event.clientY
      : rect
        ? rect.bottom
        : 160;
  tooltip.visible = false;
  popover.open = true;
}

defineExpose({ svg: svgRef });
</script>
