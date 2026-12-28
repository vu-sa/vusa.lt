<template>
  <!-- The advent house in small: today's door lit and numbered, or all doors shut and quiet. -->
  <svg
    viewBox="0 0 100 110"
    class="block overflow-visible"
    aria-hidden="true"
    data-slot="advent-house-icon"
  >
    <path
      d="M6 40 50 6 94 40Z"
      style="fill: var(--season-bark); stroke: var(--season-fir-edge)"
      stroke-width="1.2"
      stroke-linejoin="round"
    />
    <path
      d="M3 42 50 4 97 42 92 45Q88 41 84 45L50 14 16 45Q12 41 8 45Z"
      style="fill: var(--season-snow); stroke: var(--season-snow-shade)"
      stroke-width="1"
    />
    <path
      d="M50 -4 52.4 2 59 2.4 54 6.4 55.6 13 50 9.4 44.4 13 46 6.4 41 2.4 47.6 2Z"
      style="fill: var(--season-straw-light); stroke: var(--season-straw-shade)"
      stroke-width="0.8"
    />
    <rect
      x="12"
      y="40"
      width="76"
      height="62"
      style="fill: var(--season-trunk); stroke: var(--season-bark)"
      stroke-width="1.5"
    />
    <rect
      v-for="(door, i) in DOORS"
      :key="i"
      :x="door.x"
      :y="door.y"
      :width="door.w"
      height="16"
      :style="{ fill: i === 4 && today ? 'var(--season-light)' : PAINTS[i % PAINTS.length] }"
      stroke="rgb(0 0 0 / 0.2)"
      stroke-width="0.8"
      :opacity="i === 4 && today ? 1 : 0.85"
    />
    <text
      v-if="today"
      x="50"
      y="77"
      text-anchor="middle"
      font-size="11"
      font-weight="700"
      style="fill: var(--season-bark)"
      data-slot="advent-house-today"
    >
      {{ today }}
    </text>
    <rect x="8" y="101" width="84" height="6" style="fill: var(--season-bark)" />
    <rect x="8" y="100" width="84" height="2.4" rx="1.2" style="fill: var(--season-snow)" />
  </svg>
</template>

<script setup lang="ts">
defineProps<{ today: number | null }>();

const PAINTS = [
  'var(--season-hat)',
  'var(--season-fir-mid)',
  'var(--season-straw)',
  'var(--season-fir-frost)',
];

const DOORS = [
  { x: 17, y: 46, w: 20 },
  { x: 40, y: 46, w: 20 },
  { x: 63, y: 46, w: 20 },
  { x: 17, y: 65, w: 20 },
  { x: 40, y: 65, w: 20 },
  { x: 63, y: 65, w: 20 },
  { x: 17, y: 84, w: 20 },
  { x: 40, y: 84, w: 20 },
  { x: 63, y: 84, w: 20 },
];
</script>
