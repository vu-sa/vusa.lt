<template>
  <!-- The band across a card's top: straw rhombuses (the šiaudinukas motif) unless a finer border was earned. -->
  <svg :class="border === 'straw' ? 'h-3' : 'h-4'" aria-hidden="true" preserveAspectRatio="none">
    <defs>
      <pattern
        v-if="border === 'straw'"
        :id="`${uid}-band`"
        width="16"
        height="12"
        patternUnits="userSpaceOnUse"
      >
        <path
          d="M8 1 L14 6 L8 11 L2 6 Z"
          fill="none"
          style="stroke: var(--season-straw)"
          stroke-width="1.2"
        />
        <path d="M0 6 L2 6 M14 6 L16 6" style="stroke: var(--season-straw)" stroke-width="1.2" />
      </pattern>
      <!-- Snowflakes drifting along the edge. -->
      <pattern
        v-else-if="border === 'snow'"
        :id="`${uid}-band`"
        width="22"
        height="16"
        patternUnits="userSpaceOnUse"
      >
        <g style="stroke: var(--season-fir-frost)" stroke-width="0.9" stroke-linecap="round">
          <path
            d="M6 3v10M1.7 5.5l8.6 5M1.7 10.5l8.6-5M6 3l-1.2 1.2M6 3l1.2 1.2M6 13l-1.2-1.2M6 13l1.2-1.2"
          />
          <path d="M17 6.5v5M14.8 7.75l4.4 2.5M14.8 10.25l4.4-2.5" opacity="0.7" />
        </g>
      </pattern>
      <!-- A fir garland with red berries. -->
      <pattern
        v-else-if="border === 'fir'"
        :id="`${uid}-band`"
        width="22"
        height="16"
        patternUnits="userSpaceOnUse"
      >
        <path
          d="M0 8Q11 10 22 8M1 8 -1 3.5M1 8-.6 12.6M4 8.4 2 3.6M4 8.4 2.6 13M7 8.7 5.2 3.8M7 8.7 5.8 13.2M10 8.8 8.4 4M10 8.8 9 13.4M13 8.8 11.6 4M13 8.8 12.4 13.4M16 8.6 14.8 3.8M16 8.6 15.6 13.2M19 8.3 18 3.6M19 8.3 18.8 13M22 8 21 3.5M22 8 21.6 12.6"
          fill="none"
          style="stroke: var(--season-fir-mid)"
          stroke-width="1.3"
          stroke-linecap="round"
        />
        <circle cx="9" cy="11" r="1.9" style="fill: var(--season-hat)" />
        <circle cx="11.6" cy="12.2" r="1.6" style="fill: var(--season-hat)" />
        <circle cx="8.4" cy="10.4" r="0.5" fill="white" opacity="0.7" />
      </pattern>
      <!-- A woven sash (tautinė juosta): red ground, white and green rhombs. -->
      <pattern
        v-else-if="border === 'juosta'"
        :id="`${uid}-band`"
        width="16"
        height="16"
        patternUnits="userSpaceOnUse"
      >
        <rect width="16" height="16" style="fill: var(--season-hat)" />
        <path d="M8 2 14 8 8 14 2 8Z" fill="none" stroke="#f6f1e8" stroke-width="1.6" />
        <path d="M8 5.5 10.5 8 8 10.5 5.5 8Z" fill="#2f7a50" />
        <path d="M0 1h16M0 15h16" stroke="#f6f1e8" stroke-width="1" />
        <path d="M0 8h1.5M14.5 8h1.5" stroke="#2f7a50" stroke-width="1.6" />
      </pattern>
      <!-- Gilt scrolls. -->
      <pattern v-else :id="`${uid}-band`" width="24" height="16" patternUnits="userSpaceOnUse">
        <path
          d="M0 8C3 2 9 2 9 7.5 9 10 6.5 10.5 5.5 8.8M24 8C21 14 15 14 15 8.5 15 6 17.5 5.5 18.5 7.2M9 7.5Q12 12 15 8.5"
          fill="none"
          stroke="#c9a040"
          stroke-width="1.2"
          stroke-linecap="round"
        />
        <circle cx="12" cy="4" r="1.1" fill="#e2c46e" />
        <circle cx="0" cy="13" r="0.9" fill="#e2c46e" />
        <circle cx="24" cy="13" r="0.9" fill="#e2c46e" />
      </pattern>
    </defs>
    <rect width="100%" height="100%" :fill="`url(#${uid}-band)`" />
  </svg>
</template>

<script setup lang="ts">
import { useId } from 'vue';

import type { CardBorder } from './premium';

withDefaults(defineProps<{ border?: CardBorder }>(), { border: 'straw' });

const uid = useId();
</script>
