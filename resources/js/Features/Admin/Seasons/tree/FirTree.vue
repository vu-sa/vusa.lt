<template>
  <g data-slot="fir-tree">
    <defs>
      <linearGradient :id="`${uid}-tier`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-fir-deep)" />
        <stop offset="55%" style="stop-color: var(--season-fir-mid)" />
        <stop offset="100%" style="stop-color: var(--season-fir-light)" />
      </linearGradient>
      <!-- Lighter just left of centre, darker toward both edges: each layer reads as round. -->
      <linearGradient :id="`${uid}-sheen`" x1="0" y1="0" x2="1" y2="0">
        <stop offset="0%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0.5" />
        <stop offset="38%" style="stop-color: var(--season-fir-light); stop-opacity: 0.3" />
        <stop offset="60%" style="stop-color: var(--season-fir-light); stop-opacity: 0" />
        <stop offset="100%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0.6" />
      </linearGradient>
      <linearGradient :id="`${uid}-trunk`" x1="0" y1="0" x2="1" y2="0">
        <stop offset="0%" style="stop-color: var(--season-bark)" />
        <stop offset="35%" style="stop-color: var(--season-trunk)" />
        <stop offset="100%" style="stop-color: var(--season-bark)" />
      </linearGradient>
      <linearGradient :id="`${uid}-trunk-shade`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0.6" />
        <stop offset="70%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0" />
      </linearGradient>
      <!-- The canopy shades the snow next to the trunk; it only catches the light further out. -->
      <radialGradient :id="`${uid}-ground-snow`">
        <stop offset="0%" style="stop-color: var(--season-snow-shade); stop-opacity: 0.85" />
        <stop offset="55%" style="stop-color: var(--season-snow-shade); stop-opacity: 0.6" />
        <stop offset="80%" style="stop-color: var(--season-snow); stop-opacity: 0.35" />
        <stop offset="100%" style="stop-color: var(--season-snow); stop-opacity: 0" />
      </radialGradient>
      <!-- Snow on the branches: never pure white, lit on top and greyer underneath. -->
      <linearGradient :id="`${uid}-snow`" x1="0" y1="0" x2="0" y2="1">
        <stop
          offset="0%"
          style="stop-color: color-mix(in oklch, var(--season-snow) 90%, var(--season-snow-shade))"
        />
        <stop
          offset="55%"
          style="stop-color: color-mix(in oklch, var(--season-snow) 62%, var(--season-snow-shade))"
        />
        <stop
          offset="100%"
          style="stop-color: color-mix(in oklch, var(--season-snow) 30%, var(--season-snow-shade))"
        />
      </linearGradient>
      <!-- As the season's snow settles, the fir cools to a spruce blue-green, icy where the light catches. -->
      <linearGradient :id="`${uid}-frost`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-fir-frost-light)" />
        <stop offset="40%" style="stop-color: var(--season-fir-frost)" />
        <stop offset="100%" style="stop-color: var(--season-fir-frost)" />
      </linearGradient>
      <!-- The lit top of each clump, so it reads as a lump of snow rather than a flat cover. -->
      <linearGradient :id="`${uid}-snow-cap`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-snow)" />
        <stop
          offset="100%"
          style="stop-color: color-mix(in oklch, var(--season-snow) 88%, var(--season-snow-shade))"
        />
      </linearGradient>
      <radialGradient :id="`${uid}-ground`">
        <stop offset="0%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0.35" />
        <stop offset="100%" style="stop-color: var(--season-fir-shadow); stop-opacity: 0" />
      </radialGradient>
    </defs>

    <ellipse
      :cx="shape.centerX"
      :cy="shape.ground.y"
      :rx="shape.ground.halfWidth"
      :ry="18"
      :fill="`url(#${uid}-ground)`"
    />
    <!-- Snow gathering round the trunk as the season goes on. -->
    <ellipse
      v-if="snow > 0"
      :cx="shape.centerX"
      :cy="shape.ground.y - 2"
      :rx="shape.ground.halfWidth * (0.55 + snow * 0.45)"
      :ry="5 + snow * 9"
      :fill="`url(#${uid}-ground-snow)`"
      :fill-opacity="0.3 + snow * 0.4"
      class="dark:opacity-50"
    />
    <rect v-bind="shape.trunk" :fill="`url(#${uid}-trunk)`" />
    <path
      :d="trunk.bark"
      fill="none"
      style="stroke: var(--season-bark)"
      stroke-opacity="0.7"
      stroke-width="1.5"
      vector-effect="non-scaling-stroke"
    />
    <!-- The skirt's shadow falling on the top of the trunk, fading downward. -->
    <rect v-bind="shape.trunk" :fill="`url(#${uid}-trunk-shade)`" />

    <g v-for="tier in tiersBottomUp" :key="tier.index">
      <path :d="tier.backPath" style="fill: var(--season-fir-deep)" />
      <path
        v-if="frost > 0"
        :d="tier.backPath"
        :fill="`url(#${uid}-frost)`"
        :fill-opacity="frost * 0.6"
      />
      <!-- Two offset copies stand in for a blur: a cheap soft shadow, clipped to the layer below. -->
      <g
        v-if="tier.index < shape.tiers.length - 1"
        :clip-path="`url(#${uid}-clip-${tier.index + 1})`"
      >
        <path
          :d="tier.path"
          :transform="`translate(0 ${shadowOffset(tier.index) * 1.8})`"
          style="fill: var(--season-fir-shadow)"
          fill-opacity="0.16"
        />
        <path
          :d="tier.path"
          :transform="`translate(0 ${shadowOffset(tier.index)})`"
          style="fill: var(--season-fir-shadow)"
          fill-opacity="0.28"
        />
      </g>
      <clipPath :id="`${uid}-clip-${tier.index}`">
        <path :d="tier.path" />
      </clipPath>
      <path :d="tier.path" :fill="`url(#${uid}-tier)`" />
      <path :d="tier.path" :fill="`url(#${uid}-sheen)`" />
      <path
        v-if="frost > 0"
        :d="tier.path"
        :fill="`url(#${uid}-frost)`"
        :fill-opacity="frost"
        data-slot="fir-frost"
      />
      <path
        :clip-path="`url(#${uid}-clip-${tier.index})`"
        :d="tier.needles"
        fill="none"
        style="stroke: var(--season-fir-needle)"
        stroke-opacity="0.32"
        stroke-width="1"
        vector-effect="non-scaling-stroke"
      />
      <path
        :clip-path="`url(#${uid}-clip-${tier.index})`"
        :d="tier.tufts"
        fill="none"
        style="stroke: var(--season-fir-needle)"
        stroke-opacity="0.22"
        stroke-width="1"
        vector-effect="non-scaling-stroke"
      />
      <!-- Snow on this layer's branches; the layer above, drawn next, covers what it overhangs. -->
      <g v-if="snowByTier.get(tier.index)" data-slot="fir-snow">
        <g
          v-for="(clump, k) in snowByTier.get(tier.index)"
          :key="k"
          :opacity="clump.opacity < 1 ? clump.opacity : undefined"
        >
          <path
            :d="clump.d"
            transform="translate(0 2.5)"
            style="fill: var(--season-snow-shade)"
            fill-opacity="0.8"
          />
          <path :d="clump.d" :fill="`url(#${uid}-snow)`" />
          <path v-if="clump.cap" :d="clump.cap" :fill="`url(#${uid}-snow-cap)`" />
        </g>
      </g>
    </g>
  </g>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

