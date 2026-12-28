<template>
  <g
    :transform="`scale(${radius / 24})`"
    :data-craft="kind"
    stroke-linejoin="round"
    stroke-linecap="round"
  >
    <!-- Folded paper: lit and shaded facets, fibres in the sheet, crisp ridges. -->
    <g v-if="kind === 'paper-star'">
      <defs>
        <linearGradient :id="`${uid}-shade`" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="#e6b959" />
          <stop offset="100%" stop-color="#c38a37" />
        </linearGradient>
        <linearGradient :id="`${uid}-lit`" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="#fdebbb" />
          <stop offset="100%" stop-color="#eccb80" />
        </linearGradient>
        <clipPath :id="`${uid}-clip`">
          <path :d="STAR" />
        </clipPath>
      </defs>
      <circle cy="1.6" r="1.6" fill="none" stroke="#a88a5a" stroke-width="0.6" />
      <path :d="STAR" transform="translate(0.6 0.9)" fill="#8a5f28" opacity="0.35" />
      <path :d="STAR" :fill="`url(#${uid}-shade)`" stroke="#aa7533" stroke-width="0.6" />
      <path
        d="M0 25 0 0 7 16Z M0 25 25 18 12 30Z M0 25 16 48 0 39Z M0 25 -16 48 -12 30Z M0 25 -25 18 -7 16Z"
        :fill="`url(#${uid}-lit)`"
      />
      <g :clip-path="`url(#${uid}-clip)`">
        <path :d="PAPER_FIBRES" fill="none" stroke="#7a5826" stroke-width="0.3" opacity="0.22" />
      </g>
      <path
        d="M0 0V25M25 18 0 25M-25 18 0 25M16 48 0 25M-16 48 0 25"
        fill="none"
        stroke="#fff8e6"
        stroke-width="0.45"
        opacity="0.7"
      />
      <path
        d="M7 16 0 25M12 30 0 25M0 39V25M-12 30 0 25M-7 16 0 25"
        fill="none"
        stroke="#9c6a2c"
        stroke-width="0.35"
        opacity="0.45"
      />
    </g>

    <!-- Felt: a fuzzy edge, flecks of fibre and a soft, matte fall-off. -->
    <g v-else-if="kind === 'felt-mitten'">
      <defs>
        <radialGradient :id="`${uid}-felt`" cx="0.4" cy="0.35" r="0.75">
          <stop offset="0%" stop-color="#bd5962" />
          <stop offset="100%" stop-color="#94404a" />
        </radialGradient>
        <clipPath :id="`${uid}-clip`">
          <path :d="MITTEN" />
        </clipPath>
      </defs>
      <path
        :d="MITTEN"
        fill="none"
        stroke="#c9737b"
        stroke-width="2.2"
        stroke-dasharray="0.1 1.1"
        opacity="0.65"
      />
      <path :d="MITTEN" :fill="`url(#${uid}-felt)`" stroke="#733840" stroke-width="0.9" />
      <g :clip-path="`url(#${uid}-clip)`">
        <path :d="FELT_FLECKS" stroke="#e9a8ae" stroke-width="0.8" opacity="0.4" />
        <path
          :d="FELT_FLECKS"
          transform="translate(1.7 1.1)"
          stroke="#5e2a31"
          stroke-width="0.7"
          opacity="0.3"
        />
      </g>
      <path
        d="M-10 17V34Q-8 45 5 39L14 26"
        fill="none"
        stroke="#efd6bd"
        stroke-width="1"
        stroke-dasharray="2 2.6"
      />
      <!-- A loop of the cuff's yarn for the string. -->
      <path d="M-3.4 3.6C-3.4 -1 2.6 -1 2.6 3.6" fill="none" stroke="#c9b38e" stroke-width="1.3" />
      <path d="M-16 3H13V14H-16Z" fill="#ead9b6" stroke="#ac9678" stroke-width="0.8" />
      <path
        d="M-16 3H13V14H-16Z"
        fill="none"
        stroke="#fffaf0"
        stroke-width="1.6"
        stroke-dasharray="0.1 1.3"
        opacity="0.6"
      />
      <path
        d="M-12.5 4.5V12.5 M-8 4.5V12.5 M-3.5 4.5V12.5 M1 4.5V12.5 M5.5 4.5V12.5 M10 4.5V12.5"
        stroke="#b49f80"
        stroke-width="1.2"
        opacity="0.7"
      />
    </g>

    <!-- Glazed ceramic: a rounded body with a hard highlight and a darker mouth. -->
    <g v-else-if="kind === 'ceramic-bell'">
      <defs>
        <linearGradient :id="`${uid}-glaze`" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stop-color="#bfb397" />
          <stop offset="30%" stop-color="#f5efe0" />
          <stop offset="62%" stop-color="#e6dcc3" />
          <stop offset="100%" stop-color="#a99d82" />
        </linearGradient>
        <radialGradient :id="`${uid}-brass`" cx="0.35" cy="0.35" r="0.7">
          <stop offset="0%" stop-color="#f3d58e" />
          <stop offset="100%" stop-color="#9a7a3c" />
        </radialGradient>
      </defs>
      <path d="M-4 6V4a4 4 0 0 1 8 0V6" fill="none" stroke="#9f8555" stroke-width="2" />
      <path d="M-4 6V4a4 4 0 0 1 8 0V6" fill="none" stroke="#e6cf98" stroke-width="0.6" />
      <path
        d="M-19 39Q-12 31 -12 20C-12 2 12 2 12 20Q12 31 19 39Z"
        :fill="`url(#${uid}-glaze)`"
        stroke="#998d74"
        stroke-width="0.9"
      />
      <path d="M-13 31Q0 35.5 13 31" fill="none" stroke="#5f8a7b" stroke-width="2.2" />
      <path
        d="M-13 30.4Q0 34.7 13 30.4"
        fill="none"
        stroke="#a7cbbd"
        stroke-width="0.5"
        opacity="0.8"
      />
      <ellipse cy="39" rx="19" ry="5" fill="#6f6552" />
      <ellipse cy="38.2" rx="16.5" ry="3.4" fill="#4d4536" />
      <circle cy="42" r="4" :fill="`url(#${uid}-brass)`" stroke="#8a6c34" stroke-width="0.6" />
      <path
        d="M-7.5 12Q-9.5 20 -9.6 27"
        fill="none"
        stroke="#fffdf6"
        stroke-width="2.6"
        opacity="0.9"
      />
      <circle cx="-5.5" cy="9.5" r="1" fill="#fffdf6" />
      <path
        d="M9.5 22Q10.5 29 15 35"
        fill="none"
        stroke="#fff6df"
        stroke-width="0.8"
        opacity="0.45"
      />
    </g>

    <!-- Wood: the same birch plywood as the VU SA cut-outs, with a burnt-in wing. -->
    <g v-else-if="kind === 'wood-bird'">
      <defs>
        <clipPath :id="`${uid}-clip`">
          <path :d="BIRD" />
        </clipPath>
      </defs>
      <path d="M0 0V8.5" stroke="#9f8555" stroke-width="1.4" />
      <path :d="BIRD" transform="translate(1 1.4)" :fill="WOOD.edge" />
      <path :d="BIRD" :fill="WOOD.face" />
      <g :clip-path="`url(#${uid}-clip)`">
        <path :d="GRAIN" fill="none" :stroke="WOOD.grain" stroke-width="0.45" opacity="0.6" />
      </g>
      <path :d="BIRD" fill="none" :stroke="WOOD.rim" stroke-width="0.8" />
      <path
        d="M-10 25Q0 16 8 26Q0 39 -10 25Z"
        fill="#c99a62"
        opacity="0.55"
        stroke="#6b4322"
        stroke-width="0.8"
      />
      <path
        d="M-7 26Q0 23 5 27 M-6 30Q0 27 3 30"
        fill="none"
        stroke="#6b4322"
        stroke-width="0.7"
        opacity="0.8"
      />
      <circle cx="10" cy="19" r="1.4" fill="#3d2a1c" />
      <circle cy="10.5" r="2" fill="none" :stroke="WOOD.eye" stroke-width="1" />
    </g>
  </g>
