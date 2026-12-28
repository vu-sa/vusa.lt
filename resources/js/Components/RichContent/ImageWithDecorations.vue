<template>
  <div class="relative">
    <MediaImage
      :image
      :src
      :alt
      :sizes
      :eager="loading === 'eager'"
      :style="objectPosition ? `object-position: ${objectPosition}` : ''"
      :class="[
        'w-full rounded-xl object-cover shadow-lg transition-transform duration-400',
        heightClass,
        { 'group-hover:scale-103': hoverScale },
      ]"
    />

    <!-- Decorative elements -->
    <DecorativeElement
      v-for="decoration in decorations"
      :key="`${decoration.type}-${decoration.position}`"
      :type="decoration.type"
      :position="decoration.position"
      :size="decoration.size"
    />

    <!-- Icon overlay -->
    <div
      v-if="icon"
      class="absolute top-4 right-4 flex h-10 w-10 items-center justify-center rounded-full bg-card/90 shadow-sm"
    >
      <component :is="icon" class="h-5 w-5 text-muted-foreground" />
    </div>

    <!-- Overlay content (like the overlapping text card in hero) -->
    <div
      v-if="hasOverlayContent || forceOverlayContent"
      :class="[
        'absolute rounded-xl border border-border shadow-xl',
        overlayPositionClass,
        overlaySize,
        overlayStyle === 'backdrop'
          ? ['bg-card/95 backdrop-blur-sm', overlayPaddingClass]
          : ['bg-card', overlayPaddingClass],
      ]"
    >
      <slot name="overlay-content">
        <div
          class="mb-1 flex items-center space-x-1 @xl/rc-block:mb-2 @xl/rc-block:space-x-2 @min-[44rem]/rc-block:space-x-3"
        >
          <div
            class="h-2 w-2 rounded-full bg-brand-amber @xl/rc-block:h-2.5 @xl/rc-block:w-2.5 @min-[44rem]/rc-block:h-3 @min-[44rem]/rc-block:w-3"
          />
          <span
            :class="[
              'font-medium text-muted-foreground',
              overlayStyle === 'backdrop' ? 'text-xs' : 'text-xs @xl/rc-block:text-sm',
            ]"
          >
            {{ overlayContent?.title }}
          </span>
        </div>
        <p
          :class="[
            'text-muted-foreground',
            overlayStyle === 'backdrop' ? 'text-xs' : 'text-xs @xl/rc-block:text-sm',
          ]"
        >
          {{ overlayContent?.subtitle }}
        </p>
      </slot>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import DecorativeElement from '@/Components/RichContent/DecorativeElement.vue';
import type { ImageData } from '@/Types/media';

interface DecorationConfig {
  type: 'circle' | 'line' | 'square';
  position: 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right';
  size: 'sm' | 'md' | 'lg';
}

interface OverlayContent {
  title: string;
  subtitle: string;
}

type OverlayCorner = 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right';

interface Props {
  image?: ImageData | null;
  /** srcset width hint; overestimates suit the cropped (object-cover) frames used here. */
  sizes?: string;
  src: string;
  alt: string;
  loading?: 'lazy' | 'eager';
  height?: 'sm' | 'md' | 'lg' | 'xl' | 'custom';
  heightClass?: string; // For custom heights
  decorations?: DecorationConfig[];
  icon?: Component;
  overlayContent?: OverlayContent;
  /**
   * Free-text position classes — kept for back-compat with existing authored content
   * (e.g. MembershipPage.vue's `overlay-position="bottom-4 left-4"`). Ignored whenever
   * `overlayCorner` is set; that's the authorable alternative (see below).
   */
  overlayPosition?: string;
  overlaySize?: string;
  overlayStyle?: 'default' | 'backdrop';
  objectPosition?: string;
  hoverScale?: boolean;
  /**
   * Authorable corner + containment for the overlay card, superseding the raw
   * `overlayPosition` string once set. `overlayOverhang: true` reproduces the old
   * default (card straddles the image edge); `false` (the default) keeps the whole
   * card inside the image, which is what most editors actually want — a card that
   * "protrudes" past the rounded corner reads as a layout bug more often than a look.
   */
  overlayCorner?: OverlayCorner;
  overlayOverhang?: boolean;
  overlayPadding?: 'sm' | 'md' | 'lg';
  /** Lets an editor render empty overlay fields in their final visual position. */
  forceOverlayContent?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  sizes: '(min-width: 1024px) 50vw, 100vw',
  loading: 'lazy',
  height: 'md',
  decorations: () => [],
  hoverScale: false,
  overlayPosition:
    '-bottom-3 -left-3 @xl/rc-block:-bottom-4 @xl/rc-block:-left-4 @min-[44rem]/rc-block:-bottom-6 @min-[44rem]/rc-block:-left-6 2xl:@4xl/rc-block:-bottom-8 2xl:@4xl/rc-block:-left-8',
  overlaySize: 'max-w-[200px] @xl/rc-block:max-w-xs',
  overlayStyle: 'default',
  overlayOverhang: false,
  overlayPadding: 'md',
});

