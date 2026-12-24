<template>
  <div class="relative size-full text-xs" :data-scene="scene">
    <Transition :enter-active-class="FADE" enter-from-class="opacity-0" :leave-active-class="FADE" leave-to-class="opacity-0">
      <div v-if="onTimeline" class="absolute inset-y-0 right-0" :style="{ left: `${labelWidth}px` }" aria-hidden="true">
        <span v-for="month in shownMonths" :key="month.at" class="absolute top-0 text-muted-foreground" :style="{ left: `${month.at * 100}%` }">{{ month.label }}</span>
        <span v-if="scene === 'timeline' && progress < 1" class="absolute bottom-0 w-px bg-foreground/60" :style="{ left: `${progress * 100}%`, top: `${HEAD - 4}px` }" />
      </div>
    </Transition>

    <template v-for="row in placed" :key="row.key">
      <p v-if="row.group" class="absolute left-0 max-w-full truncate font-semibold text-muted-foreground" :style="{ top: `${row.y - step * 0.86}px`, lineHeight: `${step * 0.8}px` }">
        {{ row.group }}
      </p>
      <div :class="['absolute inset-x-0 flex items-center border-b border-border/50 transition-opacity duration-500 motion-reduce:transition-none', followed && followed !== row.key ? 'opacity-35' : '']" :style="{ top: `${row.y}px`, height: `${step}px` }">
        <button
          type="button"
          :title="row.label"
          :aria-pressed="followed === row.key"
          :class="['shrink-0 truncate rounded-sm pr-2 text-left text-[13px] hover:underline', followed === row.key || !story.single ? 'font-semibold' : '']"
          :style="{ width: `${labelWidth}px`, height: `${step}px` }"
          @click="emit('follow', row.key)"
        >
          {{ row.label }}
        </button>

        <div class="relative h-full min-w-0 flex-1">
          <Transition :enter-active-class="FADE" enter-from-class="opacity-0" :leave-active-class="FADE" leave-to-class="opacity-0">
            <div v-if="scene === 'people'" key="people" :class="['absolute inset-0 flex flex-wrap content-center items-center', story.single ? 'gap-1' : 'gap-0.5']">
              <template v-if="story.single">
                <UserAvatar v-for="person in row.people.slice(0, room)" :key="person.id" :user="person" :size="avatar" v-on="mark(person.name, row.label)" />
                <span v-if="row.people.length > room" class="text-muted-foreground">+{{ row.people.length - room }}</span>
                <span v-for="seat in row.vacant" :key="seat" class="rounded-full border border-dashed border-muted-foreground" :style="square(avatar)" v-on="mark($t('visak.statistics.panels.seats.free'), row.label)" />
              </template>
              <template v-else>
                <span v-for="seat in row.seats" :key="seat" class="rounded-full border" :style="[box(mostSeats), seat <= row.seats - row.vacant ? soft : hollow]" />
              </template>
            </div>

            <div v-else-if="scene === 'heard'" key="heard" class="absolute inset-0 flex flex-wrap content-center items-center gap-[3px]">
              <template v-if="story.single">
                <component :is="heard(row.institutions[0]!).icon" class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span :class="row.meetings.length > 0 ? 'font-semibold' : 'text-muted-foreground'">{{ heard(row.institutions[0]!).text }}</span>
              </template>
              <template v-else>
                <span
                  v-for="institution in row.institutions"
                  :key="institution.id"
                  class="flex items-center justify-center rounded-[3px] border"
                  :style="[box(mostInstitutions), institution.state === 'met' ? soft : hollow, institution.state === 'declared_none' ? { borderStyle: 'solid' } : {}]"
                  v-on="mark(institution.name, heard(institution).text)"
                ><span v-if="institution.state === 'declared_none'" class="h-px w-1/2 bg-foreground" /></span>
              </template>
            </div>

            <div v-else-if="onTimeline" key="timeline" :class="['absolute inset-0 transition-opacity duration-500 motion-reduce:transition-none', scene === 'meeting' ? 'opacity-20' : '']">
              <span
                v-for="meeting in row.meetings"
                :key="meeting.key"
                class="absolute rounded-full border-2 transition-[scale,opacity,background-color] duration-300 motion-reduce:transition-none"
                :style="[dot(meeting), dotPaint(meeting)]"
                v-on="mark(meeting.institution, meetingNote(meeting))"
              />
            </div>

            <div v-else-if="scene === 'votes'" key="votes" class="absolute inset-0 flex flex-wrap content-center items-center gap-0.5">
              <svg
                v-for="(vote, index) in votesIn(row)"
                :key="index"
                viewBox="-7 -7 14 14"
                class="animate-in fade-in zoom-in-50 fill-mode-backwards duration-300 motion-reduce:animate-none"
                :style="{ ...box(mostVotes), animationDelay: `${300 + Math.min(index * 14, 700)}ms` }"
                v-on="mark(vote.institution, `${formatRecordDate(vote.date)} · ${$t(`visak.statistics.panels.votes.${vote.state}`)}`)"
              ><StateMark :state="vote.state" square :size="13" /></svg>
              <span v-if="votesIn(row).length === 0" class="text-muted-foreground">{{ $t('visak.statistics.term.votes.no_votes') }}</span>
            </div>
          </Transition>
        </div>
      </div>
    </template>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { CircleHelp, CircleMinus, Presentation } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import StateMark from '@/Components/Statistics/charts/StateMark.vue';
