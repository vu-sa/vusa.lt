<template>
  <!-- Native radios, so arrow keys, focus and form semantics come for free; groups sharing a `name` are one choice. -->
  <div
    role="radiogroup"
    :aria-label="label"
    :class="cn('grid gap-3', props.class)"
    data-slot="picture-choice"
  >
    <label
      v-for="option in options"
      :key="option.key"
      class="group relative flex cursor-pointer flex-col gap-1.5 text-sm select-none"
      :data-choice="option.key"
    >
      <input
        type="radio"
        class="peer sr-only"
        :name
        :value="option.key"
        :checked="model === option.key"
        @change="model = option.key"
      />
      <span
        :class="[
          'relative block overflow-hidden rounded-md border border-border bg-background transition-shadow',
          'group-hover:border-foreground/40 peer-checked:border-brand peer-checked:ring-2 peer-checked:ring-brand',
          'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-ring',
          aspect,
        ]"
      >
        <slot name="picture" :option />
        <span
          v-if="model === option.key"
          class="absolute top-1.5 right-1.5 grid size-5 place-items-center rounded-full bg-brand-fill text-brand-foreground"
          aria-hidden="true"
          data-slot="picture-choice-mark"
        >
          <Check class="size-3.5" />
        </span>
      </span>
      <span
        class="truncate text-muted-foreground peer-checked:font-semibold peer-checked:text-foreground"
        >{{ option.label }}</span
      >
    </label>
  </div>
</template>

<script setup lang="ts" generic="Key extends string, Option extends { key: Key; label: string }">
import { Check } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(
  defineProps<{
    options: readonly Option[];
    /** The group's accessible name. */
    label: string;
    name: string;
    aspect?: string;
    class?: HTMLAttributes['class'];
  }>(),
  {
    aspect: 'aspect-[16/10]',
  },
);

const model = defineModel<Key>({ required: true });
</script>
