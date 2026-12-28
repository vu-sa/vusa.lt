<template>
  <!-- A wooden keepsake box with your ornament peeking out; opening it opens the collection. -->
  <!-- The whole box lifts when pointed at, and stays up while the collection is open. -->
  <svg
    viewBox="0 0 200 170"
    :class="[
      'block overflow-visible transition-transform duration-300 ease-out motion-reduce:transition-none',
      open ? '-translate-y-1.5' : 'group-hover:-translate-y-1 group-focus-visible:-translate-y-1',
    ]"
    aria-hidden="true"
    data-slot="ornament-box-drawing"
  >
    <defs>
      <linearGradient :id="`${uid}-front`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-trunk)" />
        <stop offset="100%" style="stop-color: var(--season-bark)" />
      </linearGradient>
      <linearGradient :id="`${uid}-inside`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-bark)" />
        <stop offset="100%" style="stop-color: var(--season-bark); stop-opacity: 0.85" />
      </linearGradient>
      <pattern :id="`${uid}-rombas`" width="16" height="12" patternUnits="userSpaceOnUse" x="4">
        <path
          d="M8 1 L14 6 L8 11 L2 6 Z"
          fill="none"
          style="stroke: var(--season-straw-light)"
          stroke-width="1.3"
        />
        <path
          d="M0 6 L2 6 M14 6 L16 6"
          style="stroke: var(--season-straw-light)"
          stroke-width="1.3"
        />
      </pattern>
    </defs>

    <!-- The lid, lifted and leaning back. -->
    <g data-slot="ornament-box-lid">
      <path
        d="M 42 66 L 158 66 L 168 20 L 52 20 Z"
        style="fill: var(--season-trunk); stroke: var(--season-straw-shade)"
        stroke-width="1.2"
        stroke-linejoin="round"
      />
      <path d="M 52 20 L 168 20 L 170 13 L 54 13 Z" style="fill: var(--season-bark)" />
      <rect
        x="54"
        y="38"
        width="108"
        height="10"
        :fill="`url(#${uid}-rombas)`"
        opacity="0.7"
        transform="skewX(-12) translate(8 0)"
      />
    </g>

    <!-- Inside, then the ornament sitting in its straw, then the front that hides its lower half. -->
    <path d="M 40 66 L 160 66 L 176 86 L 24 86 Z" :fill="`url(#${uid}-inside)`" />
    <g data-slot="ornament-box-ornament">
      <svg x="56" y="34" width="88" height="110" viewBox="-40 0 80 100" overflow="visible">
        <TreeOrnament
          :anchor="{ x: 0, y: 0 }"
          :thread="6"
          :kind
          :color="color ?? BULB_SWATCHES[0]"
          :second-color="secondColor ?? undefined"
          :finish
          :cord
          :spin="0.5"
          :radius="kind === 'straw-garden' ? 28 : 26"
        />
      </svg>
    </g>
    <path
      d="M 30 86 q 10 -7 20 -1 q 10 -8 22 0 q 12 -7 24 -1 q 12 -8 26 0 q 12 -7 24 -1 q 10 -6 22 3"
      fill="none"
      style="stroke: var(--season-straw)"
      stroke-width="2.2"
      stroke-linecap="round"
    />

    <rect
      x="24"
      y="86"
      width="152"
      height="66"
      :fill="`url(#${uid}-front)`"
      style="stroke: var(--season-straw-shade)"
      stroke-width="1.2"
    />
    <rect
      x="24"
      y="86"
      width="152"
      height="4"
      style="fill: var(--season-straw-shade)"
      opacity="0.55"
    />
    <rect x="24" y="110" width="152" height="12" :fill="`url(#${uid}-rombas)`" />
    <line
      x1="24"
      y1="108"
      x2="176"
      y2="108"
      style="stroke: var(--season-straw-light)"
      stroke-width="0.8"
      opacity="0.6"
    />
    <line
      x1="24"
      y1="124"
      x2="176"
      y2="124"
      style="stroke: var(--season-straw-light)"
      stroke-width="0.8"
      opacity="0.6"
    />
    <ellipse
      cx="100"
      cy="156"
      rx="84"
      ry="5"
      style="fill: var(--season-fir-shadow)"
      opacity="0.25"
    />
  </svg>
</template>

<script setup lang="ts">
import { useId } from 'vue';

import type { OrnamentCord, OrnamentFinish } from '../ornament/premium';
import TreeOrnament from '../ornament/TreeOrnament.vue';
import { BULB_SWATCHES, type OrnamentKind } from '../ornament/types';

withDefaults(
  defineProps<{
    kind: OrnamentKind;
    color: string | null;
    secondColor?: string | null;
    finish?: OrnamentFinish;
    cord?: OrnamentCord;
    /** The collection is open: the box stays lifted. */
    open?: boolean;
  }>(),
  {
    secondColor: null,
    finish: 'plywood',
    cord: 'twine',
    open: false,
  },
);

const uid = useId();
</script>