import { useMarkTooltip } from '@/Components/Statistics/charts/useMarkTooltip';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { formatRecordDate } from '@/Utils/dateTime';

import type { StatisticsInstitution } from '../types';
import { markStates } from '../statisticsViews';

import type { TermScene } from './termSteps';
import type { TermMeeting, TermRow, TermStoryData } from './termStory';

/** The names never move: each step only changes what stands beside them. */
const props = defineProps<{ story: TermStoryData; scene: TermScene; width: number; height: number; followed: string | null; progress: number; from: string; to: string }>();
const emit = defineEmits<{ follow: [key: string] }>();

const FADE = 'transition-opacity duration-500 motion-reduce:transition-none';
const HEAD = 22;
const DAY = 86_400_000;
const { formatMonthAbbr } = useDateFormatter();
const { tooltip, mark } = useMarkTooltip();

const onTimeline = computed(() => ['timeline', 'filled', 'meeting'].includes(props.scene));
const labelWidth = computed(() => (props.story.single ? Math.min(250, props.width * 0.4) : 56));
const track = computed(() => props.width - labelWidth.value);
const step = computed(() => Math.min(40, (props.height - HEAD) / (props.story.rows.length + props.story.rows.filter(row => row.group).length * 0.9)));
const avatar = computed(() => Math.max(12, Math.min(30, Math.floor(step.value - 4))));
const room = computed(() => Math.max(1, Math.floor(track.value / (avatar.value + 4)) - 2));

/** Where a day stands between the period's ends, 0 to 1. */
const share = (date: string) => (Date.parse(date.slice(0, 10)) - Date.parse(props.from)) / (Date.parse(props.to) - Date.parse(props.from) + DAY);
const months = computed(() => {
  const marks = [{ at: 0, label: formatMonthAbbr(props.from) }];
  const cursor = new Date(Date.parse(props.from));
  for (cursor.setUTCMonth(cursor.getUTCMonth() + 1, 1); cursor.getTime() <= Date.parse(props.to); cursor.setUTCMonth(cursor.getUTCMonth() + 1)) {
    const date = cursor.toISOString().slice(0, 10);
    marks.push({ at: share(date), label: formatMonthAbbr(date) });
  }

  return marks;
});
const shownMonths = computed(() => {
  const every = Math.ceil(months.value.length / Math.max(1, track.value / 48));

  return months.value.filter((month, index) => index % every === 0 && month.at < 0.95);
});

const placed = computed(() => {
  let y = HEAD;

  return props.story.rows.map((row) => {
    if (row.group) y += step.value * 0.9;
    const at = y;
    y += step.value;

    return { ...row, y: at };
  });
});

const square = (size: number) => ({ width: `${size}px`, height: `${size}px` });

/** The largest square at which `count` of them fit the row, on as many lines as it takes. */
function box(count: number) {
  let size = Math.min(22, step.value - 6);
  while (size > 4 && Math.ceil(count / Math.floor(track.value / (size + 3))) * (size + 3) > step.value - 2) size -= 0.5;

  return square(Math.max(4, size));
}

const ink = 'color-mix(in oklab, var(--foreground) 48%, var(--card))';
const soft = { background: ink, borderColor: ink };
const hollow = { background: 'transparent', borderColor: 'var(--muted-foreground)', borderStyle: 'dashed' };

const heard = ({ state, meetings_count }: StatisticsInstitution) => ({
  met: { icon: Presentation, text: $tChoice('visak.statistics.term.counted_meetings', meetings_count, { count: String(meetings_count) }) },
  declared_none: { icon: CircleMinus, text: $t('visak.statistics.states.declared_none') },
  no_info: { icon: CircleHelp, text: $t('visak.statistics.states.no_info') },
})[state];

function meetingNote(meeting: TermMeeting): string {
  return [
    formatRecordDate(meeting.date),
    $t(`visak.statistics.formats.${meeting.format ?? 'unset'}`),
    props.scene === 'filled' && meeting.filled !== null ? $t(meeting.filled ? 'charts.filled' : 'charts.not_filled') : null,
  ].filter(Boolean).join(' · ');
}

function dot(meeting: TermMeeting) {
  const size = Math.min(props.story.single ? 15 : 11, step.value * 0.55);
  const at = share(meeting.date);
  const shown = props.scene !== 'timeline' || at <= props.progress;

  return { ...square(size), left: `calc(${at * 100}% - ${size / 2}px)`, top: `calc(50% - ${size / 2}px)`, scale: shown ? 1 : 0, opacity: shown ? 1 : 0 };
}

const tones = { in_person: 'a', remote: 'b', email: 'e' } as const;

function dotPaint(meeting: TermMeeting) {
  const colour = meeting.format ? `var(--plot-${tones[meeting.format]})` : 'var(--muted-foreground)';

  return { borderColor: colour, background: props.scene === 'timeline' || meeting.filled !== false ? colour : 'var(--card)' };
}

const votesIn = (row: TermRow) => row.meetings
  .flatMap(meeting => meeting.votes.map(state => ({ state, date: meeting.date, institution: meeting.institution })))
  .sort((a, b) => markStates.indexOf(a.state) - markStates.indexOf(b.state));
const most = (count: (row: TermRow) => number) => Math.max(1, ...props.story.rows.map(count));
const mostSeats = computed(() => most(row => row.seats));
const mostInstitutions = computed(() => most(row => row.institutions.length));
const mostVotes = computed(() => most(row => votesIn(row).length));
</script>