import { type FirTier, firSnow, firTiers, firTrunk } from './firGeometry';
import type { TreeShape } from './treeShape';

const props = withDefaults(
  defineProps<{
    shape: TreeShape;
    seed?: number;
    /** Radians the tree has turned about its trunk. */
    rotation?: number;
    /** How much snow has settled, 0 (none) to 1 (the season's end). */
    snow?: number;
    /** Tiers already laid out for this rotation, when the caller needs them too. */
    tiers?: FirTier[];
  }>(),
  {
    seed: undefined,
    rotation: 0,
    snow: 0,
    tiers: undefined,
  },
);

const uid = useId();

// Upper tiers paint last so their skirts — and the shadows under them — cover the tiers below.
const tiers = computed(() => props.tiers ?? firTiers(props.shape, props.seed, props.rotation));
const tiersBottomUp = computed(() => [...tiers.value].reverse());
const snowByTier = computed(() => firSnow(props.shape, tiers.value, props.snow));
const trunk = computed(() => firTrunk(props.shape, props.seed, props.rotation));
/** How far the fir has turned toward its frosted colour; it stays a green tree. */
const frost = computed(() => Math.min(1, Math.max(0, props.snow)) * 0.35);

const shadowOffset = (index: number): number => {
  const tier = props.shape.tiers[index];
  return tier ? (tier.bottomY - tier.top.y) * 0.06 : 0;
};
</script>
