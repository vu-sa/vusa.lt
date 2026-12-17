<template>
  <div class="flex flex-col gap-3" data-slot="traffic-trend">
    <ChartLegend v-if="!compact" :items="legendItems" />

    <OverviewChart :summary :placement="compact ? 'hidden' : summaryPlacement">
      <div
        ref="wrapper"
        :class="['relative w-full touch-pan-y', compact ? 'h-16' : 'h-56 border-t border-border sm:h-64']"
        data-slot="traffic-trend-plot"
      >
        <svg ref="svgRef" class="size-full" data-testid="traffic-trend-svg" aria-hidden="true" />
      </div>
    </OverviewChart>

    <StatisticsTooltip
      :visible="tooltip.visible"
      :x="tooltip.x"
      :y="tooltip.y"
      :title="tooltip.title"
      :entries="tooltip.entries"
    />
  </div>
</template>

<script setup lang="ts">
import { area, axisBottom, axisLeft, bisector, line, max, pointer, scaleLinear, scaleTime, select } from 'd3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

import OverviewChart from '@/Components/Overview/OverviewChart.vue';
import ChartLegend from '@/Components/Statistics/ChartLegend.vue';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';
import type { ChartLegendItem, TooltipEntry } from '@/Components/Statistics/types';
import type { AnalyticsSeriesPoint } from '@/Types/api.d';
import { formatDateWith } from '@/Utils/dateTime';

const props = withDefaults(defineProps<{
  series: AnalyticsSeriesPoint[];
  /** The chart's message in words (O17); shown under the plot unless `compact`. */
  summary: string;
  /** A sparkline: no axes, legend or visible summary, for an edit page's aside. */
  compact?: boolean;
  summaryPlacement?: 'bottom' | 'top' | 'hidden';
}>(), {
  summaryPlacement: 'bottom',
});

/** Views carry the brand; visitors are the quieter reference line. */
const VIEWS_SWATCH = 'border-brand bg-brand-fill/20';
const VISITORS_SWATCH = 'border-dashed border-muted-foreground bg-transparent';

const legendItems = computed<ChartLegendItem[]>(() => [
  { key: 'pageviews', label: $t('analytics.pageviews'), swatchClass: VIEWS_SWATCH },
  { key: 'visitors', label: $t('analytics.visitors'), swatchClass: VISITORS_SWATCH },
]);

// Umami returns 'YYYY-MM-DD HH:mm:ss'; ISO-ify so Date parsing is not implementation-defined.
const points = computed(() => props.series.map(point => ({ ...point, at: new Date(point.date.replace(' ', 'T')) })));

/** Long ranges come back per month (Umami has no week unit). */
const isMonthly = computed(() => {
  const [first, second] = points.value;

  return first !== undefined && second !== undefined && second.at.getTime() - first.at.getTime() > 20 * 86_400_000;
});

const wrapper = ref<HTMLDivElement | null>(null);
const svgRef = ref<SVGSVGElement | null>(null);
const tooltip = reactive<{ visible: boolean; x: number; y: number; title: string; entries: TooltipEntry[] }>({
  visible: false,
  x: 0,
  y: 0,
  title: '',
  entries: [],
});

function pointLabel(at: Date): string {
  return isMonthly.value
    ? formatDateWith(at, { year: 'numeric', month: 'long' })
    : formatDateWith(at, { weekday: 'short', month: 'long', day: 'numeric' });
}

// d3's time ticks snap to month starts, which leaves a phone-width 30-day chart one label.
function sampledDates(dates: Date[], wanted: number): Date[] {
  const count = Math.min(dates.length, Math.max(2, wanted));
  if (count < 2) return dates;

  return Array.from({ length: count }, (_, index) => dates[Math.round((index * (dates.length - 1)) / (count - 1))] as Date);
}

