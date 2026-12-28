<template>
  <component
    :is="as"
    :class="
      cn(
        'relative w-full overflow-hidden bg-secondary',
        !hasImage && 'border border-border',
        ratioClass,
        props.class,
      )
    "
    data-slot="media-frame"
  >
    <MediaImage
      v-if="hasImage"
      :image
      :src
      :alt
      :sizes
      :eager
      :focal-point
      :class="
        cn(
          'absolute inset-0 size-full object-cover',
          hoverZoom && 'transition-transform duration-400 group-hover:scale-103',
        )
      "
    />
    <div v-else-if="$slots.fallback" class="absolute inset-0 flex items-center justify-center">
      <slot name="fallback" />
    </div>
    <div
      v-if="scrim"
      class="absolute inset-0 bg-gradient-to-r from-ink/80 via-ink/40 to-transparent"
    />
    <div v-if="$slots.default" class="absolute inset-0">
      <slot />
    </div>
  </component>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';

import type { ImageData } from '@/Types/media';
import { cn } from '@/Utils/Shadcn/utils';

import MediaImage from './MediaImage.vue';

const props = withDefaults(
  defineProps<{
    /** Preferred over `src`: adds srcset and carries its own focal point. */
    image?: ImageData | null;
    as?: 'figure' | 'div';
    sizes?: string;
    src?: string;
    alt?: string;
    ratio?: '16/10' | '16/9' | '4/3' | '3/2';
    scrim?: boolean;
    eager?: boolean;
    hoverZoom?: boolean;
    focalPoint?: string | null;
    class?: HTMLAttributes['class'];
  }>(),
  {
    as: 'figure',
    image: null,
    sizes: '100vw',
    src: undefined,
    alt: undefined,
    ratio: '16/10',
    focalPoint: null,
    class: undefined,
  },
);

const hasImage = computed(() => !!(props.image?.url || props.src));

const ratioClass = computed(
  () =>
    ({
      '16/10': 'aspect-[16/10]',
      '16/9': 'aspect-[16/9]',
      '4/3': 'aspect-[4/3]',
      '3/2': 'aspect-[3/2]',
    })[props.ratio],
);
</script>
