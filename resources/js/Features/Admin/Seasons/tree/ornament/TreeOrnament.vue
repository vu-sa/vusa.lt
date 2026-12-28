<template>
  <g
    data-slot="tree-ornament"
    :data-kind="kind"
    :opacity="ghost ? 0.85 : 1"
    :tabindex="label && focusable ? 0 : undefined"
    :role="label ? 'button' : undefined"
    :aria-label="label"
    :class="
      label
        ? 'cursor-pointer outline-none focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring'
        : undefined
    "
    :mask="active ? undefined : coverMask"
    @pointerenter="label && emit('inspect', Math.sign($event.movementX) || 1)"
    @pointerleave="label && emit('release')"
    @focus="emit('inspect', 1)"
    @blur="emit('release')"
    @click="onClick"
    @keydown.enter.prevent="emit('select')"
    @keydown.space.prevent="emit('select')"
  >
    <OrnamentString :from="anchor" :to="top" :cord />

    <!-- Body drawn hanging from (0, 0), then turned to follow the string. -->
    <g :transform="`translate(${top.x} ${top.y}) rotate(${tilt})`">
      <defs v-memo="[litColor]">
        <radialGradient :id="`${uid}-lit`">
          <stop offset="0%" :style="{ stopColor: litColor, stopOpacity: 0.75 }" />
          <stop offset="45%" :style="{ stopColor: litColor, stopOpacity: 0.3 }" />
          <stop offset="100%" :style="{ stopColor: litColor, stopOpacity: 0 }" />
        </radialGradient>
      </defs>
      <!-- A generous, invisible target so a tap on a phone finds the ornament. -->
      <circle v-if="label" cx="0" :cy="radius * 1.2" :r="radius * 2" fill="transparent" />
      <!-- Inspected: the ornament lights up in its own colour instead of getting an outline. -->
      <circle
        v-if="active"
        cx="0"
        :cy="radius * 1.2"
        :r="radius * 2.8"
        :fill="`url(#${uid}-lit)`"
        data-slot="ornament-lit"
      />
      <!-- At night a hung ornament sits in the tree's shade; baubles and stained glass keep their own glow. -->
      <!-- Memoized: the tree turns every frame, and only the string and the transform above move with it. -->
      <g
        v-memo="[active, kind, logoShape, color, secondColor, radius, finish, spin, dimAtNight]"
        :transform="
          active
            ? `translate(0 ${radius * 1.2}) scale(1.12) translate(0 ${-radius * 1.2})`
            : undefined
        "
        :class="
          dimAtNight && !isBulbKind(kind) && finish !== 'stained-glass'
            ? 'dark:brightness-[0.78]'
            : undefined
        "
        data-slot="ornament-body"
      >
        <CraftOrnament v-if="craftKind" :kind="craftKind" :radius />
        <template v-else-if="isLogoKind(kind)">
          <LogoOrnament v-if="logoShape" :kind :shape="logoShape" :radius :finish />
        </template>
        <g v-else-if="!isBulbKind(kind)">
          <line
            v-for="(straw, i) in straws"
            :key="i"
            :x1="straw.from.x"
            :y1="straw.from.y"
            :x2="straw.to.x"
            :y2="straw.to.y"
            :style="{
              stroke: straw.depth > 0.5 ? 'var(--season-straw)' : 'var(--season-straw-shade)',
            }"
            :stroke-opacity="0.35 + straw.depth * 0.65"
            :stroke-width="2.5 + straw.depth * 3"
          />
          <!-- The shine along each hollow straw. -->
          <line
            v-for="(straw, i) in straws"
            :key="`shine-${i}`"
            :x1="straw.from.x"
            :y1="straw.from.y"
            :x2="straw.to.x"
            :y2="straw.to.y"
            style="stroke: var(--season-straw-light)"
            :stroke-opacity="straw.depth * 0.7"
            :stroke-width="0.5 + straw.depth * 0.8"
          />
        </g>

        <g v-else>
          <defs>
            <radialGradient :id="`${uid}-glow`">
              <stop offset="0%" :style="{ stopColor: glowColor, stopOpacity: 0.55 }" />
              <stop offset="100%" :style="{ stopColor: glowColor, stopOpacity: 0 }" />
            </radialGradient>
            <linearGradient :id="`${uid}-cap`" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#8f7442" />
              <stop offset="40%" stop-color="#f0d99a" />
              <stop offset="100%" stop-color="#9c7f45" />
            </linearGradient>
            <!-- Six-stripe Pride rainbow glass, under the same glossy highlight. -->
            <linearGradient
              v-if="rainbow"
              :id="`${uid}-glass`"
              x1="0"
              y1="0.06"
              x2="0"
              y2="0.94"
              data-slot="rainbow-bulb-gradient"
            >
              <template v-for="(stop, index) in RAINBOW_BULB_STOPS" :key="stop">
                <stop
                  :offset="`${(index * 100) / RAINBOW_BULB_STOPS.length}%`"
                  :stop-color="stop"
                />
                <stop
                  :offset="`${((index + 1) * 100) / RAINBOW_BULB_STOPS.length}%`"
                  :stop-color="stop"
                />
              </template>
            </linearGradient>
            <radialGradient v-else-if="!blend" :id="`${uid}-glass`" cx="0.35" cy="0.35" r="0.75">
              <stop offset="0%" style="stop-color: white; stop-opacity: 0.85" />
              <stop offset="35%" :style="{ stopColor: shown }" />
              <stop offset="100%" :style="{ stopColor: shown, stopOpacity: 0.8 }" />
            </radialGradient>
            <!-- Two colours: one melts into the other from the cap down, under the same shine. -->
            <linearGradient v-else :id="`${uid}-glass`" x1="0.2" y1="0" x2="0.65" y2="1">
              <stop offset="15%" :style="{ stopColor: shown }" />
              <stop offset="85%" :style="{ stopColor: blend }" />
            </linearGradient>
            <radialGradient
              v-if="blend || seal || rainbow"
              :id="`${uid}-shine`"
              cx="0.35"
              cy="0.35"
              r="0.75"
            >
              <stop offset="0%" style="stop-color: white; stop-opacity: 0.85" />
              <stop offset="35%" style="stop-color: white; stop-opacity: 0" />
              <stop offset="100%" style="stop-color: black; stop-opacity: 0.12" />
            </radialGradient>
          </defs>
          <!-- Only lit at night; by day it is a plain glass bauble. -->
          <circle
            class="hidden dark:inline"
            data-glow
            cx="0"
            :cy="bulbCenter"
            :r="radius * 2.4"
            :fill="`url(#${uid}-glow)`"
          />
          <!-- A crimped metal cap with a wire loop for the string. -->
          <path
            :d="`M${-radius * 0.08} ${radius * 0.06}a${radius * 0.08} ${radius * 0.08} 0 1 1 ${radius * 0.16} 0`"
            fill="none"
            stroke="#a88a52"
            :stroke-width="radius * 0.04"
          />
          <rect
            :x="-radius * 0.3"
            :y="radius * 0.06"
            :width="radius * 0.6"
            :height="radius * 0.38"
            :fill="`url(#${uid}-cap)`"
          />
          <path :d="capRidges" stroke="#7d6334" :stroke-width="radius * 0.025" opacity="0.6" />
          <circle
            cx="0"
            :cy="bulbCenter"
            :r="radius * 0.85"
            :fill="seal ? shown : `url(#${uid}-glass)`"
            style="stroke: var(--season-fir-edge)"
            stroke-opacity="0.35"
            stroke-width="1"
            vector-effect="non-scaling-stroke"
          />
          <VusaSealDecal v-if="seal" :cy="bulbCenter" :size="radius * 1.32" :color="seal" />
          <circle
            v-if="blend || seal || rainbow"
            cx="0"
            :cy="bulbCenter"
            :r="radius * 0.85"
            :fill="`url(#${uid}-shine)`"
          />
          <!-- A window reflected on the far side of the glass. -->
          <path
            :d="`M${radius * 0.38} ${bulbCenter + radius * 0.5}q${radius * 0.28} ${-radius * 0.22} ${radius * 0.3} ${-radius * 0.6}`"
            fill="none"
            stroke="white"
            :stroke-width="radius * 0.07"
            stroke-linecap="round"
            opacity="0.45"
          />
        </g>
      </g>
    </g>
  </g>