function render(): void {
  const svgElement = svgRef.value;
  const container = wrapper.value;
  const data = points.value;
  const first = data[0];
  const last = data[data.length - 1];

  if (!svgElement || !container || !first || !last) {
    return;
  }

  const width = container.clientWidth || 600;
  const height = container.clientHeight || (props.compact ? 64 : 240);
  const margin = props.compact
    ? { top: 4, right: 2, bottom: 4, left: 2 }
    : { top: 16, right: 12, bottom: 26, left: 40 };

  const svg = select(svgElement);
  svg.selectAll('*').remove();
  svg.attr('viewBox', `0 0 ${width} ${height}`);
  tooltip.visible = false;

  const x = scaleTime().domain([first.at, last.at]).range([margin.left, width - margin.right]);
  const y = scaleLinear()
    .domain([0, max(data, point => Math.max(point.pageviews, point.visitors)) || 1])
    .nice(4)
    .range([height - margin.bottom, margin.top]);

  if (!props.compact) {
    const grid = svg.append('g')
      .attr('transform', `translate(${margin.left},0)`)
      .call(axisLeft(y).ticks(4).tickSize(-(width - margin.left - margin.right)).tickFormat(value => `${Math.round(Number(value))}`));
    grid.select('.domain').remove();
    grid.selectAll('.tick line').attr('class', 'stroke-border/70');

    const xAxis = svg.append('g')
      .attr('transform', `translate(0,${height - margin.bottom})`)
      .call(axisBottom(x).tickValues(sampledDates(data.map(point => point.at), Math.floor(width / 110))).tickSizeOuter(0).tickFormat(value => pointLabelShort(value as Date)));
    xAxis.select('.domain').attr('class', 'stroke-border');
    xAxis.selectAll('.tick line').remove();
    // The end labels would overhang the plot and get clipped by the viewBox.
    xAxis.select('.tick:first-of-type text').attr('text-anchor', 'start');
    xAxis.select('.tick:last-of-type text').attr('text-anchor', 'end');

    svg.selectAll('.tick text').attr('class', 'fill-muted-foreground text-[11px] tabular-nums');
  }

  const viewsArea = area<(typeof data)[number]>()
    .x(point => x(point.at))
    .y0(y(0))
    .y1(point => y(point.pageviews));

  svg.append('path').datum(data).attr('class', 'fill-brand-fill/15').attr('d', viewsArea);
  svg.append('path').datum(data)
    .attr('class', 'fill-none stroke-brand-fill')
    .attr('stroke-width', props.compact ? 1.5 : 2)
    .attr('d', viewsArea.lineY1());

  if (!props.compact) {
    svg.append('path').datum(data)
      .attr('class', 'fill-none stroke-muted-foreground')
      .attr('stroke-width', 1.5)
      .attr('stroke-dasharray', '4 3')
      .attr('d', line<(typeof data)[number]>().x(point => x(point.at)).y(point => y(point.visitors)));
  }

  const guide = svg.append('line')
    .attr('class', 'stroke-foreground/40')
    .attr('y1', margin.top)
    .attr('y2', height - margin.bottom)
    .attr('visibility', 'hidden');
  const marker = svg.append('circle').attr('r', 3.5).attr('class', 'fill-brand-fill stroke-card').attr('stroke-width', 2).attr('visibility', 'hidden');

  const nearest = bisector<(typeof data)[number], Date>(point => point.at).center;

  // One handler for mouse, pen and touch: a tap shows the value, nothing is hover-only.
  svg.append('rect')
    .attr('x', margin.left)
    .attr('y', 0)
    .attr('width', Math.max(0, width - margin.left - margin.right))
    .attr('height', height)
    .attr('fill', 'transparent')
    .on('pointermove pointerdown', (event: PointerEvent) => {
      const [pointerX] = pointer(event, svgElement);
      const point = data[nearest(data, x.invert(pointerX))];

      if (!point) {
        return;
      }

      guide.attr('x1', x(point.at)).attr('x2', x(point.at)).attr('visibility', 'visible');
      marker.attr('cx', x(point.at)).attr('cy', y(point.pageviews)).attr('visibility', 'visible');

      tooltip.title = pointLabel(point.at);
      tooltip.entries = [
        { key: 'pageviews', label: $t('analytics.pageviews'), value: point.pageviews, swatchClass: VIEWS_SWATCH },
        { key: 'visitors', label: $t('analytics.visitors'), value: point.visitors, swatchClass: VISITORS_SWATCH },
      ];
      tooltip.x = event.clientX;
      tooltip.y = event.clientY;
      tooltip.visible = true;
    })
    .on('pointerleave', () => {
      guide.attr('visibility', 'hidden');
      marker.attr('visibility', 'hidden');
      tooltip.visible = false;
    });
}

function pointLabelShort(at: Date): string {
  return isMonthly.value
    ? formatDateWith(at, { month: 'short' })
    : formatDateWith(at, { month: 'short', day: 'numeric' });
}

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
  render();

  if (typeof ResizeObserver !== 'undefined' && wrapper.value) {
    resizeObserver = new ResizeObserver(() => render());
    resizeObserver.observe(wrapper.value);
  }
});

// Post-flush: the svg exists by the time new data draws, whatever rendered first.
watch(() => [props.series, props.compact], render, { flush: 'post', deep: true });

onBeforeUnmount(() => resizeObserver?.disconnect());

defineExpose({ render });
</script>
