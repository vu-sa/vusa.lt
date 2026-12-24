<template>
  <section ref="root" class="lg:grid lg:grid-cols-[20rem_minmax(0,1fr)] lg:gap-10" :aria-label="$t('visak.statistics.term.tab')" :style="{ '--view': `${view}px` }" data-testid="term-story">
    <div ref="picture" class="sticky top-[var(--shell-chrome-height,0px)] z-10 -mx-4 h-[calc(var(--view)*0.6)] bg-background px-2 pt-2 sm:-mx-6 lg:order-2 lg:mx-0 lg:h-(--view) lg:px-0 lg:py-6">
      <div class="flex h-full flex-col u-panel p-3 sm:p-5">
        <div ref="stage" class="relative min-h-0 flex-1" :data-active="scene">
          <template v-if="width > 0">
            <Transition :enter-active-class="FADE" enter-from-class="opacity-0" :leave-active-class="FADE" leave-to-class="opacity-0">
              <TermRows v-if="scene !== 'compare'" class="absolute inset-0" :story :scene :width :height :followed :progress :from="period.from" :to="period.to" @follow="follow" />
            </Transition>
            <Transition
              enter-active-class="transition-[scale,opacity] duration-700 ease-out motion-reduce:transition-none"
              enter-from-class="scale-0 opacity-0"
              leave-active-class="transition-[scale,opacity] duration-300 motion-reduce:transition-none"
              leave-to-class="scale-50 opacity-0"
            >
              <div v-if="scene === 'meeting' && closeUp" class="pointer-events-none absolute inset-0 flex items-center justify-center overflow-y-auto" :style="{ transformOrigin: origin }">
                <TermMeeting :meeting="closeUp" :tenant-ids class="pointer-events-auto" />
              </div>
            </Transition>
            <Transition :enter-active-class="FADE" enter-from-class="opacity-0" :leave-active-class="FADE" leave-to-class="opacity-0">
              <div v-if="scene === 'compare'" class="absolute inset-x-0 top-0 -bottom-10 flex flex-col overflow-y-auto sm:-bottom-7">
                <RateProfile v-if="story.single" class="my-auto" :rates />
                <UnitLine v-else class="my-auto" :units="story.units" :average :label="$t('visak.statistics.panels.votes.title')" />
              </div>
            </Transition>
          </template>
        </div>
        <!-- Always the same height, so the picture never shifts between steps. -->
        <div class="flex h-10 items-end justify-between gap-4 text-xs text-muted-foreground sm:h-7">
          <ul class="flex flex-wrap gap-x-4 gap-y-0.5">
            <li v-for="item in legend" :key="item.label" class="flex items-center gap-1.5">
              <span :class="['size-2.5 border', item.round ? 'rounded-full' : 'rounded-[2px]']" :style="item.style" aria-hidden="true" /> {{ item.label }}
            </li>
          </ul>
        </div>
        <div class="relative">
          <nav class="flex justify-center max-sm:justify-start" :aria-label="$t('visak.statistics.term.steps')">
            <button v-for="(entry, index) in steps" :key="entry.scene" type="button" class="flex h-8 w-7 items-center justify-center pointer-coarse:h-11 pointer-coarse:w-10" :aria-label="entry.title" :aria-current="index === active ? 'step' : undefined" @click="goTo(index)">
              <span :class="['h-1.5 rounded-sm transition-all motion-reduce:transition-none', index === active ? 'w-5 bg-foreground' : 'w-1.5 bg-muted-foreground/50']" />
            </button>
          </nav>
          <span v-if="story.hidden > 0 && scene !== 'compare'" class="absolute right-0 bottom-2 text-xs text-muted-foreground">{{ $tChoice('visak.statistics.term.hidden', story.hidden, { count: String(story.hidden) }) }}</span>
        </div>
      </div>
    </div>

    <div class="lg:order-1">
      <article
        v-for="(entry, index) in steps"
        :key="entry.scene"
        ref="cards"
        :data-step="entry.scene"
        :class="[
          'scroll-mt-[calc(var(--shell-chrome-height,0px)+var(--view)*0.6)] lg:scroll-mt-[var(--shell-chrome-height,0px)]',
          entry.scene === 'timeline' ? 'min-h-[calc(var(--view)*1.7)]' : 'min-h-[calc(var(--view)*0.7)] lg:min-h-(--view)',
        ]"
      >
        <!-- The first words stand at the top, or they would open below the fold. -->
        <div :class="['sticky top-[calc(var(--shell-chrome-height,0px)+var(--view)*0.6)] py-6 lg:top-[var(--shell-chrome-height,0px)] lg:flex lg:min-h-(--view) lg:flex-col', index === 0 ? 'lg:pt-14' : 'lg:justify-center']">
          <h2 class="text-2xl leading-tight font-semibold tracking-tight">
            {{ entry.title }}
          </h2>
          <p class="mt-3 text-base text-muted-foreground">
            {{ entry.text }}
          </p>
          <p v-if="entry.scene === 'timeline'" class="mt-4 flex items-baseline gap-2" aria-hidden="true">
            <span class="text-3xl font-semibold tabular-nums">{{ soFar }}</span><span class="text-sm text-muted-foreground">{{ $t('visak.statistics.term.timeline.until', { date: formatRecordDate(playedTo) }) }}</span>
          </p>
          <p v-if="entry.caution" class="mt-4 border-l-2 border-foreground/40 pl-3 text-sm">
            {{ entry.caution }}
          </p>
          <p v-if="entry.follow" class="mt-4 text-sm" data-testid="term-follow">
            <span class="font-semibold">{{ followedRow?.label }}.</span> {{ entry.follow }}
          </p>
          <p v-else-if="index === 0" class="mt-4 text-sm">
            {{ $t(story.single ? 'visak.statistics.term.pick_institution' : 'visak.statistics.term.pick_unit') }}
          </p>
          <div v-if="index === steps.length - 1" class="mt-6 flex flex-wrap gap-2">
            <Button v-if="story.facts.unfilled > 0" as-child voice="sentence">
              <Link :href="fillHref" data-testid="term-fill">
                {{ $t('visak.statistics.term.fill', { count: String(story.facts.unfilled) }) }}
              </Link>
            </Button>
            <Button variant="outline" voice="sentence" @click="emit('close')">
              {{ $t('visak.statistics.term.to_numbers') }}
            </Button>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useElementSize, useEventListener, useMediaQuery, useResizeObserver } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, nextTick, onMounted, ref } from 'vue';

