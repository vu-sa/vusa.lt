<template>
  <div class="flex flex-col gap-4" data-slot="advent-calendar">
    <!-- A wooden advent house: a shingled roof under a little snow, planked walls and 24 painted doors in no particular order. -->
    <div class="relative mx-auto aspect-[50/62] w-full max-w-[26rem]">
      <svg viewBox="0 0 500 620" class="absolute inset-0 h-full w-full" aria-hidden="true">
        <defs>
          <linearGradient :id="`${uid}-wall`" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: var(--season-trunk)" />
            <stop offset="1" style="stop-color: var(--season-bark)" />
          </linearGradient>
          <clipPath :id="`${uid}-roof`">
            <path d="M16 158 250 28 484 158Z" />
          </clipPath>
          <pattern :id="`${uid}-rombas`" width="20" height="14" patternUnits="userSpaceOnUse">
            <path
              d="M10 1.5 17.5 7 10 12.5 2.5 7Z"
              fill="none"
              style="stroke: var(--season-straw-light)"
              stroke-width="1.4"
            />
            <path
              d="M0 7h2.5M17.5 7H20"
              style="stroke: var(--season-straw-light)"
              stroke-width="1.4"
            />
          </pattern>
        </defs>
        <!-- A ground shadow, then the house standing on a wooden plinth with snow along its top. -->
        <ellipse
          cx="250"
          cy="606"
          rx="236"
          ry="10"
          style="fill: var(--season-fir-shadow)"
          opacity="0.22"
        />
        <rect
          x="38"
          y="142"
          width="424"
          height="440"
          :fill="`url(#${uid}-wall)`"
          style="stroke: var(--season-bark)"
          stroke-width="3"
        />
        <path
          d="M108 164V580M178 164V580M248 164V580M318 164V580M388 164V580"
          style="stroke: var(--season-bark)"
          stroke-width="1.5"
          opacity="0.35"
        />
        <rect
          x="26"
          y="580"
          width="448"
          height="20"
          style="fill: var(--season-bark); stroke: var(--season-fir-edge)"
          stroke-width="1.5"
        />
        <path
          d="M26 584Q26 576 36 576H464Q474 576 474 584 466 580 452 582 420 578 380 582 330 577 280 581 230 577 180 582 130 578 80 582 50 579 26 584Z"
          style="fill: var(--season-snow); stroke: var(--season-snow-shade)"
          stroke-width="1"
        />

        <!-- The roof: shingle rows under a thin cap of snow, the eaves overhanging the walls. -->
        <path
          d="M16 158 250 28 484 158Z"
          style="fill: var(--season-bark); stroke: var(--season-fir-edge)"
          stroke-width="2"
          stroke-linejoin="round"
        />
        <g
          :clip-path="`url(#${uid}-roof)`"
          style="stroke: var(--season-trunk)"
          stroke-width="1.6"
          opacity="0.7"
        >
          <path d="M0 70H500M0 96H500M0 122H500M0 148H500" />
          <path :d="SHINGLES" />
        </g>
        <!-- A lit round window in the gable. -->
        <circle
          cx="250"
          cy="112"
          r="16"
          style="fill: var(--season-trunk); stroke: var(--season-straw-shade)"
          stroke-width="2.5"
        />
        <circle cx="250" cy="112" r="12" style="fill: var(--season-light)" opacity="0.75" />
        <path
          d="M250 100V124M238 112H262"
          style="stroke: var(--season-straw-shade)"
          stroke-width="2"
        />
        <rect x="38" y="150" width="424" height="14" :fill="`url(#${uid}-rombas)`" opacity="0.85" />
        <path
          d="M10 160 250 22 490 160 480 165Q476 160 470 163L250 38 30 163Q24 160 20 165Z"
          style="fill: var(--season-snow); stroke: var(--season-snow-shade)"
          stroke-width="1.2"
          stroke-linejoin="round"
        />
        <!-- A few icicles at the eaves. -->
        <path
          d="M40 162l3 10 3-10M64 150l2.5 8 2.5-8M436 150l2.5 8 2.5-8M458 162l3 10 3-10"
          style="fill: var(--season-snow); stroke: var(--season-snow-shade)"
          stroke-width="0.8"
        />
        <!-- A straw star on the ridge. -->
        <path
          d="M250 2 256 17 272 18 260 28 264 44 250 35 236 44 240 28 228 18 244 17Z"
          style="fill: var(--season-straw-light); stroke: var(--season-straw-shade)"
          stroke-width="1.5"
          stroke-linejoin="round"
        />
      </svg>

      <div
        class="absolute top-[29%] right-[9.5%] bottom-[8.5%] left-[9.5%] grid grid-cols-5 grid-rows-5 gap-[2.2%]"
        role="group"
        :aria-label="$t('season.calendar.title')"
      >
        <button
          v-for="door in placed"
          :key="door.day"
          type="button"
          :class="[
            'advent-door relative isolate outline-none',
            door.day === 24 ? 'col-span-2' : undefined,
            stateOf(door) === 'later' || stateOf(door) === 'empty'
              ? 'cursor-default'
              : 'cursor-pointer',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            stateOf(door) === 'ready'
              ? door.day === today
                ? 'is-today'
                : 'is-waiting'
              : undefined,
            rattling === door.day ? 'is-rattling' : undefined,
            justOpened === door.day ? 'is-opening' : undefined,
          ]"
          :aria-label="doorLabel(door)"
          :aria-pressed="selected === door.day"
          :aria-disabled="stateOf(door) === 'later' || stateOf(door) === 'empty' || undefined"
          :data-day="door.day"
          :data-state="stateOf(door)"
          @click="onDoor(door)"
        >
          <!-- Behind the door: a dark niche bedded with straw, and the ornament once it is open. -->
          <span
            class="absolute inset-0 overflow-hidden bg-(--season-bark) shadow-[inset_0_3px_8px_rgb(0_0_0/0.55)]"
          >
            <svg
              viewBox="0 0 40 12"
              preserveAspectRatio="none"
              class="absolute inset-x-0 bottom-0 h-1/4 w-full"
              aria-hidden="true"
            >
              <path
                d="M0 12V6Q4 2 8 6T16 5 24 6 32 4 40 6V12Z"
                style="fill: var(--season-straw-shade)"
              />
              <path
                d="M0 8Q6 4 12 8M10 9Q18 4 26 8M22 7Q30 3 40 8"
                fill="none"
                style="stroke: var(--season-straw-light)"
                stroke-width="0.8"
              />
            </svg>
            <span
              v-if="door.opened && door.kind"
              :class="[
                'absolute inset-[8%] bottom-[14%] flex items-center justify-center',
                justOpened === door.day ? 'advent-pop' : undefined,
              ]"
            >
              <OrnamentPreview :kind="door.kind" class="size-full" />
            </span>
            <!-- Warm light spilling out as the door opens. -->
            <span
              v-if="justOpened === door.day"
              class="advent-light pointer-events-none absolute inset-0"
              aria-hidden="true"
            />
          </span>

          <!-- The door itself, hinged on the left; its painted front, and bare wood behind. -->
          <span
            :class="[
              'advent-leaf absolute inset-0',
              door.opened && rattling !== door.day ? 'is-open' : undefined,
            ]"
          >
            <span
              class="advent-face absolute inset-0 flex flex-col items-center justify-center border border-black/15 shadow-[inset_0_0_0_2px_rgb(255_255_255/0.12)]"
              :style="{ background: paintOf(door.day).ground, color: paintOf(door.day).ink }"
            >
              <svg
                viewBox="-10 -10 20 20"
                class="absolute top-1 left-1 size-[22%] min-h-2.5 min-w-2.5 opacity-55"
                aria-hidden="true"
              >
                <path
                  :d="MOTIFS[door.day % MOTIFS.length]"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              </svg>
              <span
                :class="[
                  'u-display leading-none tabular-nums',
                  door.day === 24 ? 'text-3xl' : 'text-xl',
                ]"
                >{{ door.day }}</span
              >
              <span
                v-if="stateOf(door) === 'empty'"
                class="mt-0.5 text-2xs leading-none opacity-80"
                >{{ $t('season.tree.coming_soon') }}</span
              >
              <!-- A small brass knob on the opening edge. -->
              <span
                class="absolute top-1/2 right-1.5 size-1.5 -translate-y-1/2 rounded-full bg-(--season-straw-light) shadow-[0_1px_1px_rgb(0_0_0/0.4)]"
              />
            </span>
            <span class="advent-back absolute inset-0 border border-black/20 bg-(--season-trunk)" />
          </span>

          <!-- Sparks as it opens. -->
          <span
            v-if="justOpened === door.day"
            class="pointer-events-none absolute inset-0 z-10"
            aria-hidden="true"
          >
            <span
              v-for="spark in 8"
              :key="spark"
              class="advent-spark"
              :style="{ '--angle': `${spark * 45}deg` }"
            />
          </span>
        </button>
      </div>
    </div>

    <!-- What the chosen door holds, or when it opens. -->
    <div class="min-h-24 border-t border-border pt-3" aria-live="polite" data-slot="advent-detail">
      <p v-if="chosen && stateOf(chosen) === 'later'" class="text-sm">
        {{ $t('season.calendar.door_opens', { date: dateOf(chosen) }) }}
      </p>
      <p v-else-if="chosen && stateOf(chosen) === 'empty'" class="text-sm">
        {{ $t('season.calendar.door_empty') }}
      </p>
      <template v-else>
        <p class="text-sm">
          {{ $t('season.calendar.intro') }}
        </p>
        <p class="mt-1 text-xs text-muted-foreground">
          {{ $t('season.calendar.opened_count', { count: String(openedCount) }) }}
        </p>
      </template>
      <p v-if="error" class="mt-2 text-sm text-status-danger" role="alert">
        {{ error }}
      </p>
    </div>

    <!-- A found ornament up close, swinging gently in the light. Tapping anywhere skips the reveal animation. -->
    <Dialog :open="inspecting !== null" @update:open="(open) => !open && (inspecting = null)">
      <DialogContent
        :class="['sm:max-w-md', revealing ? 'is-reveal' : undefined]"
        data-slot="advent-inspect"
        @click="revealing = false"
      >
        <template v-if="inspecting && inspecting.kind">
          <DialogHeader class="advent-reveal-text" style="--delay: 0.6s">
            <p class="u-eyebrow">
              {{ dateOf(inspecting) }}
            </p>
            <DialogTitle>
              {{
                justFound === inspecting.day
                  ? $t('season.calendar.found', { name: ornamentText(inspecting.kind, 'kind') })
                  : ornamentText(inspecting.kind, 'kind')
              }}
            </DialogTitle>
            <DialogDescription>
              {{ ornamentText(inspecting.kind, 'desc') }}
            </DialogDescription>
          </DialogHeader>
          <div
            class="advent-stage relative h-64 overflow-hidden border border-border"
            aria-hidden="true"
          >
            <span class="advent-stage-glow absolute inset-0" />
            <span
              v-for="(twinkle, i) in TWINKLES"
              :key="i"
              class="advent-twinkle"
              :style="twinkle"
            />
            <svg viewBox="-60 -8 120 104" class="relative h-full w-full">
              <path
                d="M-60 -6Q0 -2 60 -7"
                fill="none"
                style="stroke: var(--season-bark)"
                stroke-width="3"
                stroke-linecap="round"
              />
              <!-- Found just now: it is lowered into the light, before the text settles. -->
              <g class="advent-drop">
                <g class="advent-swing">
                  <TreeOrnament
                    :anchor="{ x: 0, y: -4 }"
                    :thread="14"
                    :kind="inspecting.kind"
                    :radius="34"
                  />
                </g>
              </g>
            </svg>
          </div>
          <DialogFooter class="advent-reveal-text items-center" style="--delay: 0.9s">
            <Button
              v-if="canHang"
              variant="brand"
              size="sm"
              data-slot="advent-choose"
              @click.stop="choose(inspecting.kind)"
            >
              {{ $t('season.calendar.choose') }}
            </Button>
            <span v-else class="text-xs text-muted-foreground sm:mr-auto">{{
              $t('season.calendar.in_collection')
            }}</span>
          </DialogFooter>
        </template>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, onUnmounted, ref, useId, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { formatDate } from '@/Utils/dateTime';

