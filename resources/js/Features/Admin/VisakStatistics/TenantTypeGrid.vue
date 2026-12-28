<template>
  <!-- Drawn at native pixels and scrolled only when narrower than its columns: scaled down, figures stop being readable. -->
  <div
    ref="container"
    class="overflow-x-auto"
    data-slot="tenant-type-grid"
    :data-view-mode="viewMode"
    :data-color-mode="colorMode"
  >
    <svg
      ref="svgRef"
      :width="layout.width"
      :height="layout.height"
      :viewBox="`0 0 ${layout.width} ${layout.height}`"
      class="block max-w-none"
      role="group"
      :aria-label="label"
    >
      <!-- Crosshair column highlight behind rows -->
      <rect
        v-if="hoveredColumn !== null && columnLayouts[hoveredColumn]"
        :x="columnLayouts[hoveredColumn]!.x"
        :y="header"
        :width="columnLayouts[hoveredColumn]!.width"
        :height="rows.length * CELL"
        class="fill-secondary/60"
        data-slot="grid-column-highlight"
      />

      <!-- Vertical hairline separating single-body columns from multi-body summary columns (e.g. SPK) -->
      <line
        v-if="multiSeparatorX !== null"
        :x1="multiSeparatorX"
        :x2="multiSeparatorX"
        :y1="header - 6"
        :y2="header + (rows.length + 1) * CELL"
        class="stroke-border"
        stroke-dasharray="3 3"
        data-slot="grid-multi-separator"
      />

      <g data-slot="grid-header">
        <text
          v-for="(colLayout, index) in columnLayouts"
          :key="colLayout.column.id ?? 'other'"
          :transform="
            colLayout.hasShortName
              ? undefined
              : `rotate(-40, ${colLayout.x + Math.min(colLayout.width, CELL) / 2}, ${header - 8})`
          "
          :x="
            colLayout.hasShortName
              ? colLayout.isExpandedMulti
                ? colLayout.x + 4
                : colLayout.x + colLayout.width / 2
              : colLayout.x + Math.min(colLayout.width, CELL) / 2
          "
          :y="header - 8"
          :text-anchor="
            colLayout.hasShortName ? (colLayout.isExpandedMulti ? 'start' : 'middle') : 'start'
          "
          :class="[
            'text-[12px] transition-colors',
            hoveredColumn === index ? 'fill-foreground font-semibold' : 'fill-muted-foreground',
          ]"
          :data-column-heading="colLayout.column.id ?? 'other'"
        >
          {{ columnHeading(colLayout.column) }}
        </text>
        <text
          v-for="(heading, index) in figureHeadings"
          :key="heading"
          :x="figureX(index) + figureWidth(index) - 8"
          :y="header - 8"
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
        <rect
          v-if="hoveredRow === rowIndex"
          x="0"
          y="0"
          :width="layout.width"
          :height="CELL"
          class="fill-secondary/60"
          data-slot="grid-row-highlight"
        />
        <line :x1="0" :x2="layout.width" :y1="0" :y2="0" class="stroke-border" />
        <text
          :x="0"
          :y="CELL / 2"
          dominant-baseline="central"
          :class="[
            'text-[13px] font-semibold transition-opacity',
            hoveredRow !== null && hoveredRow !== rowIndex
              ? 'fill-muted-foreground'
              : 'fill-foreground',
          ]"
        >
          {{ unitLabel(row.tenant.shortname) }}
        </text>
        <template
          v-for="(cell, columnIndex) in row.cells"
          :key="columns[columnIndex]?.id ?? 'other'"
        >
          <template v-if="cell">
            <UnitSquare
              v-for="item in cell.items"
              :key="item.square.key"
              :square="item.square"
              :x="item.x"
              :y="item.y"
              :size="item.size"
              :color-mode
              :active="hoveredUnitKey === item.square.key"
              :dimmed="
                hoveredRow !== null &&
                hoveredColumn !== null &&
                hoveredRow !== rowIndex &&
                hoveredColumn !== columnIndex
              "
              @hover="onItemHover($event, rowIndex, columnIndex, cell, item)"
              @move="onItemMove($event)"
              @focus="onItemFocus($event, rowIndex, columnIndex, cell, item)"
              @leave="onItemLeave"
              @select="onItemSelect($event, cell, item)"
            />
          </template>
          <circle
            v-else
            :cx="
              columnLayouts[columnIndex]!.isExpandedMulti
                ? columnLayouts[columnIndex]!.x + 4 + SUB_SQUARE / 2
                : columnLayouts[columnIndex]!.x + columnLayouts[columnIndex]!.width / 2
            "
            :cy="CELL / 2"
            r="2"
            class="fill-border"
            data-missing
          />
        </template>

        <!-- Right-hand figures: Meetings (plain) + Coverage & Active (with inline meters) -->
        <g v-for="(metric, index) in row.metrics" :key="metric.key">
          <text
            :x="figureX(index) + figureWidth(index) - 8"
            :y="metric.ratio !== undefined ? CELL / 2 - 4 : CELL / 2"
            dominant-baseline="central"
            text-anchor="end"
            :class="[
              'tabular-nums',
              index === 0
                ? 'fill-foreground text-[13px] font-semibold'
                : 'fill-muted-foreground text-[12px]',
            ]"
            :data-figure="metric.key"
          >
            {{ metric.text }}
          </text>
          <g v-if="metric.ratio !== undefined" :data-meter="metric.key">
            <rect
              :x="figureX(index) + figureWidth(index) - 8 - METER_WIDTH"
              :y="CELL / 2 + 5"
              :width="METER_WIDTH"
              :height="METER_HEIGHT"
              rx="1.5"
              class="fill-secondary"
            />
            <rect
              v-if="metric.ratio > 0"
              :x="figureX(index) + figureWidth(index) - 8 - METER_WIDTH"
              :y="CELL / 2 + 5"
              :width="Math.max(3, Math.round(metric.ratio * METER_WIDTH))"
              :height="METER_HEIGHT"
              rx="1.5"
              class="fill-foreground/70"
            />
          </g>
        </g>
      </g>

      <g :transform="`translate(0, ${header + rows.length * CELL})`" data-slot="grid-totals">
        <line :x1="0" :x2="layout.width" :y1="0" :y2="0" class="stroke-foreground/40" />
        <text
          :x="0"
          :y="CELL / 2"
          dominant-baseline="central"
          class="fill-foreground text-[13px] font-semibold"
        >
          {{ $t('common.total') }}
        </text>
        <text
          v-for="(total, index) in columnTotals"
          :key="index"
          :x="
            columnLayouts[index]!.isExpandedMulti
              ? columnLayouts[index]!.x + 4
              : columnLayouts[index]!.x + columnLayouts[index]!.width / 2
          "
          :y="CELL / 2"
          dominant-baseline="central"
          :text-anchor="columnLayouts[index]!.isExpandedMulti ? 'start' : 'middle'"
          :class="[
            'text-2xs tabular-nums',
            hoveredColumn === index ? 'fill-foreground font-semibold' : 'fill-muted-foreground',
          ]"
          :data-column-total="columns[index]?.id ?? 'other'"
        >
          {{ total }}
        </text>
        <g v-for="(metric, index) in totalMetrics" :key="metric.key">
          <text
            :x="figureX(index) + figureWidth(index) - 8"
            :y="metric.ratio !== undefined ? CELL / 2 - 4 : CELL / 2"
            dominant-baseline="central"
            text-anchor="end"
            :class="[
              'tabular-nums',
              index === 0
                ? 'fill-foreground text-[13px] font-semibold'
                : 'fill-foreground text-[12px] font-medium',
            ]"
            :data-total-figure="metric.key"
          >
            {{ metric.text }}
          </text>
          <g v-if="metric.ratio !== undefined" :data-total-meter="metric.key">
            <rect
              :x="figureX(index) + figureWidth(index) - 8 - METER_WIDTH"
              :y="CELL / 2 + 5"
              :width="METER_WIDTH"
              :height="METER_HEIGHT"
              rx="1.5"
              class="fill-secondary"
            />
            <rect
              v-if="metric.ratio > 0"
              :x="figureX(index) + figureWidth(index) - 8 - METER_WIDTH"
              :y="CELL / 2 + 5"
              :width="Math.max(3, Math.round(metric.ratio * METER_WIDTH))"
              :height="METER_HEIGHT"
              rx="1.5"
              class="fill-foreground/70"
            />
          </g>
        </g>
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
      :jump-anchor="popover.jumpAnchor"
      :jump-label="popover.jumpLabel"
      @close="popover.open = false"
      @jump="onJumpMulti"
    />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive, ref } from 'vue';