</template>

<script lang="ts">
import { defineAsyncComponent, computed, useId } from 'vue';

const LogoOrnament = defineAsyncComponent(() => import('./LogoOrnament.vue'));
/** The seal's paths are heavy, so they load only when a VU SA bauble is drawn. */
const VusaSealDecal = defineAsyncComponent(() => import('./VusaSealDecal.vue'));
</script>

<script setup lang="ts">
import type { Point } from '../treeShape';
import CraftOrnament from './CraftOrnament.vue';
import { useLogoShape } from './logoOrnaments';
import OrnamentString from './OrnamentString.vue';
import type { OrnamentCord, OrnamentFinish } from './premium';
import { gardenStrawOrnament, strawOrnament, tallStrawOrnament } from './strawOrnament';
import {
  clampBulbColor,
  isBulbKind,
  isLogoKind,
  isRainbowBulb,
  RAINBOW_BULB_STOPS,
  vusaBaubleColorway,
  type OrnamentKind,
} from './types';

const props = withDefaults(
  defineProps<{
    anchor: Point;
    /** Where the string meets the ornament; defaults to hanging straight down. */
    weight?: Point;
    readWeight?: () => Point | undefined;
    thread?: number;
    kind?: OrnamentKind;
    spin?: number;
    color?: string;
    /** A bauble's second colour, blended in toward the bottom. */
    secondColor?: string;
    radius?: number;
    /** Still being carried, not yet hung. */
    ghost?: boolean;
    /** Who hung it; makes the ornament focusable and inspectable. */
    label?: string;
    /** False while carrying or rotated behind the tree so focus stays on visible targets. */
    focusable?: boolean;
    active?: boolean;
    /**
     * The branches it hangs behind: the string and the top of the ornament disappear into them.
     * Lifted out while inspected, so it can be seen whole.
     */
    coverMask?: string;
    /** Hung on the tree: a little dimmer at night. */
    dimAtNight?: boolean;
    /** What a logo ornament is made of. */
    finish?: OrnamentFinish;
    cord?: OrnamentCord;
  }>(),
  {
    weight: undefined,
    thread: 50,
    kind: 'straw',
    spin: 0.4,
    color: 'var(--brand)',
    secondColor: undefined,
    radius: 22,
    ghost: false,
    label: undefined,
    focusable: true,
    active: false,
    coverMask: undefined,
    dimAtNight: false,
    finish: 'plywood',
    cord: 'twine',
  },
);

