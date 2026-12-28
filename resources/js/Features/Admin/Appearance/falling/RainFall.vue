<template>
  <canvas
    v-if="intensity > 0 && !isReducedMotion"
    ref="canvas"
    class="pointer-events-none absolute inset-0 h-full w-full"
    aria-hidden="true"
    data-slot="rain-fall"
  />
</template>

<script setup lang="ts">
import { ref } from 'vue';

import { particleCount, useFallingCanvas, type FallingParticle } from './useFallingCanvas';

const props = withDefaults(
  defineProps<{
    /** 0 none, 1 light, 2 moderate, 3 heavy — as the weather reports it. */
    intensity: number;
    /** Wind in m/s; it slants the rain. */
    wind?: number;
    /** Share of the drops to draw: a working page gets fewer. */
    density?: number;
  }>(),
  {
    wind: 0,
    density: 1,
  },
);

interface Drop extends FallingParticle {
  /** 0 far, 1 near: near drops are longer, faster and clearer. */
  depth: number;
}

const DROPS = [0, 30, 65, 115] as const;
/** Past this the rain would fly sideways across the text. */
const MAX_SLANT = 0.35;

const canvas = ref<HTMLCanvasElement | null>(null);

const { isReducedMotion } = useFallingCanvas<Drop>(canvas, {
  target: () => particleCount(DROPS, props.intensity, props.density),
  create: () => ({ depth: Math.random() }),
  step: (context, drop, dt) => {
    const speed = 280 + drop.depth * 200;
    const slant = Math.min(MAX_SLANT, props.wind * 0.03);
    const length = 8 + drop.depth * 10;
    drop.y += speed * dt;
    drop.x += speed * slant * dt;
    context.globalAlpha = 0.12 + drop.depth * 0.18;
    context.lineWidth = 0.8 + drop.depth * 0.5;
    context.beginPath();
    context.moveTo(drop.x, drop.y);
    context.lineTo(drop.x - length * slant, drop.y - length);
    context.stroke();
  },
  colour: '--season-rain',
  margin: 20,
});
</script>