import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';

import { activityStateOrder, periodStateOrder } from './periodStates';
import {
  columnHeading,
  filledDuties,
  institutionSquare,
  institutionsOf,
  isUnstaffed,
  squareFor,
  squarePresentation,
  tenantMeetings,
  type StatisticsColumn,
  type UnitSquareModel,
} from './statisticsLayout';
import type {
  GridColorMode,
  GridViewMode,
  InstitutionRep,
  StatisticsInstitution,
  StatisticsRepresentatives,
  StatisticsTenant,
  TooltipEntry,
} from './types';
import { unitLabel } from './unitLabel';
import UnitSquare from './UnitSquare.vue';
import UnitSquarePopover from './UnitSquarePopover.vue';

interface GridSquareItem {
  square: UnitSquareModel;
  institutions: StatisticsInstitution[];
  x: number;
  y: number;
  size: number;
}

interface GridCellEntry {
  summarySquare: UnitSquareModel;
  items: GridSquareItem[];
  institutions: StatisticsInstitution[];
  column: StatisticsColumn;
  tenant: StatisticsTenant;
}

interface ColumnLayout {
  column: StatisticsColumn;
  x: number;
  width: number;
  maxBodies: number;
  isExpandedMulti: boolean;
  hasShortName: boolean;
}

interface RowMetric {
  key: 'meetings' | 'coverage' | 'active';
  text: string;
  ratio?: number;
}