import type { AdventDoorData } from '../live/types';
import { useOrnamentText } from '../ornament/ornamentText';
import TreeOrnament from '../ornament/TreeOrnament.vue';
import type { OrnamentKind } from '../ornament/types';
import OrnamentPreview from '../panel/OrnamentPreview.vue';

const ornamentText = useOrnamentText();

const props = withDefaults(
  defineProps<{
    doors: AdventDoorData[];
    today: number | null;
    /** Opens a door on the server; resolves to what was behind it, or null when it could not. */
    open: (day: number) => Promise<OrnamentKind | null>;
    /** The tree is still open, so a found ornament can go straight onto it. */
    canHang?: boolean;
    error?: string | null;
    /** The moment to judge which doors are ready. */
    now?: number;
  }>(),
  {
    canHang: true,
    error: null,
    now: undefined,
  },
);

const emit = defineEmits<{
  choose: [kind: OrnamentKind];
}>();

const uid = useId();

/** Where each door sits: muddled like a real calendar's, with the 24th a double door at the bottom. */
const LAYOUT = [
  7, 15, 1, 22, 11, 18, 3, 20, 9, 13, 5, 12, 23, 16, 2, 21, 8, 14, 4, 19, 10, 24, 6, 17,
];

/** Painted fronts, taken round in turn; high-contrast ink keeps numbers ≥4.5:1 in both light and dark modes. */
const PAINTS = [
  { ground: 'var(--season-hat)', ink: '#ffffff' },
  { ground: 'var(--season-fir-mid)', ink: '#ffffff' },
  { ground: 'var(--season-straw)', ink: 'var(--season-bark)' },
  { ground: 'var(--season-fir-frost)', ink: '#ffffff' },
  { ground: 'var(--season-snow)', ink: 'oklch(0.36 0.16 27)' },
] as const;

