<template>
  <!-- Decoration and a bonus: hidden from assistive technology, so nothing in it takes a keyboard stop. -->
  <!-- eslint-disable-next-line vuejs-accessibility/click-events-have-key-events, vuejs-accessibility/no-static-element-interactions -->
  <div
    ref="scene"
    :class="
      cn(
        'terrarium relative flex w-full max-w-72 touch-manipulation justify-center select-none',
        props.class,
      )
    "
    :data-lamp="lit ? 'on' : 'off'"
    :data-switch="isQuiet ? 'hidden' : switchState"
    :data-feedable="!isReducedMotion && !isQuiet"
    :data-calm="isReducedMotion || undefined"
    aria-hidden="true"
    data-slot="turtle-terrarium"
    @pointerenter="look"
    @pointerleave="leave"
    @pointermove="look"
    @click.capture="tap"
    @click="dropLeaf"
  >
    <!-- Hangs with the lamp, but behind the turtle. -->
    <div class="rig">
      <div class="hanging"><div class="beam" /></div>
    </div>

    <div class="rig rig-front" data-slot="turtle-lamp">
      <svg viewBox="0 0 44 64" class="hanging h-16 w-11 overflow-visible" focusable="false">
        <path class="cable" d="M22 0 L22 36" />
        <path class="bulb" d="M17.5 47 a4.5 4.5 0 0 0 9 0 Z" />
        <path
          class="shade"
          d="M19 35.5 h6 l1 2.5 c5 1.2 8 4.6 8.4 9 H9.6 c.4 -4.4 3.4 -7.8 8.4 -9 Z"
        />
        <path class="shade-light" d="M18.6 39.4 c-3 1.2 -4.8 3 -5.6 5.4" />
      </svg>
    </div>

    <svg
      v-for="leaf in leaves"
      :key="leaf.id"
      class="leaf"
      :class="{ 'leaf-eaten': leaf.id === eatingId }"
      :style="{ left: `calc(50% + ${leaf.x}px)` }"
      viewBox="0 0 18 12"
      focusable="false"
      data-slot="turtle-leaf"
    >
      <path
        class="leaf-blade"
        d="M1.4 9.6 C.2 7.4 1.6 5.6 3.2 5.4 C3 3.2 5.2 1.8 7 2.6 C8.2 .8 11 .9 12 2.7 C14 2 16 3.6 15.6 5.6 C17.4 6.4 17.6 8.8 16.2 10 C12 11.6 5 11.6 1.4 9.6 Z"
      />
      <path
        class="leaf-vein"
        d="M3 9.4 C7 9.6 11 8.8 14.4 6.6 M7 9.2 L6.4 5.6 M10.4 8.5 L10.4 4.6"
      />
    </svg>

    <!-- eslint-disable-next-line vuejs-accessibility/click-events-have-key-events, vuejs-accessibility/no-static-element-interactions -->
    <div
      ref="lampSwitch"
      class="switch"
      :data-side="switchSide"
      data-slot="turtle-switch"
      @click.stop="lampOn = !lampOn"
    >
      <svg viewBox="0 0 96 52" class="h-auto w-16 overflow-visible" focusable="false">
        <g class="switch-body">
          <path
            class="switch-cable"
            d="M0 40 C10 43 14 39 23.5 38.6 M72.5 26.4 C84 23 84 40 96 39"
          />
          <g transform="rotate(-14 48 32)">
            <path class="switch-sleeve" d="M22 30.5 h8 v4 h-8 Z M66 30.5 h8 v4 h-8 Z" />
            <path class="switch-side" d="M28 32 V36 Q29 41 36 41.5 H60 Q67 41 68 36 V32 Z" />
            <path
              class="switch-case"
              d="M28 30 Q29 24 36 23.5 H60 Q67 24 68 30 V34 Q67 39.5 60 40 H36 Q29 39.5 28 34 Z"
            />
            <rect class="switch-well" x="37" y="26" width="22" height="11.5" rx="2.5" />
            <rect class="switch-rocker" x="38" y="27" width="20" height="9.5" rx="1.8" />
            <rect class="switch-pressed" x="38" y="27" width="10" height="9.5" rx="1.8" />
            <circle class="switch-mark" cx="43" cy="31.75" r="1.7" />
            <path class="switch-mark switch-mark-on" d="M53 29.8 V33.7" />
          </g>
        </g>
      </svg>
    </div>

    <div
      class="turtle-place relative"
      :data-facing="facing"
      :style="{ transform: `translateX(${position}px)` }"
    >
      <TurtleMascot
        v-model:hidden="hidden"
        :class="['turtle-body', dusk && 'dusk', facing === 'right' && '-scale-x-100']"
        :mirrored="facing === 'right'"
        :mood
        :busy="errand"
        :listening="isListening"
        :nod
        @eaten="finish"
      />
    </div>

    <p
      :class="[
        'pointer-events-none absolute top-full mt-5 text-xs text-muted-foreground transition-opacity duration-700',
        quietHint ? 'opacity-80' : 'opacity-0',
      ]"
      data-slot="quiet-hint"
    >
      <template v-if="quietPhase === 'quiet'">{{ $t('radio.quiet_hint') }}</template>
    </p>
  </div>
