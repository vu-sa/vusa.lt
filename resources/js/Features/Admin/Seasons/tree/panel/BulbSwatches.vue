<template>
  <div class="flex flex-wrap items-center gap-2" role="radiogroup" :aria-label="label">
    <!-- For the second colour only: none, a bauble of one colour. -->
    <button
      v-if="optional"
      type="button"
      role="radio"
      :aria-checked="color === null"
      :aria-label="$t('season.tree.second_color_none')"
      :title="$t('season.tree.second_color_none')"
      :class="[
        'relative size-8 overflow-hidden border border-border bg-background pointer-coarse:size-11',
        color === null ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      data-swatch="none"
      @click="color = null"
    >
      <span class="absolute top-1/2 left-1/2 h-px w-[140%] -translate-x-1/2 -translate-y-1/2 -rotate-45 bg-muted-foreground" aria-hidden="true" />
    </button>
    <button
      v-for="swatch in swatches"
      :key="swatch"
      type="button"
      role="radio"
      :aria-checked="color === swatch"
      :aria-label="swatch"
      :class="[
        'size-8 border border-border pointer-coarse:size-11',
        color === swatch ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      :style="{ backgroundColor: swatch }"
      :data-swatch="swatch"
      @click="color = swatch"
    >
      <span v-if="marks?.[swatch]" class="mx-auto block size-2.5 rounded-full" :style="{ backgroundColor: marks[swatch] }" aria-hidden="true" />
    </button>
    <label
      v-if="custom"
      :class="[
        'relative flex size-8 cursor-pointer items-center justify-center border border-dashed border-border pointer-coarse:size-11',
        isCustom ? 'outline-2 outline-offset-2 outline-brand' : undefined,
      ]"
      :style="isCustom ? { backgroundColor: color ?? undefined } : undefined"
      :title="$t('season.tree.custom_color')"
    >
      <Pipette v-if="!isCustom" class="size-4 text-muted-foreground" aria-hidden="true" />
      <input
        type="color"
        class="absolute inset-0 cursor-pointer opacity-0"
        :value="color ?? '#000000'"
        :aria-label="$t('season.tree.custom_color')"
        @input="color = ($event.target as HTMLInputElement).value"
      >
    </label>
  </div>
</template>

<script setup lang="ts">
import { Pipette } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { BULB_SWATCHES } from '../ornament/types';

const props = withDefaults(defineProps<{
  label: string;
  /** Offers "none" first. */
  optional?: boolean;
  swatches?: readonly string[];
  /** A colour picker after the swatches. */
  custom?: boolean;
  /** A dot on a swatch: the VU SA bauble shows its seal colour this way. */
  marks?: Readonly<Record<string, string>>;
}>(), {
  optional: false,
  swatches: () => BULB_SWATCHES,
  custom: true,
  marks: undefined,
});

const color = defineModel<string | null>({ required: true });

const isCustom = computed(() => color.value !== null && !props.swatches.includes(color.value));
</script>
