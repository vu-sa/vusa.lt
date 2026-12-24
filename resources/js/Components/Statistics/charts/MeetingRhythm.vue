<template>
  <div ref="root" class="min-w-0">
    <svg :width :height="top + rows.length * ROW + 4" class="block" role="img" :aria-label="label">
      <text v-for="month in shownMonths" :key="month.label" :x="x(month.week)" y="12" class="fill-muted-foreground text-[11px]">{{ month.label }}</text>
      <g v-for="(row, index) in rows" :key="row.key" :transform="`translate(0, ${top + index * ROW})`">
        <line :x1="0" :x2="width" :y1="ROW" :y2="ROW" class="stroke-border/60" />
        <text x="0" :y="ROW / 2" dominant-baseline="central" class="fill-foreground text-[12px]">{{ shorten(row.label) }}</text>
        <template v-if="heat">
          <rect
            v-for="week in weeks"
            :key="week"
            :x="x(week - 1) + 1"
            y="3"
            :width="step - 2"
            :height="ROW - 6"
            rx="2"
            :style="{ fill: heatFill(strength(row, week - 1)) }"
            v-on="mark(row.label, weekNote(row, week - 1))"
          />
        </template>
        <template v-else>
          <line v-if="row.meetings.length > 1" :x1="dayX(row.meetings[0]!)" :x2="dayX(row.meetings.at(-1)!)" :y1="ROW / 2" :y2="ROW / 2" class="stroke-muted-foreground/50" />
          <text v-if="row.meetings.length === 0" :x="labelWidth" :y="ROW / 2" dominant-baseline="central" class="fill-muted-foreground text-[11px]">{{ $t('charts.no_meetings') }}</text>
          <g v-for="(meeting, at) in row.meetings" :key="at" v-on="mark(row.label, meetingNote(meeting))">
            <circle v-if="meeting.filled !== false" :cx="dayX(meeting)" :cy="ROW / 2" r="5" stroke-width="1.5" style="fill: var(--foreground); stroke: var(--foreground)" />
            <circle v-else :cx="dayX(meeting)" :cy="ROW / 2" r="5" stroke-width="1.75" style="fill: var(--card); stroke: var(--foreground)" />
          </g>
        </template>
        <text :x="width" :y="ROW / 2" text-anchor="end" dominant-baseline="central" class="fill-foreground text-[12px] font-semibold tabular-nums">{{ row.meetings.length }}</text>
      </g>
    </svg>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { useDateFormatter } from '@/Composables/useDateFormatter';

import StatisticsTooltip from '../StatisticsTooltip.vue';

import { useMarkTooltip } from './useMarkTooltip';

export interface RhythmMeeting { date: string; filled: boolean | null }
export interface RhythmRow { key: string; label: string; size: number; meetings: RhythmMeeting[] }

/** When meetings happened: a darker week had more of them (`heat`), or a dot each with the silence between them visible. */
const props = defineProps<{ rows: RhythmRow[]; from: string; to: string; heat?: 'size' | 'count'; label: string }>();

const ROW = 24;
const top = 22;
const DAY = 86400000;
const { formatMonthAbbr } = useDateFormatter();
const start = computed(() => Date.parse(props.from));
const dayOf = (date: string) => Math.round((Date.parse(date.slice(0, 10)) - start.value) / DAY);
const weeks = computed(() => Math.max(1, Math.ceil((dayOf(props.to) + 1) / 7)));
const weekStart = (week: number) => new Date(start.value + week * 7 * DAY).toISOString().slice(0, 10);

/** The period's first day, then the first of every month after it. */
const months = computed(() => {
  const marks = [{ week: 0, label: formatMonthAbbr(props.from) }];
  const cursor = new Date(start.value);
  for (cursor.setUTCMonth(cursor.getUTCMonth() + 1, 1); cursor.getTime() <= Date.parse(props.to); cursor.setUTCMonth(cursor.getUTCMonth() + 1)) {
    const date = cursor.toISOString().slice(0, 10);
    marks.push({ week: dayOf(date) / 7, label: formatMonthAbbr(date) });
  }

  return marks;
});
const root = ref<HTMLElement>();
const { width: measured } = useElementSize(root);
const width = computed(() => Math.max(240, measured.value));
const labelWidth = computed(() => (props.heat ? 60 : width.value < 560 ? 112 : width.value < 900 ? 230 : 330));
const step = computed(() => (width.value - labelWidth.value - 30) / weeks.value);
const x = (week: number) => labelWidth.value + week * step.value;
const shownMonths = computed(() => (step.value < 8 ? months.value.filter((_, index) => index % 2 === 0) : months.value));
const dayX = (meeting: RhythmMeeting) => x((dayOf(meeting.date) + 0.5) / 7);
const { tooltip, mark } = useMarkTooltip();

const weekNote = (row: RhythmRow, week: number) => $t('charts.week_note', { date: weekStart(week), meetings: String(countIn(row, week)), institutions: String(row.size) });
const meetingNote = (meeting: RhythmMeeting) => (meeting.filled === null ? meeting.date : `${meeting.date} · ${$t(meeting.filled ? 'charts.filled' : 'charts.not_filled')}`);
const countIn = (row: RhythmRow, week: number) => row.meetings.filter(meeting => Math.floor(dayOf(meeting.date) / 7) === week).length;
const strength = (row: RhythmRow, week: number) => (props.heat === 'size' ? countIn(row, week) / Math.max(1, row.size) : countIn(row, week));
const busiest = computed(() => Math.max(0.01, ...props.rows.flatMap(row => Array.from({ length: weeks.value }, (_, week) => strength(row, week)))));
const heatFill = (count: number) => (count === 0 ? 'color-mix(in oklab, var(--foreground) 5%, var(--card))' : `color-mix(in oklab, var(--foreground) ${Math.round(25 + (count / busiest.value) * 75)}%, var(--card))`);

function shorten(label: string): string {
  const room = Math.floor(labelWidth.value / 6.6);

  return label.length > room ? `${label.slice(0, room - 1).trimEnd()}…` : label;
}
</script>
