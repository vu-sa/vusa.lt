<template>
  <canvas
    v-if="intensity > 0 && reducedMotion !== 'reduce'"
    ref="canvas"
    class="pointer-events-none absolute inset-0 h-full w-full"
    aria-hidden="true"
    data-slot="snow-fall"
  />
</template>

<script setup lang="ts">
import { useElementSize, usePreferredReducedMotion } from '@vueuse/core';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(defineProps<{
  /** 0 none, 1 light, 2 moderate, 3 heavy — as the weather reports it. */
  intensity: number;
  /** Wind in m/s; flakes drift sideways with it. */
  wind?: number;
  /** Share of the flakes to draw: a working page gets fewer than the tree. */
  density?: number;
  /** Start with an empty sky that fills from the top, instead of flakes already all over. */
  fromTop?: boolean;
}>(), {
  wind: 0,
  density: 1,
});

interface Flake {
  x: number;
  y: number;
  radius: number;
  speed: number;
  phase: number;
}

const FLAKES_PER_INTENSITY = [0, 45, 110, 200] as const;

/** Small soft dots gain nothing from a full Retina canvas, which is four times the pixels to clear and composite. */
const MAX_PIXEL_RATIO = 1.5;
/** How often the flake colour is read again (it follows the theme); reading styles every frame forces a recalc. */
const COLOUR_MS = 2000;

const reducedMotion = usePreferredReducedMotion();
const canvas = ref<HTMLCanvasElement | null>(null);
const { width, height } = useElementSize(canvas, undefined, { box: 'border-box' });

let flakes: Flake[] = [];
let frame: number | null = null;
let lastTime = 0;
let colour = '#ffffff';
let colourReadAt = -Infinity;

/** `scatter` spreads flakes over the sky; `above` staggers them in a band just over it, so they arrive soon but not as one line. */
const spawn = (start: 'scatter' | 'above' | 'edge'): Flake => ({
  x: Math.random() * width.value,
  y: { scatter: Math.random() * height.value, above: -4 - Math.random() * height.value * 0.25, edge: -4 }[start],
  radius: 0.8 + Math.random() * 2,
  speed: 25 + Math.random() * 45,
  phase: Math.random() * Math.PI * 2,
});

const stop = () => {
  if (frame !== null) {
    cancelAnimationFrame(frame);
    frame = null;
  }
  lastTime = 0;
};

const tick = (time: number) => {
  frame = null;
  const element = canvas.value;
  if (!element || width.value === 0 || height.value === 0) {
    stop();
    return;
  }
  const context = element.getContext('2d');
  if (!context) {
    return;
  }
  const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 0;
  lastTime = time;

  const ratio = Math.min(window.devicePixelRatio || 1, MAX_PIXEL_RATIO);
  const pixelWidth = Math.round(width.value * ratio);
  const pixelHeight = Math.round(height.value * ratio);
  if (element.width !== pixelWidth || element.height !== pixelHeight) {
    element.width = pixelWidth;
    element.height = pixelHeight;
  }
  context.setTransform(ratio, 0, 0, ratio, 0, 0);
  context.clearRect(0, 0, width.value, height.value);
  if (time - colourReadAt > COLOUR_MS) {
    colour = getComputedStyle(element).getPropertyValue('--season-snowflake') || '#ffffff';
    colourReadAt = time;
  }
  context.fillStyle = colour;

  const target = Math.round((FLAKES_PER_INTENSITY[Math.min(3, Math.max(0, Math.round(props.intensity)))] ?? 0) * props.density);
  const start = flakes.length === 0 ? (props.fromTop ? 'above' : 'scatter') : 'edge';
  while (flakes.length < target) {
    flakes.push(spawn(start));
  }
  flakes.length = Math.min(flakes.length, target);

  for (const flake of flakes) {
    // Bigger flakes are nearer: they fall faster and drift further in the wind.
    flake.y += flake.speed * (0.6 + flake.radius * 0.25) * dt;
    flake.x += (props.wind * 6 * (0.5 + flake.radius * 0.3) + Math.sin(time / 900 + flake.phase) * 8) * dt;
    if (flake.y > height.value + 4) {
      Object.assign(flake, spawn('edge'));
    }
    if (flake.x > width.value + 4) {
      flake.x = -4;
    }
    else if (flake.x < -4) {
      flake.x = width.value + 4;
    }
    context.globalAlpha = 0.35 + flake.radius * 0.18;
    context.beginPath();
    context.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2);
    context.fill();
  }

  frame = requestAnimationFrame(tick);
};

watch([canvas, width, height], ([element, measuredWidth, measuredHeight]) => {
  flakes = [];
  if (!element || measuredWidth === 0 || measuredHeight === 0) {
    stop();
  }
  else if (frame === null) {
    frame = requestAnimationFrame(tick);
  }
});

onBeforeUnmount(stop);
</script>
