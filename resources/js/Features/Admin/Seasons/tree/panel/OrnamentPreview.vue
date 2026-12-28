<template>
  <!-- Overflow shows: a bauble's night glow is meant to spill past the tile, not be cut off by it. -->
  <svg :viewBox class="pointer-events-none block overflow-visible" aria-hidden="true">
    <g ref="body">
      <TreeOrnament
        :anchor="{ x: 0, y: 0 }"
        :thread="0"
        :kind
        :color="color ?? BULB_SWATCHES[0]"
        :second-color="secondColor ?? undefined"
        :spin
        :finish
        :radius="24"
      />
    </g>
  </svg>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import type { OrnamentFinish } from '../ornament/premium';
import TreeOrnament from '../ornament/TreeOrnament.vue';
import { BULB_SWATCHES, type OrnamentKind } from '../ornament/types';

const props = withDefaults(
  defineProps<{
    kind: OrnamentKind;
    color?: string | null;
    secondColor?: string | null;
    spin?: number;
    finish?: OrnamentFinish;
  }>(),
  {
    color: null,
    secondColor: null,
    finish: 'plywood',
    spin: 0.5,
  },
);

const PAD = 3;

// Until measured (and in jsdom, which cannot measure), a box that fits most ornaments.
const viewBox = ref('-34 -4 68 68');
const body = ref<SVGGElement | null>(null);

/**
 * Fits the drawing itself, so every kind sits centred and equally large in its tile. The night
 * glow, clip shapes and anything clipped are left out: they would shrink some ornaments for nothing.
 */
const fit = async () => {
  await nextTick();
  const root = body.value;
  const toRoot = root?.getScreenCTM?.()?.inverse();
  if (!root || !toRoot) {
    return;
  }
  let [minX, minY, maxX, maxY] = [Infinity, Infinity, -Infinity, -Infinity];
  for (const shape of root.querySelectorAll<SVGGraphicsElement>(
    'path, circle, ellipse, rect, line, polygon',
  )) {
    // Clipped shapes (a sheen, facets, grain) reach past the outline that holds them; the outline is measured itself.
    if (shape.closest('clipPath, defs, [data-glow], [clip-path]')) {
      continue;
    }
    const box = shape.getBBox();
    const matrix = shape.getScreenCTM();
    if (!matrix || (box.width === 0 && box.height === 0)) {
      continue;
    }
    const local = toRoot.multiply(matrix);
    for (const [x, y] of [
      [box.x, box.y],
      [box.x + box.width, box.y],
      [box.x, box.y + box.height],
      [box.x + box.width, box.y + box.height],
    ] as const) {
      const point = new DOMPoint(x, y).matrixTransform(local);
      minX = Math.min(minX, point.x);
      minY = Math.min(minY, point.y);
      maxX = Math.max(maxX, point.x);
      maxY = Math.max(maxY, point.y);
    }
  }
  if (Number.isFinite(minX)) {
    viewBox.value = `${minX - PAD} ${minY - PAD} ${maxX - minX + PAD * 2} ${maxY - minY + PAD * 2}`;
  }
};

let observer: MutationObserver | null = null;

onMounted(() => {
  void fit();
  // Async children (LogoOrnament, VusaSealDecal) arrive after first mount on cold cache; re-fit once they render.
  if (body.value && typeof MutationObserver !== 'undefined') {
    observer = new MutationObserver(() => {
      void fit();
    });
    observer.observe(body.value, { childList: true, subtree: true });
  }
});

onBeforeUnmount(() => {
  observer?.disconnect();
  observer = null;
});

watch(() => [props.kind, props.finish], fit);
</script>