/** Units × types: compact squares (or 2-row micro-mosaics in expanded mode), with inline coverage meters. */
const props = withDefaults(
  defineProps<{
    columns: StatisticsColumn[];
    tenants: StatisticsTenant[];
    /** The payload's totals: a rep in two units is one person, so per-unit counts don't add up. */
    totals: {
      meetings_count: number;
      duties_total: number;
      duties_vacant: number;
      representatives: StatisticsRepresentatives;
    };
    /** The chart's accessible name. */
    label: string;
    viewMode?: GridViewMode;
    colorMode?: GridColorMode;
  }>(),
  {
    viewMode: 'summed',
    colorMode: 'period',
  },
);

const emit = defineEmits<{
  jumpMulti: [typeKey: string];
}>();

const LABEL = 84;
const CELL = 30;
const SQUARE = 24;
const SUB_SQUARE = 11;
const SUB_GAP = 2;
const MULTI_GAP = 14;
const MAX_SLACK = 56;
const METER_WIDTH = 64;
const METER_HEIGHT = 3.5;
const FIGURE_WIDTHS = [72, 92, 102] as const;

const firstMultiIndex = computed(() => {
  const index = props.columns.findIndex((column) => column.perBody);
  return index > 0 ? index : -1;
});

const container = ref<HTMLElement | null>(null);
const { width: containerWidth } = useElementSize(container);