</template>

<script setup lang="ts">
import { useDark, useRafFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import type { HTMLAttributes } from 'vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import {
  leaveQuietMode,
  offerQuietTurtle,
  quietHint,
  quietPhase,
} from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';
import { cn } from '@/Utils/Shadcn/utils';

import { easeFromCurrent } from './easeFromCurrent';
import { turtleMood } from './turtle';
import TurtleMascot from './TurtleMascot.vue';
import { createTurtleNod } from './turtleNod';
import { useTurtleFeeding } from './useTurtleFeeding';
import { useTurtleVisitor } from './useTurtleVisitor';

/**
 * The turtle of an `EmptyState` and its small world. It sleeps in the dark theme until its lamp is
 * lit, and walks over to lettuce leaves dropped by clicking beside it.
 * While START FM plays, it puts on headphones and nods to the bass, lying down in the dark theme.
 * Its switch lies beside the turtle: it shows faintly around the pointer, and fully to one that lingers. The lit lamp comes down from the
 * top edge of the box, so the space above the turtle belongs to the scene.
 */
const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const scene = useTemplateRef<HTMLElement>('scene');
const { isReducedMotion } = useAccessibilityPreferences();
const dark = useDark();
const { isListening, hasLevels, readLevels } = useStartFm();

const lampOn = ref(false);
/** Quiet mode has no lamp: a lit one goes up, and comes back with the page. */
const isQuiet = computed(() => quietPhase.value === 'leaving' || quietPhase.value === 'quiet');
const lit = computed(() => lampOn.value && !isQuiet.value);
const { switchState, move, leave, tap } = useTurtleVisitor();

const lampSwitch = useTemplateRef<HTMLElement>('lampSwitch');

/** How close to the middle of the switch, in px, the pointer has to stay for all of it to show. */
const CLOSE = { x: 44, y: 32 };

/** The hint of the switch shows only around the pointer. */
function look(event: PointerEvent) {
  const element = lampSwitch.value;
  const box = element?.getBoundingClientRect();
  if (!element || !box?.width) return;

  const scale = element.offsetWidth / box.width;
  const x = (event.clientX - box.left) * scale;
  const y = (event.clientY - box.top) * scale;
  element.style.setProperty('--pointer-x', `${x}px`);
  element.style.setProperty('--pointer-y', `${y}px`);

  const away = Math.hypot(
    (x - element.offsetWidth / 2) / CLOSE.x,
    (y - element.offsetHeight / 2) / CLOSE.y,
  );
  move(event, away <= 1);
}
const hidden = ref(false);

let withdraw: (() => void) | undefined;
onMounted(() => {
  if (scene.value) withdraw = offerQuietTurtle(scene.value);
});
onBeforeUnmount(() => withdraw?.());
watch(hidden, (now) => {
  if (now) leaveQuietMode();
});

/** Unlit in the dark theme, the turtle keeps to the dusk. */
const dusk = computed(() => dark.value && !lit.value);
watch(dusk, async () => {
  if (isReducedMotion.value) return;

  const light = easeFromCurrent(scene.value?.querySelectorAll('.turtle-body') ?? [], 'filter');
  await nextTick();
  light({ duration: 900 });
});

const mood = computed(() =>
  turtleMood({
    lampOn: lit.value,
    dark: dark.value,
    listening: isListening.value,
    quiet: isQuiet.value,
  }),
);

/** Without sound levels, as on phones, it keeps a slow beat of its own. */
const nod = computed(() => {
  if (!isListening.value || isReducedMotion.value) return undefined;
  return hasLevels.value ? 'beat' : 'steady';
});

