<template>
  <canvas
    v-if="intensity > 0 && !isReducedMotion"
    ref="canvas"
    class="pointer-events-none absolute inset-0 h-full w-full"
    aria-hidden="true"
    data-slot="snow-fall"
  />
</template>

<script setup lang="ts">
import { ref } from 'vue';

import { particleCount, useFallingCanvas, type FallingParticle } from './useFallingCanvas';

const props = withDefaults(
  defineProps<{
    /** 0 none, 1 light, 2 moderate, 3 heavy — as the weather reports it. */
    intensity: number;
    /** Wind in m/s; flakes drift sideways with it. */
    wind?: number;
    /** Share of the flakes to draw: a working page gets fewer than the tree. */
    density?: number;
    /** Start with an empty sky that fills from the top, instead of flakes already all over. */
    fromTop?: boolean;
  }>(),
  {
    wind: 0,
    density: 1,
  },
);

interface Flake extends FallingParticle {
  radius: number;
  speed: number;
  phase: number;
}

const FLAKES = [0, 45, 110, 200] as const;

const canvas = ref<HTMLCanvasElement | null>(null);

const { isReducedMotion } = useFallingCanvas<Flake>(canvas, {
  target: () => particleCount(FLAKES, props.intensity, props.density),
  create: () => ({
    radius: 0.8 + Math.random() * 2,
    speed: 25 + Math.random() * 45,
    phase: Math.random() * Math.PI * 2,
  }),
  step: (context, flake, dt, time) => {
    // Bigger flakes are nearer: they fall faster and drift further in the wind.
    flake.y += flake.speed * (0.6 + flake.radius * 0.25) * dt;
    flake.x +=
      (props.wind * 6 * (0.5 + flake.radius * 0.3) + Math.sin(time / 900 + flake.phase) * 8) * dt;
    context.globalAlpha = 0.35 + flake.radius * 0.18;
    context.beginPath();
    context.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2);
    context.fill();
  },
  colour: '--season-snowflake',
  margin: 4,
  fromTop: () => props.fromTop,
});
</script>