function placeColumns(slack: number): ColumnLayout[] {
  let cursor = LABEL;
  return props.columns.map((column, index) => {
    if (firstMultiIndex.value > 0 && index === firstMultiIndex.value) {
      cursor += MULTI_GAP;
    }
    const maxBodies = Math.max(
      0,
      ...props.tenants.map((tenant) => institutionsOf(tenant, column.id).length),
    );
    const isExpandedMulti = props.viewMode === 'expanded' && maxBodies > 4;
    const hasShortName = Boolean(column.shortName);
    const labelWidth = hasShortName ? Math.ceil(columnHeading(column).length * 7.2) + 10 : CELL;
    const expandedWidth = isExpandedMulti
      ? Math.ceil(maxBodies / 2) * (SUB_SQUARE + SUB_GAP) - SUB_GAP + 8
      : CELL;
    const width = Math.max(CELL, labelWidth, expandedWidth) + slack;
    const placed: ColumnLayout = {
      column,
      x: cursor,
      width,
      maxBodies,
      isExpandedMulti,
      hasShortName,
    };
    cursor += width;

    return placed;
  });
}

const endOf = (columns: ColumnLayout[]) => {
  const last = columns[columns.length - 1];
  return last ? last.x + last.width + 10 : LABEL + 10;
};

/** Spare panel width is shared by every column, up to a point where a row stays easy to follow. */
const slack = computed(() => {
  const natural = endOf(placeColumns(0)) + FIGURE_WIDTHS.reduce((sum, width) => sum + width, 0);
  const share = Math.floor(
    (containerWidth.value - natural) / (props.columns.length + FIGURE_WIDTHS.length),
  );

  return Math.max(0, Math.min(MAX_SLACK, share));
});

const columnLayouts = computed(() => placeColumns(slack.value));

const multiSeparatorX = computed(() => {
  if (firstMultiIndex.value <= 0) {
    return null;
  }
  const target = columnLayouts.value[firstMultiIndex.value];
  return target ? target.x - MULTI_GAP / 2 : null;
});

const columnsEndX = computed(() => endOf(columnLayouts.value));

const figureWidth = (index: number) => (FIGURE_WIDTHS[index] ?? 96) + slack.value;
const figureX = (index: number) => {
  let x = columnsEndX.value;
  for (let i = 0; i < index; i++) {
    x += figureWidth(i);
  }
  return x;
};

/** Room for the longest rotated type header; shrinks when every column uses a horizontal short_name. */
const header = computed(() => {
  const longestRotated = Math.max(
    0,
    ...props.columns.filter((column) => !column.shortName).map((column) => column.title.length),
  );
  if (longestRotated === 0) {
    return 26;
  }

  return Math.min(
    136,
    Math.max(38, Math.ceil(longestRotated * 6.0 * Math.sin((Math.PI * 40) / 180)) + 22),
  );
});

const figureHeadings = computed(() => [
  $t('visak.statistics.grid.meetings'),
  $t('visak.statistics.grid.coverage'),
  $t('visak.statistics.grid.active'),
]);

const svgRef = ref<SVGSVGElement | null>(null);

function sortSubInstitutions(institutions: StatisticsInstitution[]): StatisticsInstitution[] {
  return [...institutions].sort((a, b) => {
    const aRank =
      props.colorMode === 'status'
        ? activityStateOrder.indexOf(a.activity_status ?? 'no_activity')
        : periodStateOrder.indexOf(a.state);
    const bRank =
      props.colorMode === 'status'
        ? activityStateOrder.indexOf(b.activity_status ?? 'no_activity')
        : periodStateOrder.indexOf(b.state);
    return (
      Number(isUnstaffed(a)) - Number(isUnstaffed(b)) ||
      aRank - bRank ||
      b.meetings_count - a.meetings_count
    );
  });
}

const ratioOf = (part: number, whole: number) =>
  whole > 0 ? Math.min(1, Math.max(0, part / whole)) : 0;