</template>

<script setup lang="ts">
import { useId } from 'vue';

import { GRAIN, WOOD } from './wood';

defineProps<{ kind: string; radius: number }>();

const uid = useId();

const STAR = 'M0 0 7 16 25 18 12 30 16 48 0 39 -16 48 -12 30 -25 18 -7 16Z';
const MITTEN = 'M-12 8H10V18C19 10 26 18 21 25L13 35C12 49 -13 52 -16 36L-16 20Q-16 12 -12 8Z';
const BIRD = 'M-22 22 -12 26C-9 9 5 7 13 17L23 20 15 24C12 43 -9 45 -17 32L-25 34Z';

const PAPER_FIBRES =
  'M-12.6 26.5l1.2 2.8M6 4.9l3.6 .1M-11.6 12.5l-2.7 0M16.2 23.4l-.8 1.7M6.5 41.1l-.2 3.3M8.2 4.9l-2.2 2.1M-9.5 3.4l-2.4 1.1M10.5 41.5l-2.4 3M-5 38l.7 3.8M18.2 6.4l1.9 .8M22.3 21.6l-.9 2.1M.3 19.4l1.3 2.6M4 42.7l-2.1 3.2M17.1 46.6l-1 1.6M17.3 45.4l-2.8 .9M10.3 11.5l-2.5 1.5M-10.3 4.9l-3.6 1.8M-19.8 38l.5 1.8M-9.9 36.6l-1.5 .6M5.5 4l-1.5 1.8M-9.1 5.5l-.5 1.5M-14.5 20.4l-.6 1.8M-22 41.1l2.2 3.2M19 19l.3 2.8M6.9 28.8l-.6 3M21.1 24.8l.7 3.2M-12.6 15.5l-2.8 .2M2.3 2.5l.8 2.8M-23 29.7l-.7 1.5M6.1 23l-1.3 2M9.9 35.2l1.6 .1M8.4 45.3l1.9 1.9M4.4 16.4l.9 2.1M-6.3 28.8l1.4 2M13.1 3.2l-.7 3.3M-9.1 12l-1.7 1.2M-15 21.6l-1 1.4M-8.5 17l-2.2 1.3M17.1 9.6l1.5 2.7M18.5 22.3l1.4 1.2M1.4 10.6l-3 2.1M-15.2 14.5l-2.6 1.8M14.7 17.5l2 .9M14.1 14.2l1.2 2.3M-3.9 20.4l-1.8 .5';

