<template>
  <div class="relative w-full text-xs" :style="{ height: `${full}px` }" :data-scene="scene">
    <div
      :class="['absolute inset-y-0 right-0', FADE, scene === 'compare' ? 'opacity-0' : '']"
      :style="{ left: `${labelWidth}px` }"
      aria-hidden="true"
    >
      <span
        v-for="month in shownMonths"
        :key="month.at"
        class="absolute top-0 text-muted-foreground"
        :style="{ left: `${month.at * 100}%` }"
        >{{ month.label }}</span
      >
      <span
        v-if="scene === 'start' && progress < 1"
        class="absolute w-px bg-foreground/60"
        :style="{ left: `${progress * 100}%`, top: `${HEAD - 4}px`, height: `${rowsHeight + 4}px` }"
      />
    </div>

    <template v-for="row in placed" :key="row.key">
      <p
        v-if="row.group"
        class="absolute left-0 max-w-full truncate font-semibold text-muted-foreground"
        :style="{ top: `${row.y - step * 0.86}px`, lineHeight: `${step * 0.8}px` }"
      >
        {{ row.group }}
      </p>
      <div
        :class="[
          'absolute inset-x-0 flex items-center border-b border-border/50',
          FADE,
          followed && followed !== row.key ? 'opacity-35' : '',
        ]"
        :style="{ top: `${row.y}px`, height: `${step}px` }"
      >
        <button
          type="button"
          :title="row.label"
          :aria-pressed="followed === row.key"
          :class="[
            'shrink-0 truncate rounded-sm pr-2 text-left text-[13px] hover:underline',
            followed === row.key || !story.single ? 'font-semibold' : '',
          ]"
          :style="{ width: `${labelWidth}px`, height: `${step}px` }"
          @click="emit('follow', row.key)"
        >
          {{ row.label }}
        </button>

        <div class="relative h-full min-w-0 flex-1">
          <div :class="['absolute inset-0', FADE, layerOpacity]">
            <!-- Out of the tab order: the open meeting's arrows step through the same ones. -->
            <button
              v-for="meeting in row.meetings"
              :key="meeting.key"
              type="button"
              tabindex="-1"
              :disabled="!pickable(meeting)"
              :aria-label="`${meeting.institution}, ${meetingNote(meeting)}`"
              :class="[
                'absolute rounded-full transition-[scale,opacity] duration-300 enabled:cursor-pointer enabled:hover:scale-125 motion-reduce:transition-none',
                picked === meeting.key && scene === 'ended'
                  ? 'outline-2 outline-offset-1 outline-foreground'
                  : '',
              ]"
              :data-meeting="meeting.key"
              :data-ending="meeting.ending"
              :style="dot(meeting)"
              v-on="mark(meeting.institution, meetingNote(meeting))"
              @click="emit('pick', meeting.key)"
            >
              <svg
                viewBox="-7 -7 14 14"
                class="block size-full overflow-visible"
                aria-hidden="true"
              >
                <StateMark
                  v-if="judged && meeting.ending !== 'none'"
                  :state="meeting.ending"
                  :size="13"
                />
                <circle
                  v-else
                  :r="judged ? 3.5 : 6.5"
                  :class="judged ? 'fill-muted-foreground/60' : 'fill-(--plot-a)'"
                />
              </svg>
            </button>
          </div>

          <Transition
            :enter-active-class="FADE"
            enter-from-class="opacity-0"
            :leave-active-class="FADE"
            leave-to-class="opacity-0"
          >
            <div
              v-if="scene === 'silent'"
              key="silent"
              class="pointer-events-none absolute inset-0 flex items-center justify-end gap-2"
            >
              <template v-if="story.single">
                <span
                  v-if="row.institutions[0]!.state !== 'met'"
                  :class="[
                    'flex items-center gap-1.5 rounded-sm bg-card px-1.5',
                    silentIn(row) > 0 ? 'font-semibold text-foreground' : 'text-muted-foreground',
                  ]"
                >
                  <component
                    :is="silentIn(row) > 0 ? CircleHelp : CircleMinus"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                  />
                  {{
                    $t(
                      silentIn(row) > 0
                        ? 'visak.statistics.term.silent.row_one'
                        : 'visak.statistics.states.declared_none',
                    )
                  }}
                </span>
              </template>
              <span
                v-else-if="silentIn(row) > 0"
                class="flex items-center gap-2 rounded-sm bg-card pl-2 tabular-nums"
              >
                <span class="font-semibold"
                  >{{ silentIn(row) }} / {{ row.institutions.length }}</span
                >
                <span class="flex h-2 w-14 overflow-hidden rounded-xs bg-muted sm:w-24"
                  ><span
                    class="bg-status-attention"
                    :style="{ width: `${(silentIn(row) / row.institutions.length) * 100}%` }"
                /></span>
              </span>
            </div>

            <div
              v-else-if="scene === 'compare'"
              key="compare"
              class="absolute inset-0 flex items-center gap-1"
              :style="{ paddingRight: `${VALUE}px` }"
            >
              <span v-if="rateOf(row) === undefined" class="text-muted-foreground">{{
                $t('visak.statistics.term.compare.few')
              }}</span>
              <template v-else>
                <span
                  class="animate-in rounded-xs bg-(--plot-good) duration-700 fill-mode-backwards fade-in slide-in-from-left-4 motion-reduce:animate-none"
                  :style="{ width: `${rateOf(row)}%`, height: `${step * 0.5}px` }"
                />
                <span class="relative z-1 -mr-10 shrink-0 bg-card px-1 font-semibold tabular-nums"
                  >{{ rateOf(row) }}%</span
                >
              </template>
            </div>
          </Transition>
        </div>
      </div>
    </template>

    <div
      v-if="scene === 'compare' && average !== null"
      class="pointer-events-none absolute border-l-2 border-dashed border-foreground/60"
      :style="{
        left: `${labelWidth + (track - VALUE) * (average / 100)}px`,
        top: `${HEAD - 6}px`,
        height: `${rowsHeight + 6}px`,
      }"
      data-testid="term-average"
    >
      <span class="absolute right-1 bottom-full whitespace-nowrap text-muted-foreground">{{
        $t('charts.average_value', { value: String(average) })
      }}</span>
    </div>
    <StatisticsTooltip v-if="!picked" v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { CircleHelp, CircleMinus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import StateMark from '@/Components/Statistics/charts/StateMark.vue';
import { useMarkTooltip } from '@/Components/Statistics/charts/useMarkTooltip';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { formatRecordDate } from '@/Utils/dateTime';

import type { TermScene } from './termSteps';
import type { TermMeeting, TermRow, TermStoryData } from './termStory';

/** A dot is a meeting and a row is a unit or institution, in every step; the rows never move. */
const props = defineProps<{
  story: TermStoryData;
  scene: TermScene;
  width: number;
  height: number;
  followed: string | null;
  /** The key of the meeting that is open beside the picture. */
  picked: string | null;
  average: number | null;
  progress: number;
  from: string;
  to: string;
}>();
const emit = defineEmits<{ follow: [key: string]; pick: [key: string] }>();

const FADE = 'transition-opacity duration-500 motion-reduce:transition-none';
const HEAD = 22;
/** Room after the longest bar for its figure. */
const VALUE = 44;
const DAY = 86_400_000;
const { formatMonthAbbr } = useDateFormatter();
const { tooltip, mark } = useMarkTooltip();

/** From „Kuo baigėsi“ on a dot shows how the meeting ended; before that only that it took place. */
const judged = computed(() => props.scene === 'ended' || props.scene === 'next');
const layerOpacity = computed(
  () =>
    (
      { silent: 'opacity-25 dark:opacity-50', compare: 'pointer-events-none opacity-0' } as Partial<
        Record<TermScene, string>
      >
    )[props.scene] ?? '',
);

const labelWidth = computed(() => (props.story.single ? Math.min(250, props.width * 0.4) : 56));
const track = computed(() => props.width - labelWidth.value);
const lines = computed(
  () => props.story.rows.length + props.story.rows.filter((row) => row.group).length * 0.9,
);
/** Below this rows would touch, so a long list scrolls instead. */
const step = computed(() => Math.min(40, Math.max(18, (props.height - HEAD) / lines.value)));
const rowsHeight = computed(() => step.value * lines.value);
const full = computed(() => Math.max(props.height, HEAD + rowsHeight.value));

/** Where a day stands between the period's ends, 0 to 1. */
const share = (date: string) =>
  (Date.parse(date.slice(0, 10)) - Date.parse(props.from)) /
  (Date.parse(props.to) - Date.parse(props.from) + DAY);
const months = computed(() => {
  const marks = [{ at: 0, label: formatMonthAbbr(props.from) }];
  const cursor = new Date(Date.parse(props.from));
  for (
    cursor.setUTCMonth(cursor.getUTCMonth() + 1, 1);
    cursor.getTime() <= Date.parse(props.to);
    cursor.setUTCMonth(cursor.getUTCMonth() + 1)
  ) {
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

const silentIn = (row: TermRow) =>
  row.institutions.filter((institution) => institution.state === 'no_info').length;
const rates = computed(() => new Map(props.story.units.map((unit) => [unit.key, unit.value])));
const rateOf = (row: TermRow) => rates.value.get(row.key);
const pickable = (meeting: TermMeeting) => props.scene === 'ended' && meeting.id !== null;

function meetingNote(meeting: TermMeeting): string {
  return [
    formatRecordDate(meeting.date),
    $t(`visak.statistics.formats.${meeting.format ?? 'unset'}`),
    judged.value ? $t(`visak.statistics.term.endings.${meeting.ending}`) : null,
  ]
    .filter(Boolean)
    .join(' · ');
}

function dot(meeting: TermMeeting) {
  const size = Math.min(props.story.single ? 16 : 12, step.value * 0.6);
  const at = share(meeting.date);
  const shown = props.scene !== 'start' || at <= props.progress;
  const faded = props.scene === 'next' && meeting.ending !== 'open';

  return {
    width: `${size}px`,
    height: `${size}px`,
    left: `calc(${at * 100}% - ${size / 2}px)`,
    top: `calc(50% - ${size / 2}px)`,
    scale: shown ? undefined : 0,
    opacity: !shown ? 0 : faded ? 0.15 : 1,
  };
}
</script>