const rows = computed(() =>
  props.tenants.map((tenant) => {
    const filled = filledDuties(tenant.duties_total, tenant.duties_vacant);

    return {
      tenant,
      cells: columnLayouts.value.map((colLayout): GridCellEntry | undefined => {
        const { column } = colLayout;
        const institutions = institutionsOf(tenant, column.id);
        if (institutions.length === 0) {
          return undefined;
        }
        const cellMeetings =
          column.id === null
            ? undefined
            : tenant.cells.find((cell) => cell.type_id === column.id)?.meetings_count;
        const summarySquare = squareFor(
          `${tenant.id}-${column.id ?? 'other'}`,
          institutions,
          `${unitLabel(tenant.shortname)} · ${column.title}`,
          cellMeetings,
        );

        let items: GridSquareItem[];
        if (props.viewMode === 'expanded' && institutions.length > 1) {
          const ordered = sortSubInstitutions(institutions);
          const startX = colLayout.isExpandedMulti
            ? colLayout.x + 4
            : colLayout.x + Math.floor((colLayout.width - SQUARE) / 2);
          const startY = Math.floor((CELL - (SUB_SQUARE * 2 + SUB_GAP)) / 2);
          items = ordered.map((institution, idx) => ({
            square: institutionSquare(institution),
            institutions: [institution],
            x: startX + Math.floor(idx / 2) * (SUB_SQUARE + SUB_GAP),
            y: startY + (idx % 2) * (SUB_SQUARE + SUB_GAP),
            size: SUB_SQUARE,
          }));
        } else {
          const singleX = colLayout.isExpandedMulti
            ? colLayout.x + 4
            : colLayout.x + Math.floor((colLayout.width - SQUARE) / 2);
          items = [
            {
              square: summarySquare,
              institutions,
              x: singleX,
              y: Math.floor((CELL - SQUARE) / 2),
              size: SQUARE,
            },
          ];
        }

        return { summarySquare, items, institutions, column, tenant };
      }),
      metrics: [
        { key: 'meetings', text: String(tenantMeetings(tenant)) },
        {
          key: 'coverage',
          text: `${filled} / ${tenant.duties_total}`,
          ratio: ratioOf(filled, tenant.duties_total),
        },
        {
          key: 'active',
          text: `${tenant.representatives.active_last_30_days} / ${tenant.representatives.total}`,
          ratio: ratioOf(tenant.representatives.active_last_30_days, tenant.representatives.total),
        },
      ] satisfies RowMetric[],
    };
  }),
);

/** Per column: institutions that met (or are healthy/checked-in in status mode), out of all institutions of that type. */
const columnTotals = computed(() =>
  props.columns.map((column) => {
    const institutions = props.tenants.flatMap((tenant) => institutionsOf(tenant, column.id));
    const healthy =
      props.colorMode === 'status'
        ? institutions.filter(
            (inst) =>
              inst.activity_status === 'current' || inst.activity_status === 'recent_check_in',
          ).length
        : institutions.filter((inst) => inst.state === 'met').length;

    return `${healthy}/${institutions.length}`;
  }),
);

const totalMetrics = computed<RowMetric[]>(() => {
  const filled = filledDuties(props.totals.duties_total, props.totals.duties_vacant);

  return [
    { key: 'meetings', text: String(props.totals.meetings_count) },
    {
      key: 'coverage',
      text: `${filled} / ${props.totals.duties_total}`,
      ratio: ratioOf(filled, props.totals.duties_total),
    },
    {
      key: 'active',
      text: `${props.totals.representatives.active_last_30_days} / ${props.totals.representatives.total}`,
      ratio: ratioOf(
        props.totals.representatives.active_last_30_days,
        props.totals.representatives.total,
      ),
    },
  ];
});

const layout = computed(() => ({
  width: figureX(FIGURE_WIDTHS.length),
  height: header.value + (rows.value.length + 1) * CELL,
}));

// --- Crosshair, tooltip (with avatars) and in-place click-to-pin popover ---

const hoveredRow = ref<number | null>(null);
const hoveredColumn = ref<number | null>(null);
const hoveredUnitKey = ref<string | null>(null);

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
  jumpAnchor?: string;
  jumpLabel?: string;
  jumpTypeKey?: string;
}>({ open: false, x: 0, y: 0, title: '', institutions: [] });

