<template>
  <div :class="['relative', fill ? 'h-full w-full' : undefined]" data-slot="season-tree">
    <svg
      ref="svg"
      :viewBox="`0 0 ${TREE_VIEWBOX.width} ${TREE_VIEWBOX.height}`"
      :role="$slots.default ? 'group' : 'img'"
      :aria-label="label"
      :class="['block outline-none', fill ? 'h-full w-full' : 'h-auto w-full']"
      @pointerenter="onPointerEnter"
      @pointermove="onPointerMove"
      @pointerleave="onPointerLeave"
    >
      <TreeSaulute :shape :rotation />
      <FirTree :shape :rotation :snow :tiers />
      <g ref="layer" data-slot="ornament-layer">
        <defs>
          <!-- Each front layer hides what hangs behind it: a tucked ornament's string and top. -->
          <mask
            v-for="tier in tiers"
            :id="`${uid}-cover-${tier.index}`"
            :key="tier.index"
            maskUnits="userSpaceOnUse"
            x="0"
            y="0"
            :width="TREE_VIEWBOX.width"
            :height="TREE_VIEWBOX.height"
          >
            <rect :width="TREE_VIEWBOX.width" :height="TREE_VIEWBOX.height" fill="white" />
            <path :d="tier.path" fill="black" />
          </mask>
        </defs>
        <slot :project :unproject :rotation :cover-mask />
      </g>
    </svg>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { projectOnCone, unprojectFromCone } from './coneProjection';
import { firTiers, threadCoverTier } from './firGeometry';
import FirTree from './FirTree.vue';
import TreeSaulute from './TreeSaulute.vue';
import { TREE_VIEWBOX, treeShape, type Point } from './treeShape';

const props = withDefaults(
  defineProps<{
    label: string;
    /** The tree turns a little toward the pointer. */
    sway?: boolean;
    /** The tree turns slowly on its own. */
    spin?: boolean;
    /** Fill the parent's height instead of following the width. */
    fill?: boolean;
    /** Snow settled on the branches, 0–1 (the season's progress). */
    snow?: number;
  }>(),
  {
    sway: false,
    spin: false,
    fill: false,
    snow: 0,
  },
);

const emit = defineEmits<{
  pointermove: [event: PointerEvent];
}>();

/** How far the pointer can turn the tree each way, in radians (~20°). */
const MAX_SWAY = 0.35;

const shape = treeShape();
const svg = useTemplateRef<SVGSVGElement>('svg');
const layer = useTemplateRef<SVGGElement>('layer');
const { isReducedMotion } = useAccessibilityPreferences();

const swayOffset = ref(0);
const rotation = ref(0);
let spun = 0;

/**
 * Measured once per hover, not per move: reading layout right after a frame changed the tree forces a
 * synchronous layout. Scrolling and resizing move the tree, and so does zooming, which the stage reports.
 */
let box: DOMRect | null = null;
const dropBox = () => {
  box = null;
};
let resizes: ResizeObserver | null = null;
const watchLayout = () => {
  if (resizes || typeof ResizeObserver === 'undefined' || !svg.value) {
    return;
  }
  resizes = new ResizeObserver(dropBox);
  resizes.observe(svg.value);
  window.addEventListener('scroll', dropBox, { capture: true, passive: true });
  window.addEventListener('resize', dropBox);
};
const onPointerEnter = () => {
  dropBox();
  watchLayout();
};

/** Only a hovering mouse turns the tree: a pan, pinch or drag would redraw every branch on each move. */
const turnsTree = (event: PointerEvent) =>
  props.sway && event.pointerType === 'mouse' && event.buttons === 0;

const onPointerMove = (event: PointerEvent) => {
  emit('pointermove', event);
  if (!turnsTree(event)) {
    return;
  }
  box ??= svg.value?.getBoundingClientRect() ?? null;
  // A hidden tree has no width to turn across, and dividing by it would never let the turn settle.
  if (!box || box.width === 0) {
    box = null;
    return;
  }
  const across = ((event.clientX - box.left) / box.width) * 2 - 1;
  swayOffset.value = Math.max(-1, Math.min(1, across)) * MAX_SWAY;
  start();
};

const uid = useId();
const tiers = computed(() => firTiers(shape, undefined, rotation.value));

/** The mask of the branches an ornament hangs behind, if it is tucked under a layer. */
const coverMask = (rest: Point, length: number): string | undefined => {
  const index = threadCoverTier(shape, rest, length);
  return index === null ? undefined : `url(#${uid}-cover-${index})`;
};

const project = (rest: Point) => projectOnCone(shape, rest, rotation.value);
const unproject = (seen: Point) => unprojectFromCone(shape, seen, rotation.value);

/** Close enough to rest (~0.06°): every turn re-renders the tree and all its ornaments, so it stops here. */
const SETTLED = 0.001;

let frame: number | null = null;
let lastTime = 0;

const tick = (time: number) => {
  const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 0;
  lastTime = time;

  // With reduced motion the tree stands still, so there is nothing to draw.
  if (isReducedMotion.value) {
    frame = null;
    lastTime = 0;
    return;
  }
  if (props.spin) {
    spun += dt * 0.25;
  }
  // Ease toward the pointer so the tree turns smoothly instead of snapping.
  const target = spun + swayOffset.value;
  const gap = target - rotation.value;
  if (!props.spin && Math.abs(gap) < SETTLED) {
    // At rest: settle exactly and stop asking for frames until the pointer moves again.
    rotation.value = target;
    frame = null;
    lastTime = 0;
    return;
  }
  rotation.value += gap * Math.min(1, dt * 4);
  frame = requestAnimationFrame(tick);
};

const start = () => {
  if (
    (props.sway || props.spin) &&
    frame === null &&
    typeof requestAnimationFrame !== 'undefined'
  ) {
    frame = requestAnimationFrame(tick);
  }
};

const onPointerLeave = (event: PointerEvent) => {
  // Any mouse leaving turns it back, button held or not: a drag that ends outside would leave it tilted.
  if (!props.sway || event.pointerType !== 'mouse') {
    return;
  }
  swayOffset.value = 0;
  start();
};

onMounted(start);
// Switched off mid-turn: ease back to facing front.
watch(
  () => props.sway,
  (sway) => {
    if (!sway) {
      swayOffset.value = 0;
      start();
    }
  },
);

onBeforeUnmount(() => {
  resizes?.disconnect();
  if (resizes) {
    window.removeEventListener('scroll', dropBox, { capture: true });
    window.removeEventListener('resize', dropBox);
  }
  if (frame !== null) {
    cancelAnimationFrame(frame);
  }
});

defineExpose({ svg, layer, rotation, project, unproject, coverMask, dropBox });
</script>