const FELT_FLECKS =
  'M-16.8 47.3h.01M20 49.4h.01M1.2 47.7h.01M21.9 13.4h.01M14.3 42.3h.01M10.8 27.4h.01M-4.9 19h.01M-7.4 6.2h.01M7.7 16.5h.01M21 35.6h.01M20.8 30.1h.01M-16.4 38h.01M-9.8 17.1h.01M.4 47.1h.01M8.7 19h.01M-6.4 43.5h.01M3 39.8h.01M-2.2 12.3h.01M5.5 41.4h.01M-9.8 40.2h.01M9.4 43.5h.01M-14.9 15.8h.01M-5.7 27.8h.01M.8 25.2h.01M-11.8 6.2h.01M-13.4 26.6h.01M-3.7 17.8h.01M-2.2 33.4h.01M7.6 20h.01M-9 18.5h.01M-11.8 29.1h.01M13.1 20.9h.01M-13.6 11.4h.01M-1.3 31.4h.01M15.9 20.9h.01M16.6 32.3h.01M1.1 20.5h.01M3.8 36h.01M.7 35.6h.01M2.4 14.5h.01M5.5 35.7h.01M-14 23h.01M.9 44.3h.01M-6 24.8h.01M-11.8 41.2h.01M10.8 44.7h.01M16.3 34.4h.01M13.8 29.5h.01M-12.7 30.6h.01M-16.8 9.7h.01M20 11.4h.01M-16 42.6h.01M-11.9 42.7h.01M11.3 42.3h.01M15.2 27h.01M13 8h.01M14.5 46.9h.01M-14.4 18.2h.01M6.7 41.9h.01M-6.8 11.4h.01M-6.5 32h.01M14.6 21.5h.01M-1.6 21.6h.01M-2.3 22.7h.01M14.4 10.5h.01M12 38.5h.01M11.3 27.3h.01M3.3 33.2h.01M-13 38.2h.01M1.6 36.8h.01M-9.2 15.6h.01M-8.6 30.5h.01';
</script>