import RateProfile, { type Rate } from '@/Components/Statistics/charts/RateProfile.vue';
import UnitLine from '@/Components/Statistics/charts/UnitLine.vue';
import { Button } from '@/Components/ui/button';
import { useAtLeast } from '@/Composables/useAtLeast';
import { formatRecordDate } from '@/Utils/dateTime';

import type { StatisticsRow } from '../statisticsViews';
import type { StatisticsCoverage, StatisticsMeetingRecord, StatisticsPeriod } from '../types';

import TermMeeting from './TermMeeting.vue';
import TermRows from './TermRows.vue';
import { termSteps } from './termSteps';
import { buildTermStory, closeUpOf } from './termStory';

/** The term told step by step: who represents, what was heard, the meetings as they came, and how they ended. */
const props = defineProps<{
  name: string;
  rows: StatisticsRow[];
  records: StatisticsMeetingRecord[];
  coverage: StatisticsCoverage;
  single: boolean;
  period: StatisticsPeriod;
  rates: Rate[];
  average: number | null;
  tenantIds: number[];
  fillHref: string;
}>();

const emit = defineEmits<{ close: [] }>();

const FADE = 'transition-opacity duration-500 motion-reduce:transition-none';
const root = ref<HTMLElement>();
const picture = ref<HTMLElement>();
const stage = ref<HTMLElement>();
const cards = ref<HTMLElement[]>([]);
const active = ref(0);
const progress = ref(0);
const followed = ref<string | null>(null);
const { width, height } = useElementSize(stage);
const reducedMotion = useMediaQuery('(prefers-reduced-motion: reduce)');
const wide = useAtLeast('lg');

const story = computed(() => buildTermStory({
  rows: props.rows,
  records: props.records,
  coverage: props.coverage,
  single: props.single,
  limit: wide.value ? 14 : 9,
  names: { single: $t('visak.statistics.term.group_single'), other: $t('visak.statistics.other_type') },
}));

function follow(key: string): void {
  followed.value = followed.value === key ? null : key;
}
const followedRow = computed(() => story.value.rows.find(row => row.key === followed.value));
const closeUp = computed(() => closeUpOf(story.value.rows, followedRow.value));
const steps = computed(() => termSteps(story.value, props.name, followedRow.value, closeUp.value));
const scene = computed(() => (steps.value[active.value] ?? steps.value[0]!).scene);

