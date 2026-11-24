<template>
  <section
    :class="[
      'relative isolate flex min-h-36 flex-col justify-end overflow-hidden bg-background p-5 text-foreground',
      // Phones: edge to edge, straight under the top bar (cancels the shell's px-4/pt-4 and the overview's pt-6).
      'max-sm:-mx-4 max-sm:-mt-10 max-sm:min-h-44 max-sm:px-4',
      'sm:min-h-40 sm:p-7',
    ]"
    data-slot="home-hero"
  >
    <img
      :src="photo.src"
      :srcset="photo.srcset ?? undefined"
      sizes="100vw"
      :alt="photo.alt"
      :style="{ objectPosition: photo.focalPoint }"
      loading="lazy"
      class="absolute inset-0 -z-10 size-full object-cover opacity-65"
    >
    <!-- Phones: a shorter band, faded up from the bottom so the greeting reads over any photo. -->
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-background/95 via-background/70 to-background/15 sm:hidden" aria-hidden="true" />
    <!-- Wider screens fade the photo into the page from both sides so light mode stays paper. -->
    <div class="absolute inset-0 -z-10 hidden bg-gradient-to-r from-background/95 from-0% via-background/68 via-32% to-background/22 to-62% sm:block" aria-hidden="true" />
    <div class="absolute inset-0 -z-10 hidden bg-gradient-to-l from-background/95 from-0% via-background/68 via-32% to-transparent to-62% sm:block" aria-hidden="true" />
    <div class="absolute inset-0 -z-10 hidden bg-gradient-to-t from-background/78 via-transparent to-background/18 sm:block" aria-hidden="true" />

    <SeasonalAnchor name="home-hero" class="pointer-events-none absolute inset-0 max-sm:hidden" />

    <!-- The right side of the band, for something the page stands there (the winter tree). -->
    <!-- z-2: above the seasonal snowdrift (z-1), so the tree stands on the snow. -->
    <div v-if="$slots.aside" class="absolute inset-y-0 right-7 z-2 hidden pt-3 md:block" data-slot="home-hero-aside">
      <slot name="aside" />
    </div>

    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-muted-foreground" data-testid="hero-date">
          {{ today }}
        </p>
        <!-- Beside the date, for a line about the day (the season's weather). -->
        <slot name="meta" />
      </div>
      <h1 class="u-display mt-2 text-balance text-2xl text-foreground sm:text-3xl" data-tour="greeting-section">
        {{ greeting }}
      </h1>
      <p v-if="summary" class="mt-1 text-sm text-foreground" data-testid="hero-summary">
        {{ summary }}
      </p>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { useDateFormatter } from '@/Composables/useDateFormatter';
import { communityPhotos } from '@/Constants/communityPhotos';
import { SeasonalAnchor } from '@/Features/Admin/Seasons';
import { VILNIUS_TIMEZONE } from '@/Utils/dateTime';

import type { HomeHeroImage } from './types';

const props = defineProps<{
  greeting: string;
  image: HomeHeroImage | null;
  /** One line on what waits, so the answer shows before the rep scrolls. */
  summary?: string | null;
}>();

const { locale } = useDateFormatter();

const DAY_MS = 86_400_000;

const photo = computed(() => {
  if (props.image) {
    return { src: props.image.url, srcset: props.image.srcset, alt: '', focalPoint: props.image.focalPoint ?? '50% 30%' };
  }

  return { ...communityPhotos[Math.floor(Date.now() / DAY_MS) % communityPhotos.length], srcset: null, focalPoint: '50% 30%' };
});

const today = computed(() => new Intl.DateTimeFormat(locale.value, {
  timeZone: VILNIUS_TIMEZONE,
  weekday: 'long',
  month: 'long',
  day: 'numeric',
}).format(new Date()));

</script>
