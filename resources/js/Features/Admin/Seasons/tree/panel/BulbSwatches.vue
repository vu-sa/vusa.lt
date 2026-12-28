<template>
  <div class="flex flex-wrap items-center gap-2" :aria-label="label">
    <!-- For the second colour only: none, a bauble of one colour. -->
    <button
      v-if="optional"
      type="button"
      :aria-pressed="color === null"
      :aria-label="$t('season.tree.second_color_none')"
      :title="$t('season.tree.second_color_none')"
      :class="[
        'relative size-8 overflow-hidden border border-border bg-background pointer-coarse:size-11',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
        color === null ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      data-swatch="none"
      @click="color = null"
    >
      <span
        class="absolute top-1/2 left-1/2 h-px w-[140%] -translate-x-1/2 -translate-y-1/2 -rotate-45 bg-muted-foreground"
        aria-hidden="true"
      />
    </button>
    <button
      v-for="(swatch, index) in swatches"
      :key="swatch"
      type="button"
      :aria-pressed="color === swatch"
      :aria-label="swatchLabel(swatch, index)"
      :title="swatchLabel(swatch, index)"
      :class="[
        'size-8 border border-border pointer-coarse:size-11',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
        color === swatch ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      :style="swatchStyle(swatch)"
      :data-swatch="swatch"
      @click="color = swatch"
    >
      <span
        v-if="marks?.[swatch]"
        class="mx-auto block size-2.5 rounded-full"
        :style="{ backgroundColor: marks[swatch] }"
        aria-hidden="true"
      />
    </button>
    <label
      v-if="custom"
      :class="[
        'relative flex size-8 cursor-pointer items-center justify-center border border-dashed border-border pointer-coarse:size-11',
        'focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ring',
        isCustom ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      :style="isCustom ? { backgroundColor: color ?? undefined } : undefined"
      :title="$t('season.tree.custom_color')"
    >
      <Pipette v-if="!isCustom" class="size-4 text-muted-foreground" aria-hidden="true" />
      <input
        type="color"
        class="absolute inset-0 cursor-pointer opacity-0"
        :value="color && color.startsWith('#') ? color : '#000000'"
        :aria-label="$t('season.tree.custom_color')"
        @input="color = ($event.target as HTMLInputElement).value"
      />
    </label>
  </div>
</template>

<script setup lang="ts">
import { Pipette } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { BULB_SWATCHES, isRainbowBulb, RAINBOW_BULB_STOPS } from '../ornament/types';

const props = withDefaults(
  defineProps<{
    label: string;
    /** Offers "none" first. */
    optional?: boolean;
    swatches?: readonly string[];
    /** A colour picker after the swatches. */
    custom?: boolean;
    /** A dot on a swatch: the VU SA bauble shows its seal colour this way. */
    marks?: Readonly<Record<string, string>>;
  }>(),
  {
    optional: false,
    swatches: () => BULB_SWATCHES,
    custom: true,
    marks: undefined,
  },
);

const color = defineModel<string | null>({ required: true });

const isCustom = computed(() => color.value !== null && !props.swatches.includes(color.value));

const RAINBOW_SWATCH_BACKGROUND = `linear-gradient(180deg, ${RAINBOW_BULB_STOPS.map(
  (stop, index) => {
    const start = (index * 100) / RAINBOW_BULB_STOPS.length;
    const end = ((index + 1) * 100) / RAINBOW_BULB_STOPS.length;
    return `${stop} ${start.toFixed(2)}%, ${stop} ${end.toFixed(2)}%`;
  },
).join(', ')})`;

const swatchStyle = (swatch: string) =>
  isRainbowBulb(swatch)
    ? { backgroundImage: RAINBOW_SWATCH_BACKGROUND }
    : { backgroundColor: swatch };

const SWATCH_NAMES: Readonly<Record<string, string>> = {
  '#bb061e': 'red',
  '#d94a3d': 'red',
  '#e0a03a': 'gold',
  '#f2cf5b': 'gold',
  '#f4b41a': 'gold',
  '#f4f1ea': 'white',
  '#f5f3ee': 'white',
  '#1d1d1f': 'dark',
  '#5aa469': 'green',
  '#3f86c9': 'blue',
  '#7a5cc4': 'purple',
  '#8b63b8': 'purple',
  '#d9579b': 'pink',
  '#d97b93': 'pink',
  '#d9d4c7': 'cream',
  '#2f3b4a': 'navy',
  rainbow: 'rainbow',
};

const swatchLabel = (swatch: string, index: number) => {
  const key = SWATCH_NAMES[swatch.toLowerCase()];
  return key ? $t(`season.tree.swatch_${key}`) : `${props.label} ${index + 1}`;
};
</script>