const start = computed(() => Date.parse(props.period.from));
const length = computed(() => Date.parse(props.period.to) - start.value + 86_400_000);

/** The card grows out of about where its dot stands. */
const origin = computed(() => {
  const row = story.value.rows.findIndex(entry => entry.meetings.some(meeting => meeting.key === closeUp.value?.key));
  const labels = props.single ? 35 : 9;
  const at = closeUp.value ? (Date.parse(closeUp.value.date) - start.value) / length.value : 0;

  return `${labels + at * (100 - labels)}% ${((row + 1) / story.value.rows.length) * 100}%`;
});

const playedTo = computed(() => new Date(start.value + Math.min(progress.value, 1) * (length.value - 86_400_000)).toISOString().slice(0, 10));
const soFar = computed(() => props.records.filter(meeting => meeting.date.slice(0, 10) <= playedTo.value).length);

/** The part of the scroll area the chrome leaves free; the admin shell scrolls inside itself, a story in the window. */
const view = ref(600);
const chrome = ref(0);
const scroller = ref<HTMLElement>();

function measure(): void {
  const area = scroller.value;
  if (!area || !picture.value) {
    return;
  }
  // Read where the picture sticks: the shell gives its chrome height in px or rem.
  chrome.value = Number.parseFloat(getComputedStyle(picture.value).top) || 0;
  view.value = Math.max(420, area.clientHeight - chrome.value);
  void nextTick(read);
}

/** A card takes over at the reading line; the long one also plays the term as it passes. */
function read(): void {
  const inside = scroller.value !== document.documentElement;
  const top = (inside ? scroller.value?.getBoundingClientRect().top ?? 0 : 0) + chrome.value;
  const line = top + view.value * (wide.value ? 0.5 : 0.8);
  const index = cards.value.findIndex(card => card.getBoundingClientRect().bottom > line);
  if (index === -1) {
    return;
  }
  active.value = index;
  if (steps.value[index]?.scene !== 'timeline') {
    return;
  }
  const card = cards.value[index]!.getBoundingClientRect();
  progress.value = Math.min(1, Math.max(0, (line - card.top) / (card.height * 0.8)));
}

onMounted(() => {
  scroller.value = root.value?.closest<HTMLElement>('[data-slot="admin-scroll-area"]') ?? document.documentElement;
  measure();
});
useResizeObserver(scroller, measure);
// Scrolling doesn't bubble, so the shell's own area is heard on the way down.
useEventListener(document, 'scroll', read, { passive: true, capture: true });

const goTo = (index: number) => cards.value[index]?.scrollIntoView({ block: 'start', behavior: reducedMotion.value ? 'auto' : 'smooth' });

const solid = (colour: string) => ({ background: colour, borderColor: colour });
const dashed = { borderStyle: 'dashed', borderColor: 'var(--muted-foreground)' };
const ink = 'color-mix(in oklab, var(--foreground) 48%, var(--card))';
const legend = computed<Array<{ label: string; round?: boolean; style: Record<string, string> }>>(() => {
  const used = story.value.facts.formats;
  const formats = ([['in_person', 'a'], ['remote', 'b'], ['email', 'e']] as const).filter(([format]) => used[format])
    .map(([format, tone]) => ({ label: $t(`visak.statistics.formats.${format}`), round: true, style: solid(`var(--plot-${tone})`) }));
  const vacant = { label: $t('visak.statistics.panels.seats.free'), round: true, style: dashed };
  switch (scene.value) {
    case 'people': return props.single ? (story.value.facts.vacant > 0 ? [vacant] : []) : [{ label: $t('visak.statistics.seats.filled'), round: true, style: solid(ink) }, vacant];
    case 'heard': return props.single
      ? []
      : [
          { label: $t('visak.statistics.states.met'), style: solid(ink) },
          { label: $t('visak.statistics.states.declared_none'), style: { borderColor: 'var(--muted-foreground)' } },
          { label: $t('visak.statistics.states.no_info'), style: dashed },
        ];
    case 'timeline': return formats;
    case 'filled': return [...formats, { label: $t('visak.statistics.panels.rhythm.not_filled'), round: true, style: { borderColor: 'var(--plot-a)', borderWidth: '2px' } }];
    case 'votes': return (['good', 'mid', 'bad'] as const).map(state => ({ label: $t(`visak.statistics.panels.votes.${state}`), style: solid(`var(--plot-${state})`) }))
      .concat({ label: $t('visak.statistics.panels.votes.open'), style: dashed as never });
    default: return [];
  }
});
</script>