// `overlayContent` may be present as an object with empty strings (e.g. a hero
// block's default json_content before an author fills it in) — render the overlay
// card only when there's actually something to show in it.
const hasOverlayContent = computed(
  () => !!(props.overlayContent?.title || props.overlayContent?.subtitle),
);

const OVERHANG_POSITION_CLASS: Record<OverlayCorner, string> = {
  'bottom-left':
    '-bottom-3 -left-3 @xl/rc-block:-bottom-4 @xl/rc-block:-left-4 @min-[44rem]/rc-block:-bottom-6 @min-[44rem]/rc-block:-left-6 2xl:@4xl/rc-block:-bottom-8 2xl:@4xl/rc-block:-left-8',
  'bottom-right':
    '-bottom-3 -right-3 @xl/rc-block:-bottom-4 @xl/rc-block:-right-4 @min-[44rem]/rc-block:-bottom-6 @min-[44rem]/rc-block:-right-6 2xl:@4xl/rc-block:-bottom-8 2xl:@4xl/rc-block:-right-8',
  'top-left':
    '-top-3 -left-3 @xl/rc-block:-top-4 @xl/rc-block:-left-4 @min-[44rem]/rc-block:-top-6 @min-[44rem]/rc-block:-left-6 2xl:@4xl/rc-block:-top-8 2xl:@4xl/rc-block:-left-8',
  'top-right':
    '-top-3 -right-3 @xl/rc-block:-top-4 @xl/rc-block:-right-4 @min-[44rem]/rc-block:-top-6 @min-[44rem]/rc-block:-right-6 2xl:@4xl/rc-block:-top-8 2xl:@4xl/rc-block:-right-8',
};

// Positive insets — the card sits fully inside the image's own rounded corners,
// instead of straddling them.
const CONTAINED_POSITION_CLASS: Record<OverlayCorner, string> = {
  'bottom-left': 'bottom-3 left-3 @xl/rc-block:bottom-4 @xl/rc-block:left-4',
  'bottom-right': 'bottom-3 right-3 @xl/rc-block:bottom-4 @xl/rc-block:right-4',
  'top-left': 'top-3 left-3 @xl/rc-block:top-4 @xl/rc-block:left-4',
  'top-right': 'top-3 right-3 @xl/rc-block:top-4 @xl/rc-block:right-4',
};

const overlayPositionClass = computed(() => {
  if (!props.overlayCorner) return props.overlayPosition;

  return props.overlayOverhang
    ? OVERHANG_POSITION_CLASS[props.overlayCorner]
    : CONTAINED_POSITION_CLASS[props.overlayCorner];
});

const OVERLAY_PADDING_CLASS: Record<'sm' | 'md' | 'lg', string> = {
  sm: 'p-2',
  md: 'p-2.5 @xl/rc-block:p-3 @min-[44rem]/rc-block:p-4',
  lg: 'p-3 @xl/rc-block:p-4 @min-[44rem]/rc-block:p-6 2xl:@4xl/rc-block:p-6',
};

const overlayPaddingClass = computed(() => OVERLAY_PADDING_CLASS[props.overlayPadding]);

const heightClass = computed(() => {
  if (props.heightClass) return props.heightClass;

  const heights = {
    sm: 'h-32 @min-[44rem]/rc-block:h-40',
    md: 'h-40 @min-[44rem]/rc-block:h-52',
    lg: 'h-52 @min-[44rem]/rc-block:h-64',
    xl: 'h-64 @min-[44rem]/rc-block:h-80',
    custom: '',
  };
  return heights[props.height];
});
</script>
