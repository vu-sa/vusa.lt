<template>
  <section
    class="relative isolate flex flex-col justify-center"
    :class="[HEIGHTS[height], $slots.aside && height === 'low' && 'md:min-h-44']"
    data-slot="home-hero"
    :data-height="height"
  >
    <div
      class="home-hero-backdrop absolute inset-0 -z-10 overflow-hidden rounded-sm sm:left-[48%]"
      data-slot="home-hero-backdrop"
    >
      <img
        :src="photo.src"
        :srcset="photo.srcset ?? undefined"
        sizes="(min-width: 640px) 52vw, 100vw"
        :alt="photo.alt"
        :style="{ objectPosition: photo.focalPoint }"
        loading="lazy"
        class="size-full object-cover opacity-70 sm:opacity-100"
      />
      <!-- Phones: faded up from the bottom so the greeting reads over any photo. -->
      <div class="home-hero-scrim-mobile absolute inset-0 sm:hidden" aria-hidden="true" />
      <!-- One dark scrim from the aside's side; its text is light and the white snow shows against it. -->
      <div
        v-if="$slots.aside"
        class="home-hero-aside-wash absolute inset-y-0 right-0 hidden w-[38rem] md:block"
        aria-hidden="true"
      />
    </div>

    <SeasonalAnchor name="home-hero" class="pointer-events-none absolute inset-0 max-md:hidden" />

    <div
      class="relative flex flex-1 flex-col justify-end px-4 py-4 sm:justify-center sm:px-0 sm:pr-[54%]"
      :class="$slots.aside && 'md:pt-12'"
    >
      <!-- The right side of the band, for something the page stands there (the winter tree). -->
      <!-- z-2: above the seasonal snowdrift (z-1), so the tree stands on the snow. Below xl it keeps one size: a taller tree would push its text off the photo. -->
      <div
        v-if="$slots.aside"
        class="dark absolute inset-y-0 right-4 z-2 hidden pt-3 max-xl:top-auto max-xl:h-44 sm:right-6 md:block lg:right-8"
        data-slot="home-hero-aside"
      >
        <slot name="aside" />
      </div>

      <div class="min-w-0">
        <h1
          class="u-display text-3xl text-balance text-foreground sm:text-[2rem] lg:text-4xl"
          data-tour="greeting-section"
        >
          {{ greeting }}
        </h1>
        <p
          class="mt-1 text-sm text-muted-foreground first-letter:uppercase"
          data-testid="hero-date"
        >
          {{ today }}
        </p>
        <!-- On its own line under the date, for a note about the day (the weather). -->
        <div v-if="$slots.meta" class="mt-1">
          <slot name="meta" />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { useDateFormatter } from '@/Composables/useDateFormatter';
import { communityPhotos } from '@/Constants/communityPhotos';
import { SeasonalAnchor } from '@/Features/Admin/Seasons';
import type { HeroHeight } from '@/Types/enums';
import { VILNIUS_TIMEZONE } from '@/Utils/dateTime';

import type { HomeHeroImage } from './types';

const props = withDefaults(
  defineProps<{
    greeting: string;
    image: HomeHeroImage | null;
    height?: `${HeroHeight}`;
  }>(),
  { height: 'low' },
);

const HEIGHTS: Record<`${HeroHeight}`, string> = {
  low: 'min-h-32 sm:min-h-36',
  medium: 'min-h-48 sm:min-h-56',
  high: 'min-h-64 sm:min-h-80',
};

const { locale } = useDateFormatter();

const DAY_MS = 86_400_000;

const photo = computed(() => {
  if (props.image) {
    return {
      src: props.image.url,
      srcset: props.image.srcset,
      alt: '',
      focalPoint: props.image.focalPoint ?? '50% 30%',
    };
  }

  return {
    ...communityPhotos[Math.floor(Date.now() / DAY_MS) % communityPhotos.length],
    srcset: null,
    focalPoint: '50% 30%',
  };
});

const today = computed(() =>
  new Intl.DateTimeFormat(locale.value, {
    timeZone: VILNIUS_TIMEZONE,
    weekday: 'long',
    month: 'long',
    day: 'numeric',
  }).format(new Date()),
);
</script>

<style scoped>
.home-hero-backdrop {
  /* Opaque, in the scene's own tint, so drifting clouds stay behind the photo without a paper seam against the sky. */
  --home-hero-ground: var(--app-background-tint, var(--background));
  background-color: var(--home-hero-ground);
}

.home-hero-aside-wash {
  background-image: linear-gradient(
    to left,
    color-mix(in oklab, var(--ink) 78%, transparent) 0%,
    color-mix(in oklab, var(--ink) 76%, transparent) 12rem,
    color-mix(in oklab, var(--ink) 62%, transparent) 25rem,
    transparent 100%
  );
}

.home-hero-scrim-mobile {
  background-image: linear-gradient(
    to top,
    var(--home-hero-ground) 0%,
    color-mix(in oklab, var(--home-hero-ground) 88%, transparent) 50%,
    color-mix(in oklab, var(--home-hero-ground) 15%, transparent) 100%
  );
}
</style>