const nextNod = createTurtleNod();
const { pause, resume } = useRafFn(
  ({ delta }) => {
    const levels = readLevels();
    // Written straight to the element: a re-render on every frame would redraw the whole turtle.
    if (levels) scene.value?.style.setProperty('--nod', nextNod(levels.bass, delta).toFixed(3));
  },
  { immediate: false },
);
watch(nod, (now) => (now === 'beat' ? resume() : pause()), { immediate: true });

const { leaves, eatingId, errand, position, facing, feed, finish } = useTurtleFeeding(hidden);

/** Behind the tail. A turtle that is out keeps its last side, so the switch stays put. */
const switchSide = ref<'left' | 'right'>('right');
watch(errand, (now) => {
  if (!now) switchSide.value = facing.value === 'left' ? 'right' : 'left';
});

/** Keeps the leaves inside the scene. */
const EDGE = 12;

function dropLeaf(event: MouseEvent) {
  const box = scene.value?.getBoundingClientRect();
  if (!box?.width || !scene.value || isReducedMotion.value || isQuiet.value) return;

  const half = scene.value.offsetWidth / 2;
  const x = ((event.clientX - box.left) / box.width) * half * 2 - half;
  void feed(x, half - EDGE);
}
</script>

<style scoped>
.terrarium {
  --lamp-light: var(--turtle-lamp);
  --lamp-top: -12px;
}

@media (min-width: 40rem) {
  .terrarium {
    --lamp-top: 0px;
  }
}

/* The hand rather than a leaf: the turtle nibbles at its finger. */
[data-feedable='true'] {
  cursor: pointer;
}

.turtle-body {
  transition: scale 250ms ease;
}
.dusk {
  filter: brightness(0.72) saturate(0.85);
}

/* The lamp and its beam move alike, in two layers with the turtle between them. */
.rig {
  position: absolute;
  top: var(--lamp-top);
  bottom: 0;
  left: 50%;
  width: 44px;
  /* Cut at the top edge of the box, where the lamp goes up, and at the ground. */
  clip-path: inset(calc(-1 * var(--lamp-top)) -8rem 0);
  pointer-events: none;
  transform: translateX(-50%);
}
.rig-front {
  z-index: 1;
}
.hanging {
  position: relative;
  transform-origin: 22px 0;
  translate: 0 -72px;
  transition: translate 600ms cubic-bezier(0.5, 0, 0.75, 0.4) 350ms;
}

[data-lamp='on'] .hanging {
  translate: none;
  transition: translate 700ms cubic-bezier(0.2, 0.7, 0.3, 1);
  animation: lamp-swing 2600ms ease-in-out;
}

/* Reduced motion: it fades in place. */
[data-calm] .hanging {
  translate: none;
  opacity: 0;
  transition: opacity 300ms ease;
  animation: none;
}
[data-calm][data-lamp='on'] .hanging {
  opacity: 1;
}

.cable {
  fill: none;
  stroke: var(--muted-foreground);
  stroke-width: 1;
}

.shade {
  fill: var(--turtle-shell);
}

.shade-light {
  fill: none;
  stroke: var(--turtle-shell-light);
  stroke-width: 1.4;
  stroke-linecap: round;
}

.bulb {
  fill: var(--muted-foreground);
  opacity: 0.45;
  transition:
    fill 200ms ease,
    opacity 200ms ease;
}

[data-lamp='on'] .bulb {
  fill: var(--lamp-light);
  opacity: 1;
  transition-delay: 250ms;
}

.beam {
  position: absolute;
  top: 47px;
  left: 50%;
  /* Reaches below the ground, so its foot stays cut level while it swings. */
  width: 300px;
  height: 133px;
  background: linear-gradient(to bottom, var(--lamp-light), transparent 95px);
  clip-path: polygon(45.9% 0, 54.1% 0, 100% 100%, 0 100%);
  opacity: 0;
  transform: translateX(-50%);
  transition: opacity 500ms ease;
}

/* It lights up on its way down. */
[data-lamp='on'] .beam {
  opacity: 0.45;
  transition-delay: 250ms;
}
.dark [data-lamp='on'] .beam {
  opacity: 0.3;
}

/* Behind the turtle, whose empty corners let the click through to it. */
.turtle-place {
  pointer-events: none;
}
.turtle-place :deep([data-slot='turtle-shell']) {
  pointer-events: visiblePainted;
}

