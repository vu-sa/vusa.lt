<template>
  <figure class="space-y-4 u-panel p-4" data-slot="beat-monitor">
    <figcaption class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
      <span class="font-semibold tabular-nums" data-slot="beat-tempo">
        {{ tempo ? `${tempo} BPM` : '– BPM' }}
      </span>
      <span class="flex items-center gap-2">
        Aiškumas
        <span class="block h-2 w-28 overflow-hidden rounded-sm bg-muted">
          <span
            class="block h-full origin-left bg-(--plot-a)"
            :style="{ transform: `scaleX(${confidence})` }"
          />
        </span>
      </span>
      <span class="flex items-center gap-2">
        Linksi
        <span
          ref="lamp"
          class="block size-4 rounded-sm bg-brand-amber"
          style="opacity: 0.1"
          aria-hidden="true"
        />
      </span>
    </figcaption>
    <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 text-xs text-muted-foreground">
      <div class="grid grid-rows-3">
        <span v-for="lane in LANES" :key="lane.name" class="self-center">{{ lane.name }}</span>
      </div>
      <canvas ref="canvas" class="h-72 w-full" role="img" aria-label="Garsas ir ritmas" />
    </div>
  </figure>
</template>

<script setup lang="ts">
import { onMounted, ref, useTemplateRef } from 'vue';

import { useEffectFrames } from '@/Composables/useEffectFrames';
import type { MusicFrame, Sound } from '@/Composables/useStartFm';

/**
 * Shows what the turtle hears: three bands of sound scrolling by, the hits found in them, and the lines
 * where the tracker puts the beats. For looking into a song it gets wrong; the app itself doesn't use it.
 */
const props = defineProps<{ read: () => MusicFrame | null }>();

const LANES = [
  { name: 'Būgnas, bosas', color: '--plot-a' },
  { name: 'Balsai, mušamieji', color: '--plot-b' },
  { name: 'Lėkštelės', color: '--plot-c' },
] as const;

/** How much of the past and of the expected beats shows, in ms. */
const PAST = 6000;
const AHEAD = 1000;
/** Decibels below the loudest that still show. */
const RANGE = 45;
/** From here on a rise is drawn as a hit. */
const HIT = 0.25;

const tempo = ref(0);
const confidence = ref(0);
const canvas = useTemplateRef<HTMLCanvasElement>('canvas');
const lamp = useTemplateRef<HTMLElement>('lamp');
let sounds: Sound[] = [];
const loudest = [-Infinity, -Infinity, -Infinity];

const { resume } = useEffectFrames(() => {
  const frame = props.read();
  if (!frame) return;
  if (sounds.length > 0 && frame.now < (sounds.at(-1)?.at ?? 0) - PAST) sounds = [];
  sounds.push(...frame.sounds);
  sounds = sounds.filter(({ at }) => at > frame.now - PAST);
  tempo.value = frame.beat ? Math.round(60_000 / frame.beat.period) : 0;
  confidence.value = Number((frame.beat?.confidence ?? 0).toFixed(2));
  if (lamp.value) lamp.value.style.opacity = (0.1 + 0.9 * frame.light).toFixed(2);
  draw(frame);
});
onMounted(resume);

function draw({ now, beat }: MusicFrame) {
  const element = canvas.value;
  const context = element?.getContext('2d');
  if (!element || !context) return;
  const { clientWidth: width, clientHeight: height } = element;
  const ratio = window.devicePixelRatio || 1;
  if (element.width !== Math.round(width * ratio)) element.width = Math.round(width * ratio);
  if (element.height !== Math.round(height * ratio)) element.height = Math.round(height * ratio);
  context.setTransform(ratio, 0, 0, ratio, 0, 0);
  context.clearRect(0, 0, width, height);

  const style = getComputedStyle(element);
  const xOf = (at: number) => ((at - now + PAST) / (PAST + AHEAD)) * width;
  const lane = height / LANES.length;

  if (beat) {
    context.fillStyle = style.getPropertyValue('--foreground');
    context.globalAlpha = 0.15 + 0.45 * beat.confidence;
    const first = Math.ceil((now - PAST - beat.at) / beat.period);
    for (let at = beat.at + first * beat.period; at < now + AHEAD; at += beat.period) {
      context.fillRect(xOf(at), 0, 1, height);
    }
  }

  LANES.forEach(({ color }, band) => {
    const bottom = (band + 1) * lane - 6;
    const tall = lane - 16;
    context.fillStyle = style.getPropertyValue(color);
    const step = Math.max(1, xOf(10) - xOf(0));
    for (const { at, levels, hits } of sounds) {
      const level = levels[band]!;
      loudest[band] = Math.max(level, loudest[band]! - 0.0005);
      const share = Math.max(0, 1 - (loudest[band]! - level) / RANGE);
      context.globalAlpha = 0.3;
      context.fillRect(xOf(at), bottom - share * tall, step, share * tall);
      if (hits[band]! < HIT) continue;
      context.globalAlpha = hits[band]!;
      context.fillRect(xOf(at), bottom - tall, step, tall);
    }
  });

  context.globalAlpha = 1;
  context.fillStyle = style.getPropertyValue('--brand');
  context.fillRect(xOf(now), 0, 2, height);
}
</script>