/** Little motifs in a door's corner: a star, a snowflake, a straw rhomb, a sprig and a bell. */
const MOTIFS = [
  'M0-8 2.4-2.4 8-2.4 3.6 1.2 5.2 7 0 3.6-5.2 7-3.6 1.2-8-2.4-2.4-2.4Z',
  'M0-8V8M-7-4 7 4M-7 4 7-4M-2-6 0-4 2-6M-2 6 0 4 2 6',
  'M0-8 7 0 0 8-7 0ZM0-3 3 0 0 3-3 0Z',
  'M0 8V-8M0-4-4-7M0-4 4-7M0 1-5-2M0 1 5-2M0 6-5 3M0 6 5 3',
  'M-6 5Q-5-6 0-6T6 5ZM-7 5H7M0 5V8',
];

const paintOf = (day: number) => PAINTS[day % PAINTS.length]!;

/** Shingles: short uprights in each roof row, staggered row to row. */
const SHINGLES = [70, 96, 122, 148]
  .map((y, row) =>
    Array.from({ length: 24 }, (_, i) => `M${i * 22 + (row % 2) * 11} ${y - 26}V${y}`).join(''),
  )
  .join('');

/** Little stars twinkling behind a found ornament. */
const TWINKLES = [
  { top: '14%', left: '16%', animationDelay: '0s' },
  { top: '30%', left: '82%', animationDelay: '0.6s' },
  { top: '70%', left: '10%', animationDelay: '1.1s' },
  { top: '78%', left: '76%', animationDelay: '0.3s' },
  { top: '10%', left: '64%', animationDelay: '1.5s' },
];

