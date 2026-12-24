<template>
  <section
    ref="root"
    class="[--top:calc(var(--shell-chrome-height,0px)+var(--page-band-height,0px))] lg:grid lg:grid-cols-[20rem_minmax(0,1fr)] lg:gap-10"
    :aria-label="$t('visak.statistics.tabs.term')"
    :style="{ '--view': `${view}px` }"
    data-testid="term-story"
  >
    <div ref="picture" class="sticky top-(--top) z-10 -mx-4 h-[calc(var(--view)*0.6)] bg-background px-2 pt-2 sm:-mx-6 lg:order-2 lg:mx-0 lg:h-(--view) lg:px-0 lg:py-4">
      <div class="@container/picture flex h-full flex-col u-panel p-3 sm:p-5">
        <!-- The profile has no rows to follow and needs the height on a phone. -->
        <div v-show="!showsProfile" class="mb-3 flex items-center justify-between gap-3">
          <label class="flex min-w-0 items-center gap-2 text-xs text-muted-foreground">
            {{ $t('visak.statistics.term.follow') }}
            <NativeSelect v-model="followedValue" size="sm" class="w-40 sm:w-56" :options="followOptions" data-testid="term-follow-select" />
          </label>
          <Button v-if="story.hidden > 0 || expanded" variant="ghost" size="sm" voice="sentence" :aria-expanded="expanded" data-testid="term-expand" @click="expanded = !expanded">
            {{ expanded ? $t('visak.statistics.panels.show_fewer') : $tChoice('visak.statistics.term.hidden', story.hidden, { count: String(story.hidden) }) }}
          </Button>
        </div>

        <div ref="stage" class="relative min-h-0 flex-1" :data-active="scene">
          <template v-if="width > 0">
            <div :class="['absolute inset-0 overflow-x-hidden overflow-y-auto', FADE, showsProfile ? 'pointer-events-none opacity-0' : '']" :inert="showsProfile">
              <TermRows
                :story
                :scene
                :width
                :height
                :followed
                :picked="open?.key ?? null"
                :average
                :progress="played"
                :from="period.from"
                :to="period.to"
                @follow="follow"
                @pick="key => picked = key"
              />
            </div>
            <Transition :enter-active-class="FADE" enter-from-class="opacity-0" :leave-active-class="FADE" leave-to-class="opacity-0">
              <div v-if="showsProfile" class="absolute inset-0 flex flex-col overflow-y-auto">
                <RateProfile class="my-auto" :rates />
              </div>
            </Transition>
          </template>
        </div>

        <!-- Always the same height, so the picture never shifts between steps. -->
        <ul v-show="!showsProfile" class="mt-1 flex h-14 shrink-0 flex-wrap content-end gap-x-3 gap-y-0.5 overflow-hidden text-xs text-muted-foreground sm:h-10 sm:gap-x-4">
          <li v-for="item in legend" :key="item.label" class="flex items-center gap-1.5">
            <svg width="12" height="12" viewBox="-7 -7 14 14" aria-hidden="true">
              <StateMark v-if="item.state" :state="item.state" :size="12" />
              <circle v-else :r="item.small ? 3.5 : 6" :class="item.small ? 'fill-muted-foreground/60' : 'fill-(--plot-a)'" />
            </svg>
            {{ item.label }}
          </li>
        </ul>

        <nav class="mt-2 flex items-center justify-between gap-2 border-t border-border pt-2" :aria-label="$t('visak.statistics.term.steps')">
          <Button variant="ghost" size="sm" voice="sentence" :disabled="active === 0" data-testid="term-back" @keydown="onArrow" @click="goTo(active - 1)">
            <ChevronLeft class="size-4" aria-hidden="true" /> {{ $t('visak.statistics.term.back') }}
          </Button>
          <ol class="hidden min-w-0 justify-center @3xl/picture:flex">
            <li v-for="(entry, index) in steps" :key="entry.scene">
              <button
                type="button"
                :aria-current="index === active ? 'step' : undefined"
                :class="['h-8 border-b-2 px-2 text-xs whitespace-nowrap pointer-coarse:h-11', index === active ? 'border-brand font-semibold text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground']"
                @click="goTo(index)"
                @keydown="onArrow"
              >
                {{ $t(`visak.statistics.term.names.${entry.scene}`) }}
              </button>
            </li>
          </ol>
          <p class="min-w-0 truncate text-xs text-muted-foreground tabular-nums @3xl/picture:hidden">
            {{ active + 1 }} / {{ steps.length }} · {{ $t(`visak.statistics.term.names.${scene}`) }}
          </p>
          <Button variant="ghost" size="sm" voice="sentence" :disabled="active === steps.length - 1" data-testid="term-forward" @keydown="onArrow" @click="goTo(active + 1)">
            {{ $t('visak.statistics.term.forward') }} <ChevronRight class="size-4" aria-hidden="true" />
          </Button>
        </nav>
      </div>
    </div>

    <div class="lg:order-1">
      <article
        v-for="(entry, index) in steps"
        :key="entry.scene"
        ref="cards"
        :data-step="entry.scene"
        :class="[
          'scroll-mt-[calc(var(--top)+var(--view)*0.6)] lg:scroll-mt-(--top)',
          index === 0 ? 'min-h-(--view) lg:min-h-[calc(var(--view)*1.35)]' : 'min-h-[calc(var(--view)*0.8)] lg:min-h-(--view)',
        ]"
      >
        <!-- The first words stand at the top, or they would open below the fold. -->
        <div :class="['sticky top-[calc(var(--top)+var(--view)*0.6)] py-6 lg:top-(--top) lg:flex lg:min-h-(--view) lg:flex-col', index === 0 ? 'lg:pt-10' : 'lg:justify-center']">
          <h2 class="text-2xl leading-tight font-semibold tracking-tight">
            {{ entry.title }}
          </h2>
          <p v-if="entry.scene === 'start'" class="mt-4 flex items-baseline gap-2" aria-hidden="true">
            <span class="text-5xl font-semibold tabular-nums">{{ soFar }}</span>
            <span class="text-sm text-muted-foreground">{{ $t('visak.statistics.term.start.until', { date: formatRecordDate(playedTo) }) }}</span>
          </p>
          <p class="mt-3 text-base text-muted-foreground">
            {{ entry.text }}
          </p>
          <p v-if="entry.caution" class="mt-4 border-l-2 border-foreground/40 pl-3 text-sm">
            {{ entry.caution }}
          </p>
          <p v-if="entry.follow" class="mt-4 text-sm" data-testid="term-follow">
            <span class="font-semibold">{{ followedRow?.label }}.</span> {{ entry.follow }}
          </p>

          <Button v-if="index === 0 && steps.length > 1" variant="outline" voice="sentence" class="mt-6 self-start" data-testid="term-start" @click="goTo(1)">
            <ArrowDown class="size-4" aria-hidden="true" /> {{ $t('visak.statistics.term.start.scroll') }}
          </Button>

          <div v-if="entry.scene === 'ended' && open" class="mt-5" data-testid="term-meeting">
            <div class="mb-2 flex min-h-9 items-center justify-between gap-2 text-xs text-muted-foreground">
              <span>{{ openPicked ? '' : $t('visak.statistics.term.ended.example') }}</span>
              <span class="flex gap-1">
                <Button variant="ghost" size="icon-sm" :disabled="openIndex <= 0" :aria-label="$t('visak.statistics.term.ended.previous')" @click="pickAt(openIndex - 1)"><ChevronLeft class="size-4" aria-hidden="true" /></Button>
                <Button variant="ghost" size="icon-sm" :disabled="openIndex >= pickable.length - 1" :aria-label="$t('visak.statistics.term.ended.next')" @click="pickAt(openIndex + 1)"><ChevronRight class="size-4" aria-hidden="true" /></Button>
              </span>
            </div>
            <TermMeeting :key="open.key" :meeting="open" :tenant-ids />
          </div>

          <div v-if="actionsFor(entry.scene).length > 0" class="mt-6 flex flex-col items-start gap-2">
            <Button v-for="(action, at) in actionsFor(entry.scene)" :key="action.key" as-child :variant="entry.scene === 'next' && at === 0 ? 'brand' : 'outline'" voice="sentence">
              <Link :href="action.href" :data-testid="`term-${action.key}`">
                {{ action.label }}
              </Link>
            </Button>
          </div>
          <Button v-if="entry.scene === 'next'" variant="ghost" voice="sentence" class="mt-2 self-start" @click="emit('close')">
            {{ $t('visak.statistics.term.to_numbers') }}
          </Button>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ChevronLeft, ChevronRight } from '@lucide/vue';