function populateTooltip(cell: GridCellEntry, item: GridSquareItem, x: number, y: number): void {
  const { square, institutions } = item;
  const { tenant, column } = cell;
  const presentation = squarePresentation(square, props.colorMode);
  tooltip.title = `${unitLabel(tenant.shortname)} · ${column.title}`;
  tooltip.subtitle =
    institutions.length > 1
      ? $t('visak.statistics.square.bodies', { count: String(institutions.length) })
      : institutions[0]?.name;
  tooltip.entries = [
    {
      key: 'state',
      label: $t('visak.statistics.tooltip.status'),
      value: $t(presentation.labelKey),
      tone: presentation.role,
    },
    { key: 'meetings', label: $t('visak.statistics.grid.meetings'), value: square.meetings },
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
  tooltip.note = $t('visak.statistics.tooltip.click_hint');
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onItemHover(
  event: PointerEvent,
  rowIndex: number,
  colIndex: number,
  cell: GridCellEntry,
  item: GridSquareItem,
): void {
  hoveredRow.value = rowIndex;
  hoveredColumn.value = colIndex;
  hoveredUnitKey.value = item.square.key;
  populateTooltip(cell, item, event.clientX, event.clientY);
}

function onItemMove(event: PointerEvent): void {
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onItemFocus(
  event: FocusEvent,
  rowIndex: number,
  colIndex: number,
  cell: GridCellEntry,
  item: GridSquareItem,
): void {
  hoveredRow.value = rowIndex;
  hoveredColumn.value = colIndex;
  hoveredUnitKey.value = item.square.key;
  const rect = (event.currentTarget as SVGGElement | null)?.getBoundingClientRect();
  if (rect) {
    populateTooltip(cell, item, rect.left + rect.width / 2, rect.bottom);
  }
}

function onItemLeave(): void {
  hoveredRow.value = null;
  hoveredColumn.value = null;
  hoveredUnitKey.value = null;
  tooltip.visible = false;
}

function onItemSelect(
  event: MouseEvent | KeyboardEvent,
  cell: GridCellEntry,
  item: GridSquareItem,
): void {
  const target = event.currentTarget as SVGGElement | null;
  const rect = target?.getBoundingClientRect();
  const presentation = squarePresentation(item.square, props.colorMode);
  popover.title =
    item.institutions.length === 1
      ? `${unitLabel(cell.tenant.shortname)} · ${item.institutions[0]!.name}`
      : `${unitLabel(cell.tenant.shortname)} · ${cell.column.title}`;
  popover.subtitle = `${$t(presentation.labelKey)} · ${$t('visak.statistics.meetings_short', { count: String(item.square.meetings) })}`;
  popover.institutions = item.institutions;
  popover.jumpTypeKey =
    cell.column.perBody && item.institutions.length > 1
      ? String(cell.column.id ?? 'other')
      : undefined;
  popover.jumpAnchor = popover.jumpTypeKey
    ? `[data-multi-type="${popover.jumpTypeKey}"]`
    : undefined;
  popover.jumpLabel = popover.jumpAnchor
    ? $t('visak.statistics.popover.jump_to_type', { type: cell.column.title })
    : undefined;
  // Pin at the exact hover tooltip anchor so the card never jumps when clicked.
  const anchorX = tooltip.visible
    ? tooltip.x
    : 'clientX' in event && event.clientX > 0
      ? event.clientX
      : rect
        ? rect.left + rect.width / 2
        : 160;
  const anchorY = tooltip.visible
    ? tooltip.y
    : 'clientY' in event && event.clientY > 0
      ? event.clientY
      : rect
        ? rect.bottom
        : 160;
  popover.x = anchorX;
  popover.y = anchorY;
  tooltip.visible = false;
  popover.open = true;
}

function onJumpMulti(): void {
  if (popover.jumpTypeKey) {
    emit('jumpMulti', popover.jumpTypeKey);
  }
}

defineExpose({ svg: svgRef });
</script>