/** Snappy door swing and pause before showing the found ornament up close. */
const RATTLE_MS = 250;
const SWING_MS = 650;
const SUSPENSE_MS = 250;
const { isReducedMotion } = useAccessibilityPreferences();
const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

const selected = ref<number | null>(null);
const rattling = ref<number | null>(null);
const opening = ref<number | null>(null);
const justOpened = ref<number | null>(null);
/** Found this time, rather than looked at again: the dialog says so. */
const justFound = ref<number | null>(null);
const inspecting = ref<AdventDoorData | null>(null);
/** The inspect dialog is showing a find for the first time, so it reveals it smoothly. */
const revealing = ref(false);
let unmounted = false;

onUnmounted(() => {
  unmounted = true;
});

const byDay = computed(() => new Map(props.doors.map((door) => [door.day, door])));
const placed = computed(() =>
  LAYOUT.map((day) => byDay.value.get(day)).filter(
    (door): door is AdventDoorData => door !== undefined,
  ),
);
const chosen = computed(() =>
  selected.value === null ? null : (byDay.value.get(selected.value) ?? null),
);
const openedCount = computed(() => props.doors.filter((door) => door.opened).length);

type DoorState = 'opened' | 'ready' | 'later' | 'empty';

const stateOf = (door: AdventDoorData): DoorState => {
  if (door.opened) {
    return 'opened';
  }
  if ((props.now ?? Date.now()) < Date.parse(door.opensAt)) {
    return 'later';
  }
  return door.empty ? 'empty' : 'ready';
};

