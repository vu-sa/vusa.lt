<template>
  <ChartPanel :title="$t('visak.statistics.panels.rhythm.title')" :icon="CalendarDays" :views :table :summary data-testid="rhythm-panel">
    <template #default="{ view }">
      <template v-if="view === 'time'">
        <ul v-if="single" class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground">
          <li v-for="item in filledKey" :key="item.state" class="flex items-center gap-1.5">
            <span :class="['size-2.5 rounded-full border-2 border-foreground', item.state === 'good' ? 'bg-foreground' : 'bg-card']" aria-hidden="true" /> {{ item.label }}
          </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('visak.statistics.panels.rhythm.heat_note') }}
        </p>
        <MeetingRhythm :rows="rhythm" :from="period.from" :to="period.to" :heat="single ? undefined : 'size'" :label="$t('visak.statistics.panels.rhythm.title')" />
        <ShowAllRows v-if="long" v-model="expanded" :total="rows.length" />
      </template>
      <HundredGrid v-else-if="view === 'format'" :parts="formats" :label="$t('visak.statistics.formats.title')" />
      <template v-else>
        <StateKey :items="filledKey" />
        <StateClusters :groups="types" wide :label="$t('visak.statistics.meetings_by_type')" />
      </template>
    </template>
    <template v-if="statistics" #footer>
      <p v-if="statistics.timeliness.totals.total > 0">
        {{ $t('visak.statistics.quality.timeliness_summary', {
          within_week: String(statistics.timeliness.totals.within_week),
          total: String(statistics.timeliness.totals.total),
          pct: String(Math.round((statistics.timeliness.totals.within_week / statistics.timeliness.totals.total) * 100)),
        }) }}
      </p>
      <p v-if="statistics.activity_requests.totals.total > 0">
        {{ $t('visak.statistics.toggle.requests') }}
        {{ $t('visak.statistics.quality.requests_summary', {
          total: String(statistics.activity_requests.totals.total),
          answered: String(statistics.activity_requests.totals.answered),
          resolved: String(statistics.activity_requests.totals.resolved),
          expired: String(statistics.activity_requests.totals.expired),
        }) }}
      </p>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { CalendarDays, CircleHelp, Laptop, Mail, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import HundredGrid from '@/Components/Statistics/charts/HundredGrid.vue';
import MeetingRhythm from '@/Components/Statistics/charts/MeetingRhythm.vue';
import type { MarkState } from '@/Components/Statistics/charts/plotTones';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';
import StateKey from '@/Components/Statistics/charts/StateKey.vue';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import { formatRecordDate } from '@/Utils/dateTime';

import ShowAllRows from './ShowAllRows.vue';
import { formatCounts, type StatisticsRow } from './statisticsViews';
import type { StatisticsMeetingRecord, StatisticsMeetings, StatisticsPeriod, StatisticsType } from './types';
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

const { shown, long, expanded } = useShownRows(toRef(props, 'rows'), toRef(props, 'single'));
const filledCount = (meetings: StatisticsMeetingRecord[]) => meetings.filter(meeting => meeting.filled).length;

const views = computed(() => [
  { id: 'time', label: $t('visak.statistics.panels.rhythm.time') },
  { id: 'format', label: $t('visak.statistics.panels.rhythm.format') },
  ...(types.value.length > 1 ? [{ id: 'type', label: $t('visak.statistics.panels.rhythm.type') }] : []),
]);

const filledKey = computed(() => [
  { state: 'good' as const, label: $t('visak.statistics.panels.rhythm.filled') },
  { state: 'open' as const, label: $t('visak.statistics.panels.rhythm.not_filled') },
]);

const rhythm = computed(() => shown.value.map(row => ({ key: row.key, label: row.label, size: row.institutions.length, meetings: row.meetings.map(({ date, filled }) => ({ date, filled })) })));

const formats = computed(() => {
  const counts = formatCounts(props.records);

  return [
    { key: 'in_person', label: $t('visak.statistics.formats.in_person'), value: counts.in_person, tone: 'a' as const, icon: Users },
    { key: 'remote', label: $t('visak.statistics.formats.remote'), value: counts.remote, tone: 'b' as const, icon: Laptop },
    { key: 'email', label: $t('visak.statistics.formats.email'), value: counts.email, tone: 'e' as const, icon: Mail },
    ...(counts.unset > 0 ? [{ key: 'unset', label: $t('visak.statistics.formats.unset'), value: counts.unset, tone: 'd' as const, icon: CircleHelp }] : []),
  ];
});

const types = computed(() => {
  const institutions = new Map(props.rows.flatMap(row => row.institutions).map(institution => [institution.id, institution]));
  const typeOf = (meeting: StatisticsMeetingRecord) => institutions.get(meeting.institution_ids.find(id => institutions.has(id)) ?? '')?.type_id ?? null;

  return [...props.types.map(({ id, title }) => ({ id, title })), { id: null, title: $t('visak.statistics.other_type') }].flatMap(({ id, title }) => {
    const meetings = props.records.filter(meeting => typeOf(meeting) === id);
    if (meetings.length === 0) {
      return [];
    }

    return [{
      key: String(id ?? 'other'),
      label: title,
      figure: String(meetings.length),
      marks: [...meetings].sort((a, b) => Number(b.filled) - Number(a.filled)).map(meeting => ({
        state: (meeting.filled ? 'good' : 'open') as MarkState,
        title: institutions.get(meeting.institution_ids[0] ?? '')?.name ?? title,
        note: formatRecordDate(meeting.date) ?? undefined,
      })),
    }];
  });
});

const table = computed(() => [
  ['', $t('visak.statistics.grid.meetings'), $t('visak.statistics.panels.rhythm.filled'), $t('visak.statistics.formats.in_person'), $t('visak.statistics.formats.remote'), $t('visak.statistics.formats.email')],
  ...props.rows.map((row) => {
    const counts = formatCounts(row.meetings);

    return [row.label, row.meetings.length, filledCount(row.meetings), counts.in_person, counts.remote, counts.email];
  }),
]);

const summary = computed(() => $t('visak.statistics.panels.rhythm.summary', { total: String(props.records.length), filled: String(filledCount(props.records)) }));
</script>