import { useElementSize, useEventListener, useMediaQuery, useResizeObserver } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, nextTick, onMounted, ref } from 'vue';

import type { MarkState } from '@/Components/Statistics/charts/plotTones';
import RateProfile, { type Rate } from '@/Components/Statistics/charts/RateProfile.vue';
import StateMark from '@/Components/Statistics/charts/StateMark.vue';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { useAtLeast } from '@/Composables/useAtLeast';
import { formatRecordDate } from '@/Utils/dateTime';

import type { StatisticsRow } from '../statisticsViews';
import type { StatisticsComparison, StatisticsCoverage, StatisticsMeetingRecord, StatisticsPeriod } from '../types';

import TermMeeting from './TermMeeting.vue';
import TermRows from './TermRows.vue';
import { termSteps, type TermScene } from './termSteps';
import { buildTermStory, exampleOf } from './termStory';

/** The term told step by step over one picture: the meetings as they came, the silence, how they ended and what is left to do. */
const props = defineProps<{
  name: string;
  rows: StatisticsRow[];
  records: StatisticsMeetingRecord[];
  coverage: StatisticsCoverage;
  single: boolean;
  period: StatisticsPeriod;
  rates: Rate[];
  average: number | null;
  previous: StatisticsComparison['previous'];
  tenantIds: number[];
  links: { fill: string; silent: string; vacant: string };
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
const picked = ref<string | null>(null);
const expanded = ref(false);
const { width, height } = useElementSize(stage);
const reducedMotion = useMediaQuery('(prefers-reduced-motion: reduce)');
const wide = useAtLeast('lg');

const story = computed(() => buildTermStory({
  rows: props.rows,
  records: props.records,
  coverage: props.coverage,
  single: props.single,
  limit: expanded.value ? Infinity : wide.value ? 14 : 9,
  names: { single: $t('visak.statistics.term.group_single'), other: $t('visak.statistics.other_type') },
}));

function follow(key: string): void {
  followed.value = followed.value === key ? null : key;
}
const followedRow = computed(() => story.value.rows.find(row => row.key === followed.value));
const followOptions = computed(() => [{ value: '', label: $t('visak.statistics.term.follow_all') }, ...story.value.rows.map(row => ({ value: row.key, label: row.label }))]);
const followedValue = computed({
  get: () => followedRow.value?.key ?? '',
  set: (key) => {
    followed.value = key || null;
  },
});

const steps = computed(() => termSteps(story.value, props.name, followedRow.value, props.previous));
const scene = computed(() => (steps.value[active.value] ?? steps.value[0]!).scene);
const showsProfile = computed(() => scene.value === 'compare' && props.single);

/** Every meeting the reader may open, in the order they took place. */
const pickable = computed(() => (followedRow.value ? [followedRow.value] : story.value.rows)
  .flatMap(row => row.meetings).filter(meeting => meeting.id !== null).sort((a, b) => a.date.localeCompare(b.date)));
const openPicked = computed(() => pickable.value.find(meeting => meeting.key === picked.value));
const open = computed(() => openPicked.value ?? exampleOf(story.value.rows, followedRow.value));
const openIndex = computed(() => pickable.value.findIndex(meeting => meeting.key === open.value?.key));

function pickAt(index: number): void {
  picked.value = pickable.value[index]?.key ?? null;
}

const actions = computed(() => {
  const { unfilled, unknown, vacant } = story.value.facts;

  return [
    { key: 'fill', count: unfilled, href: props.links.fill, label: $t('visak.statistics.term.next.fill', { count: String(unfilled) }) },
    { key: 'silent', count: unknown, href: props.links.silent, label: $t('visak.statistics.term.next.silent') },
    { key: 'vacant', count: vacant, href: props.links.vacant, label: $t('visak.statistics.term.next.vacant', { count: String(vacant) }) },
  ].filter(action => action.count > 0);
});
/** The button stands where its problem is told, and all of them again at the end. */
const actionsFor = (at: TermScene) => (at === 'next' ? actions.value : actions.value.filter(action => action.key === ({ silent: 'silent', ended: 'fill' } as Partial<Record<TermScene, string>>)[at]));

const start = computed(() => Date.parse(props.period.from));
const length = computed(() => Date.parse(props.period.to) - start.value + 86_400_000);

/** The part already played when the story opens, so its first picture has a few meetings in it. */
const opening = computed(() => {
  const dates = props.records.map(record => record.date.slice(0, 10)).sort();
  const some = dates[Math.min(dates.length - 1, Math.max(3, Math.round(dates.length * 0.04)))];

  return some ? Math.min(0.35, (Date.parse(some) - start.value + 86_400_000) / length.value) : 0.1;
});
const played = computed(() => (reducedMotion.value || scene.value !== 'start' ? 1 : opening.value + (1 - opening.value) * progress.value));
const playedTo = computed(() => new Date(start.value + played.value * (length.value - 86_400_000)).toISOString().slice(0, 10));
const soFar = computed(() => props.records.filter(meeting => meeting.date.slice(0, 10) <= playedTo.value).length);

/** The part of the scroll area the chrome and the page's own band leave free; the admin shell scrolls inside itself, a story in the window. */
const view = ref(600);
const covered = ref(0);
const scroller = ref<HTMLElement>();

function measure(): void {
  const area = scroller.value;
  if (!area || !picture.value) {
    return;
  }
  covered.value = Number.parseFloat(getComputedStyle(picture.value).top) || 0;
  view.value = Math.max(420, area.clientHeight - covered.value);
  void nextTick(read);
}

/** A card takes over at the reading line; the first one also plays the term as it passes. */
function read(): void {
  const inside = scroller.value !== document.documentElement;
  const top = (inside ? scroller.value?.getBoundingClientRect().top ?? 0 : 0) + covered.value;
  const line = top + view.value * (wide.value ? 0.5 : 0.8);
  const index = cards.value.findIndex(card => card.getBoundingClientRect().bottom > line);
  if (index === -1) {
    return;
  }
  active.value = index;
  if (index === 0) {
    // Counted from where the picture sticks, so nothing is played before the reader sees it whole.
    const card = cards.value[0]!.getBoundingClientRect();
    progress.value = Math.min(1, Math.max(0, (top - card.top) / (card.height - (line - top)) / 0.85));
  }
}

onMounted(() => {
  scroller.value = root.value?.closest<HTMLElement>('[data-slot="admin-scroll-area"]') ?? document.documentElement;
  measure();
});
// The band above changes height with its filters, which moves the picture without resizing the page.
useResizeObserver([scroller, computed(() => root.value?.closest<HTMLElement>('[data-slot="page-tabs"]'))], measure);
// Scrolling doesn't bubble, so the shell's own area is heard on the way down.
useEventListener(document, 'scroll', read, { passive: true, capture: true });

const goTo = (index: number) => cards.value[index]?.scrollIntoView({ block: 'start', behavior: reducedMotion.value ? 'auto' : 'smooth' });

function onArrow(event: KeyboardEvent): void {
  const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
  if (step) {
    event.preventDefault();
    goTo(active.value + step);
  }
}

const legend = computed<Array<{ label: string; state?: MarkState; small?: boolean }>>(() => {
  if (scene.value === 'compare') {
    return [];
  }
  if (scene.value !== 'ended' && scene.value !== 'next') {
    return [{ label: $t('visak.statistics.term.dot') }];
  }
  const used = new Set(story.value.rows.flatMap(row => row.meetings.map(meeting => meeting.ending)));

  return (['good', 'mid', 'bad', 'open', 'none'] as const).filter(ending => used.has(ending)).map(ending => ({
    label: $t(`visak.statistics.term.endings.${ending}`),
    ...(ending === 'none' ? { small: true } : { state: ending }),
  }));
});
</script>