const dateOf = (door: AdventDoorData) =>
  formatDate(door.opensAt, { format: 'short', locale: getActiveLanguage() });

const doorLabel = (door: AdventDoorData) => {
  const name = $t('season.calendar.door_label', { day: String(door.day) });
  switch (stateOf(door)) {
    case 'opened':
      return door.kind ? `${name}: ${ornamentText(door.kind, 'kind')}` : name;
    case 'ready':
      return `${name}, ${door.day === props.today ? $t('season.calendar.door_today') : $t('season.calendar.door_ready')}`;
    case 'empty':
      return `${name}, ${$t('season.tree.coming_soon')}`;
    default:
      return `${name}, ${$t('season.calendar.door_opens', { date: dateOf(door) })}`;
  }
};

const onDoor = async (door: AdventDoorData) => {
  selected.value = door.day;
  if (opening.value !== null) {
    return;
  }
  if (door.opened) {
    revealing.value = false;
    inspecting.value = door;
    return;
  }
  if (stateOf(door) !== 'ready') {
    return;
  }
  // Hold `opening` across the whole swing so a second tap never hijacks the inspect dialog.
  const still = isReducedMotion.value;
  opening.value = door.day;
  rattling.value = door.day;
  try {
    const [kind] = await Promise.all([props.open(door.day), wait(still ? 0 : RATTLE_MS)]);
    rattling.value = null;
    if (!kind || unmounted) {
      return;
    }
    justOpened.value = door.day;
    justFound.value = door.day;
    await wait(still ? 0 : SWING_MS + SUSPENSE_MS);
    if (unmounted) {
      return;
    }
    revealing.value = !still;
    inspecting.value = byDay.value.get(door.day) ?? null;
  } finally {
    rattling.value = null;
    opening.value = null;
  }
};

watch(inspecting, (door) => {
  if (door === null) {
    revealing.value = false;
  }
});

const choose = (kind: OrnamentKind) => {
  inspecting.value = null;
  emit('choose', kind);
};
</script>

<style scoped>
/* The door swings on its left hinge, in perspective, and stays open. */
.advent-door {
  perspective: 700px;
}

.advent-leaf {
  transform-origin: left center;
  transform-style: preserve-3d;
  transition: transform 0.95s cubic-bezier(0.3, 1.3, 0.5, 1);
}

.advent-leaf.is-open {
  /* Folded back against its own frame rather than out over the neighbouring doors. */
  transform: rotateY(-80deg);
  pointer-events: none;
}

.advent-face,
.advent-back {
  backface-visibility: hidden;
}

.advent-back {
  transform: rotateY(180deg);
}

.advent-door:not([data-state='later'], [data-state='empty'], [data-state='opened']):hover
  .advent-leaf {
  transform: rotateY(-9deg);
}

/* Today's door pulses softly via composited opacity on a glow pseudo-element; earlier shut doors glow quietly. */
.is-today .advent-face::after {
  content: '';
  position: absolute;
  inset: -2px;
  pointer-events: none;
  box-shadow: 0 0 12px 2px color-mix(in oklch, var(--season-light-glow) 75%, transparent);
  animation: advent-glow 2.6s ease-in-out infinite;
}

.is-waiting .advent-face {
  box-shadow:
    inset 0 0 0 2px rgb(255 255 255 / 0.18),
    0 0 7px 1px color-mix(in oklch, var(--season-light-glow) 45%, transparent);
}

/* Opening: the door swings out on its hinge, overshoots a little and settles, while light pours out of the niche. */
.is-opening .advent-leaf.is-open {
  transition: none;
  animation: advent-swing-open 0.65s cubic-bezier(0.25, 0.9, 0.35, 1) both;
}

.advent-light {
  background: radial-gradient(circle at 50% 55%, var(--season-light) 0%, transparent 70%);
  animation: advent-light 2.2s ease-in-out both;
}

.advent-stage {
  background:
    radial-gradient(
      circle at 50% 55%,
      color-mix(in oklch, var(--season-light) 35%, transparent) 0%,
      transparent 65%
    ),
    var(--background);
}

.advent-swing {
  transform-box: view-box;
  transform-origin: 0 -4px;
  animation: advent-swing 3.2s ease-in-out infinite;
}

