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
    :data-lamp="lampOn ? 'on' : 'off'"
    :data-feedable="!isReducedMotion"
    aria-hidden="true"
    data-slot="turtle-terrarium"
    @click="dropLeaf"
  >
    <div class="beam" />

    <!-- eslint-disable-next-line vuejs-accessibility/click-events-have-key-events, vuejs-accessibility/no-static-element-interactions -->
    <div class="lamp group" data-slot="turtle-lamp" @click.stop="lampOn = !lampOn">
      <svg viewBox="0 0 44 64" class="h-16 w-11 overflow-visible" focusable="false">
        <path class="cable" d="M22 0 L22 36" />
        <path class="bulb" d="M17.5 47 a4.5 4.5 0 0 0 9 0 Z" />
        <path
          class="shade"
          d="M19 35.5 h6 l1 2.5 c5 1.2 8 4.6 8.4 9 H9.6 c.4 -4.4 3.4 -7.8 8.4 -9 Z"
        />
        <path class="shade-light" d="M18.6 39.4 c-3 1.2 -4.8 3 -5.6 5.4" />
        <g class="cord transition-transform duration-150 group-active:translate-y-1">
          <path class="cable" d="M31 46 L31 56" />
          <circle class="knob" cx="31" cy="57.5" r="2" />
        </g>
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

    <div class="relative" :data-facing="facing" :style="{ transform: `translateX(${position}px)` }">
      <TurtleMascot
        v-model:hidden="hidden"
        :class="['turtle-body', dusk && 'dusk', facing === 'right' && '-scale-x-100']"
        :mirrored="facing === 'right'"
        :mood
        :busy="errand"
        @eaten="finish"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useDark, useIntervalFn } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { cn } from '@/Utils/Shadcn/utils';

import { easeFromCurrent } from './easeFromCurrent';
import { turtleMood } from './turtle';
import TurtleMascot from './TurtleMascot.vue';
import { useTurtleFeeding } from './useTurtleFeeding';

/**
 * The turtle of an `EmptyState` and its small world. It sleeps in the dark theme until its lamp is
 * lit, is drowsy late and yawns early, and walks over to lettuce leaves dropped by clicking beside it.
 * The lamp hangs from the top edge of the box, so the space above the turtle belongs to the scene.
 */
const props = defineProps<{
  class?: HTMLAttributes['class'];
  /** The hour of the day, in place of the clock. */
  hour?: number;
}>();

const scene = useTemplateRef<HTMLElement>('scene');
const { isReducedMotion } = useAccessibilityPreferences();
const dark = useDark();
const currentHour = ref(new Date().getHours());
useIntervalFn(() => {
  currentHour.value = new Date().getHours();
}, 60_000);

const lampOn = ref(false);
const hidden = ref(false);

/** Unlit in the dark theme, the turtle keeps to the dusk. */
const dusk = computed(() => dark.value && !lampOn.value);
watch(dusk, async () => {
  if (isReducedMotion.value) return;

  const light = easeFromCurrent(scene.value?.querySelectorAll('.turtle-body') ?? [], 'filter');
  await nextTick();
  light({ duration: 900 });
});

const mood = computed(() =>
  turtleMood({
    lampOn: lampOn.value,
    dark: dark.value,
    hour: props.hour ?? currentHour.value,
  }),
);

const { leaves, eatingId, errand, position, facing, feed, finish } = useTurtleFeeding(hidden);

/** Keeps the leaves inside the scene. */
const EDGE = 12;

function dropLeaf(event: MouseEvent) {
  const box = scene.value?.getBoundingClientRect();
  if (!box?.width || !scene.value || isReducedMotion.value) return;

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

.lamp {
  position: absolute;
  top: var(--lamp-top);
  left: 50%;
  z-index: 1;
  /* What the higher phone position pushes above the box. */
  clip-path: inset(calc(-1 * var(--lamp-top)) 0 0 0);
  cursor: pointer;
  transform: translateX(-50%);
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

.knob {
  fill: var(--turtle-ear);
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
}

.beam {
  position: absolute;
  top: calc(var(--lamp-top) + 47px);
  bottom: 0;
  left: 50%;
  width: 11rem;
  pointer-events: none;
  background: linear-gradient(to bottom, var(--lamp-light), transparent 130%);
  clip-path: polygon(43% 0, 57% 0, 100% 100%, 0 100%);
  opacity: 0;
  transform: translateX(-50%);
  transition: opacity 500ms ease;
}

[data-lamp='on'] .beam {
  opacity: 0.45;
}
.dark [data-lamp='on'] .beam {
  opacity: 0.3;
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