.switch {
  --away: right;
  --switch-case: oklch(0.97 0.004 90);
  --switch-side: oklch(0.82 0.006 90);
  --switch-edge: oklch(0.62 0.008 90);
  --switch-rocker: oklch(0.91 0.005 90);
  --switch-mark: oklch(0.45 0.01 90);
  --switch-lit: oklch(0.62 0.19 32);

  position: absolute;
  bottom: 0;
  left: calc(50% + 86px);
  pointer-events: none;
  cursor: pointer;
  transform: translateX(-50%);
}
.dark .switch {
  --switch-case: oklch(0.23 0.004 90);
  --switch-side: oklch(0.14 0.003 90);
  --switch-edge: oklch(0.46 0.006 90);
  --switch-rocker: oklch(0.3 0.005 90);
  --switch-mark: oklch(0.72 0.008 90);
  --switch-lit: var(--lamp-light);
}
.switch[data-side='left'] {
  --away: left;
  left: calc(50% - 86px);
}
@property --reveal {
  syntax: '<length>';
  inherits: false;
  initial-value: 20px;
}
.switch svg {
  opacity: 0;
  /* Around the pointer, and the cable fades out at both ends. */
  mask-image:
    radial-gradient(
      circle var(--reveal) at var(--pointer-x, 0px) var(--pointer-y, 0px),
      #000 35%,
      transparent
    ),
    linear-gradient(to var(--away), transparent, #000 16% 78%, transparent);
  mask-composite: intersect;
  /* The circle closes once the switch has faded out. */
  transition:
    opacity 600ms ease,
    --reveal 0s 600ms;
}

:is([data-switch='hint'], [data-switch='shown']) .switch {
  pointer-events: auto;
}
[data-switch='hint'] .switch svg {
  opacity: 0.6;
  transition: opacity 300ms ease;
}
[data-switch='shown'] .switch svg {
  --reveal: 280px;
  opacity: 1;
  transition:
    opacity 700ms ease,
    --reveal 900ms ease-in;
}

.switch[data-side='left'] .switch-body {
  transform: scaleX(-1);
  transform-origin: 48px 0;
}
.switch-cable {
  fill: none;
  stroke: var(--switch-edge);
  stroke-width: 1.8;
}
.switch-sleeve,
.switch-side {
  fill: var(--switch-side);
  stroke: var(--switch-edge);
  stroke-width: 0.8;
}
.switch-case {
  fill: var(--switch-case);
  stroke: var(--switch-edge);
  stroke-width: 0.8;
}
.switch-well {
  fill: var(--switch-edge);
}
.switch-rocker {
  fill: var(--switch-rocker);
}
/* The half that is pushed in lies in the shade. */
.switch-pressed {
  fill: var(--switch-side);
  transition: translate 90ms ease;
}
[data-lamp='on'] .switch-pressed {
  translate: 10px 0;
}
.switch-mark {
  fill: none;
  stroke: var(--switch-mark);
  stroke-width: 1;
  stroke-linecap: round;
}
[data-lamp='on'] .switch-mark-on {
  stroke: var(--switch-lit);
  stroke-width: 1.6;
}

.leaf {
  position: absolute;
  bottom: 2px;
  width: 18px;
  height: 12px;
  margin-left: -9px;
  animation: leaf-fall 900ms cubic-bezier(0.4, 0, 0.7, 1);
}

.leaf-blade {
  fill: var(--turtle-leaf);
}

.leaf-vein {
  fill: none;
  stroke: var(--turtle-leaf-vein);
  stroke-width: 0.8;
  stroke-linecap: round;
}

/* In step with the four bites of the mascot. */
.leaf-eaten {
  animation: leaf-eaten 1920ms steps(4, end) 700ms forwards;
  transform-origin: bottom;
}

@keyframes lamp-swing {
  0%,
  100% {
    rotate: 0deg;
  }
  25% {
    rotate: 4deg;
  }
  50% {
    rotate: -2.5deg;
  }
  75% {
    rotate: 1deg;
  }
}

@keyframes leaf-fall {
  0% {
    opacity: 0;
    transform: translate(6px, -96px) rotate(-40deg);
  }
  35% {
    opacity: 1;
    transform: translate(-6px, -62px) rotate(25deg);
  }
  70% {
    transform: translate(5px, -26px) rotate(-18deg);
  }
  100% {
    transform: none;
  }
}

@keyframes leaf-eaten {
  to {
    transform: scale(0);
  }
}
</style>