.advent-twinkle {
  position: absolute;
  width: 8px;
  height: 8px;
  background: var(--season-light-glow);
  clip-path: polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%);
  animation: advent-twinkle 2.2s ease-in-out infinite;
}

/* A tap that is still on its way to the server: the door rattles in its frame. */
.is-rattling .advent-leaf {
  animation: advent-rattle 0.3s ease-in-out infinite;
}

.advent-pop {
  animation: advent-pop 0.75s 0.35s cubic-bezier(0.2, 1.6, 0.4, 1) both;
}

.advent-spark {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 6px;
  height: 6px;
  margin: -3px;
  background: var(--season-light);
  clip-path: polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%);
  animation: advent-spark 0.9s 0.25s ease-out both;
}

@keyframes advent-glow {
  0%,
  100% {
    opacity: 0.35;
  }
  50% {
    opacity: 1;
  }
}

@keyframes advent-swing-open {
  0% {
    transform: rotateY(0);
  }
  70% {
    transform: rotateY(-88deg);
  }
  100% {
    transform: rotateY(-80deg);
  }
}

@keyframes advent-light {
  0% {
    opacity: 0;
  }
  25% {
    opacity: 0.7;
  }
  60% {
    opacity: 0.45;
  }
  90% {
    opacity: 1;
  }
  100% {
    opacity: 0.8;
  }
}

/* The reveal: the stage starts dim, the light swells, the ornament is lowered in, then the words follow. */
.advent-stage-glow {
  background: radial-gradient(
    circle at 50% 55%,
    color-mix(in oklch, var(--season-light) 45%, transparent) 0%,
    transparent 60%
  );
  opacity: 0;
}

.is-reveal .advent-stage-glow {
  animation: advent-swell 0.8s 0.1s ease-out both;
}

.is-reveal .advent-drop {
  transform-box: view-box;
  animation: advent-drop 0.85s 0.15s cubic-bezier(0.22, 0.9, 0.3, 1.08) both;
}

.is-reveal .advent-twinkle {
  animation-delay: 0.7s;
}

.is-reveal .advent-reveal-text {
  animation: advent-fade-up 0.45s var(--delay) ease-out both;
}

@keyframes advent-swell {
  0% {
    opacity: 0;
    transform: scale(0.4);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes advent-drop {
  0% {
    opacity: 0;
    transform: translateY(-110px);
  }
  15% {
    opacity: 1;
  }
  100% {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes advent-fade-up {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes advent-swing {
  0%,
  100% {
    transform: rotate(-4deg);
  }
  50% {
    transform: rotate(4deg);
  }
}

@keyframes advent-twinkle {
  0%,
  100% {
    opacity: 0.15;
    transform: scale(0.6);
  }
  50% {
    opacity: 0.9;
    transform: scale(1);
  }
}

@keyframes advent-rattle {
  0%,
  100% {
    transform: rotateY(0);
  }
  50% {
    transform: rotateY(-7deg);
  }
}

@keyframes advent-pop {
  from {
    opacity: 0;
    transform: translateY(18%) scale(0.35);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes advent-spark {
  from {
    opacity: 1;
    transform: rotate(var(--angle)) translateY(0) scale(0.6);
  }
  to {
    opacity: 0;
    transform: rotate(var(--angle)) translateY(-44px) scale(1.2);
  }
}

@media (prefers-reduced-motion: reduce) {
  .advent-leaf {
    transition: none;
  }

  .is-today .advent-face::after,
  .is-rattling .advent-leaf,
  .is-opening .advent-leaf.is-open,
  .advent-pop,
  .advent-spark,
  .advent-light,
  .advent-swing,
  .advent-twinkle,
  .is-reveal .advent-drop,
  .is-reveal .advent-stage-glow,
  .is-reveal .advent-reveal-text {
    animation: none;
  }

  .advent-spark {
    display: none;
  }
}

:global(html.reduce-motion) .advent-leaf {
  transition: none;
}

:global(html.reduce-motion)
  :is(
    .is-today .advent-face::after,
    .is-rattling .advent-leaf,
    .is-opening .advent-leaf.is-open,
    .advent-pop,
    .advent-spark,
    .advent-light,
    .advent-swing,
    .advent-twinkle,
    .is-reveal .advent-drop,
    .is-reveal .advent-stage-glow,
    .is-reveal .advent-reveal-text
  ) {
  animation: none;
}

:global(html.reduce-motion) .advent-spark {
  display: none;
}
</style>