const logoShape = useLogoShape(() => (isLogoKind(props.kind) ? props.kind : undefined));

const emit = defineEmits<{
  /** Hovered or focused; `direction` is which way the pointer was moving, for a push. */
  inspect: [direction: number];
  release: [];
  /** Clicked, tapped or Enter/Space: pin its card. */
  select: [];
}>();

const uid = useId();

// Only an inspectable ornament claims the click; a preview inside a button must let it through.
const onClick = (event: MouseEvent) => {
  if (props.label) {
    event.stopPropagation();
    emit('select');
  }
};

const top = computed<Point>(
  () =>
    props.weight ?? props.readWeight?.() ?? { x: props.anchor.x, y: props.anchor.y + props.thread },
);

const tilt = computed(() => {
  const angle = Math.atan2(top.value.x - props.anchor.x, top.value.y - props.anchor.y);
  return (-angle * 180) / Math.PI;
});

const craftKind = computed(() =>
  ['paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'].includes(props.kind)
    ? props.kind
    : null,
);

const bulbCenter = computed(() => props.radius * 1.2);

const capRidges = computed(() =>
  [-0.18, -0.06, 0.06, 0.18]
    .map((x) => `M${props.radius * x} ${props.radius * 0.1}V${props.radius * 0.4}`)
    .join(''),
);

const colorway = computed(() =>
  props.kind === 'bulb-vusa' ? vusaBaubleColorway(props.color) : null,
);
const seal = computed(() => colorway.value?.seal ?? null);
const rainbow = computed(() => props.kind === 'bulb' && isRainbowBulb(props.color));
const shown = computed(() => colorway.value?.glass ?? clampBulbColor(props.color));
const glowColor = computed(() => (rainbow.value ? '#f2cf5b' : shown.value));
const blend = computed(() =>
  props.secondColor && !seal.value && !rainbow.value ? clampBulbColor(props.secondColor) : null,
);
const litColor = computed(() =>
  isBulbKind(props.kind) ? glowColor.value : 'var(--season-straw-light)',
);

const straws = computed(() => {
  if (props.kind === 'straw-tall') {
    return tallStrawOrnament({ x: 0, y: props.radius * 1.7 }, props.radius, props.spin);
  }
  if (props.kind === 'straw-garden') {
    return gardenStrawOrnament({ x: 0, y: props.radius * 1.25 }, props.radius, props.spin);
  }
  return strawOrnament({ x: 0, y: props.radius * 1.25 }, props.radius, props.spin);
});
</script>
