<template>
  <ChartPanel
    :title="$t('visak.statistics.panels.rhythm.title')"
    :icon="CalendarDays"
    :views
    :table
    :summary
    data-testid="rhythm-panel"
  >
    <template #default="{ view }">
      <template v-if="view === 'time'">
        <ul v-if="single" class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground">
          <li
            v-for="item in formats.filter((format) => format.value > 0)"
            :key="item.key"
            class="flex items-center gap-1.5"
          >
            <span
              class="size-2.5 rounded-full"
              :style="{ background: `var(--plot-${item.tone})` }"
              aria-hidden="true"
            />
            {{ item.label }}
          </li>
        </ul>
        <MeetingRhythm
          :rows="rhythm"
          :from="period.from"
          :to="period.to"
          :heat="single ? undefined : 'size'"
          :label="$t('visak.statistics.panels.rhythm.title')"
        />
        <ShowAllRows v-if="long" v-model="expanded" :total="rows.length" />
      </template>
      <HundredGrid
        v-else-if="view === 'format'"
        :parts="formats"
        :label="$t('visak.statistics.formats.title')"
      />
      <ul
        v-else
        class="flex flex-col gap-2.5"
        :aria-label="$t('visak.statistics.meetings_by_type')"
      >
        <li
          v-for="type in types"
          :key="type.key"
          class="grid grid-cols-[minmax(0,1fr)_2.5rem] items-center gap-x-3 gap-y-1 text-sm sm:grid-cols-[minmax(0,16rem)_minmax(0,1fr)_2.5rem]"
        >
          <span class="truncate" :title="type.label">{{ type.label }}</span>
          <span class="h-3 max-sm:order-last max-sm:col-span-2" aria-hidden="true"
            ><span
              class="block h-full rounded-xs"
              :style="{
                width: `${(type.count / types[0]!.count) * 100}%`,
                background: 'var(--plot-a)',
              }"
          /></span>
          <span class="text-right font-semibold tabular-nums">{{ type.count }}</span>
        </li>
      </ul>
    </template>
    <template #info>
      <p>
        {{
          $t(
            single
              ? 'visak.statistics.panels.rhythm.dot_note'
              : 'visak.statistics.panels.rhythm.heat_note',
          )
        }}
      </p>
    </template>
    <template v-if="recording.length > 0" #footer>
      <dl class="flex flex-wrap gap-x-6 gap-y-1">
        <div v-for="fact in recording" :key="fact.key" class="flex gap-1.5">
          <dt>{{ fact.label }}</dt>
          <dd class="font-semibold text-foreground tabular-nums">
            {{ fact.value }}
          </dd>
        </div>
      </dl>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { CalendarDays, CircleHelp, Laptop, Mail, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import HundredGrid from '@/Components/Statistics/charts/HundredGrid.vue';
import MeetingRhythm from '@/Components/Statistics/charts/MeetingRhythm.vue';

import ShowAllRows from './ShowAllRows.vue';
import { formatCounts, type StatisticsRow } from './statisticsViews';
import type {
  StatisticsMeetingRecord,
  StatisticsMeetings,
  StatisticsPeriod,
  StatisticsType,
} from './types';
import { useShownRows } from './useShownRows';

const props = defineProps<{
  rows: StatisticsRow[];
  records: StatisticsMeetingRecord[];
  types: StatisticsType[];
  single: boolean;
  period: StatisticsPeriod;
  /** Recording speed and activity requests, for the footer; it may arrive later than the chart. */
  statistics?: StatisticsMeetings;
}>();

const recording = computed(() => {
  const week = props.statistics?.timeliness.totals;
  const requests = props.statistics?.activity_requests.totals;

  return [
    ...(week?.total
      ? [
          {
            key: 'week',
            label: $t('visak.statistics.quality.within_week'),
            value: `${Math.round((week.within_week / week.total) * 100)}%`,
          },
        ]
      : []),
    ...(requests?.total
      ? [
          {
            key: 'requests',
            label: $t('visak.statistics.quality.requests'),
            value: `${requests.answered + requests.resolved} / ${requests.total}`,
          },
        ]
      : []),
  ];
});

const { shown, long, expanded } = useShownRows(toRef(props, 'rows'), toRef(props, 'single'));

const views = computed(() => [
  { id: 'time', label: $t('visak.statistics.panels.rhythm.time') },
  { id: 'format', label: $t('visak.statistics.panels.rhythm.format') },
  ...(types.value.length > 1
    ? [{ id: 'type', label: $t('visak.statistics.panels.rhythm.type') }]
    : []),
]);

const tones = { in_person: 'a', remote: 'b', email: 'e', unset: 'd' } as const;

const rhythm = computed(() =>
  shown.value.map((row) => ({
    key: row.key,
    label: row.label,
    size: row.institutions.length,
    meetings: [...row.meetings]
      .sort((a, b) => a.date.localeCompare(b.date))
      .map(({ date, format }) => ({
        date,
        tone: tones[format ?? 'unset'],
        note: $t(`visak.statistics.formats.${format ?? 'unset'}`),
      })),
  })),
);

const formats = computed(() => {
  const counts = formatCounts(props.records);

  return [
    {
      key: 'in_person',
      label: $t('visak.statistics.formats.in_person'),
      value: counts.in_person,
      tone: tones.in_person,
      icon: Users,
    },
    {
      key: 'remote',
      label: $t('visak.statistics.formats.remote'),
      value: counts.remote,
      tone: tones.remote,
      icon: Laptop,
    },
    {
      key: 'email',
      label: $t('visak.statistics.formats.email'),
      value: counts.email,
      tone: tones.email,
      icon: Mail,
    },
    ...(counts.unset > 0
      ? [
          {
            key: 'unset',
            label: $t('visak.statistics.formats.unset'),
            value: counts.unset,
            tone: tones.unset,
            icon: CircleHelp,
          },
        ]
      : []),
  ];
});

const types = computed(() => {
  const institutions = new Map(
    props.rows
      .flatMap((row) => row.institutions)
      .map((institution) => [institution.id, institution]),
  );
  const typeOf = (meeting: StatisticsMeetingRecord) =>
    institutions.get(meeting.institution_ids.find((id) => institutions.has(id)) ?? '')?.type_id ??
    null;

  return [
    ...props.types.map(({ id, title }) => ({ id, title })),
    { id: null, title: $t('visak.statistics.other_type') },
  ]
    .flatMap(({ id, title }) => {
      const count = props.records.filter((meeting) => typeOf(meeting) === id).length;

      return count > 0 ? [{ key: String(id ?? 'other'), label: title, count }] : [];
    })
    .sort((a, b) => b.count - a.count);
});

const table = computed(() => [
  [
    '',
    $t('visak.statistics.grid.meetings'),
    $t('visak.statistics.formats.in_person'),
    $t('visak.statistics.formats.remote'),
    $t('visak.statistics.formats.email'),
  ],
  ...props.rows.map((row) => {
    const counts = formatCounts(row.meetings);

    return [row.label, row.meetings.length, counts.in_person, counts.remote, counts.email];
  }),
]);

const summary = computed(() =>
  $t('visak.statistics.panels.rhythm.summary', { total: String(props.records.length) }),
);
</script>
