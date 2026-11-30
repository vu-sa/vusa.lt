<template>
  <!-- Edge to edge across the scroll area (100cqw of the shell's container), straight under the
       chrome; the text keeps the page measure. -->
  <section
    class="relative isolate ml-[calc(50%-50cqw)] flex min-h-36 w-[100cqw] flex-col overflow-hidden text-foreground -mt-4 sm:min-h-40 md:-mt-6 md:min-h-44"
    data-slot="home-hero"
  >
    <!-- Opaque hero ground + 65% photo + edge gradients inside one bottom-feathered layer:
         hides drifting clouds behind the hero while aligning its tint with paper, dark, or winter sky. -->
    <div class="home-hero-backdrop absolute inset-0 -z-10" data-slot="home-hero-backdrop">
      <img
        :src="photo.src"
        :srcset="photo.srcset ?? undefined"
        sizes="100vw"
        :alt="photo.alt"
        :style="{ objectPosition: photo.focalPoint }"
        loading="lazy"
        class="size-full object-cover opacity-70"
      >
      <!-- Phones: faded up from the bottom so the greeting reads over any photo. -->
      <div class="home-hero-scrim-mobile absolute inset-0 sm:hidden" aria-hidden="true" />
      <!-- Wider screens fade the photo into the hero's ground from both sides and the bottom. -->
      <div class="home-hero-scrim-left absolute inset-0 hidden sm:block" aria-hidden="true" />
      <div class="home-hero-scrim-right absolute inset-0 hidden sm:block" aria-hidden="true" />
      <div class="home-hero-scrim-bottom absolute inset-0 hidden sm:block" aria-hidden="true" />
    </div>

    <SeasonalAnchor name="home-hero" class="pointer-events-none absolute inset-0 max-md:hidden" />

    <div class="relative mx-auto flex w-full max-w-7xl flex-1 flex-col justify-end px-4 pt-6 pb-4 sm:px-6 sm:pb-5 md:pb-9 lg:px-8">
      <!-- The right side of the band, for something the page stands there (the winter tree). -->
      <!-- z-2: above the seasonal snowdrift (z-1), so the tree stands on the snow. -->
      <div v-if="$slots.aside" class="absolute inset-y-0 right-4 z-2 hidden pt-3 sm:right-6 md:block lg:right-8" data-slot="home-hero-aside">
        <slot name="aside" />
      </div>

      <div :class="['min-w-0', $slots.aside && 'md:pr-[22rem]']">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground" data-testid="hero-date">
          {{ today }}
        </p>
        <!-- On its own line under the date, for a note about the day (the season's weather). -->
        <div v-if="$slots.meta" class="mt-1">
          <slot name="meta" />
        </div>
        <h1 class="u-display mt-2 text-balance text-2xl text-foreground sm:text-3xl" data-tour="greeting-section">
          {{ greeting }}
        </h1>
      </div>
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

<style scoped>
.home-hero-backdrop {
  --home-hero-ground: var(--background);
  background-color: var(--home-hero-ground);
  mask-image: linear-gradient(to top, transparent 0%, black 24px, black 100%);
  -webkit-mask-image: linear-gradient(to top, transparent 0%, black 24px, black 100%);
}

/* Match the ambient winter sky's upper-viewport tint so the opaque hero backdrop blocks
   drifting clouds behind the photo without leaving a warm-paper seam against the blue sky. */
:global([data-slot="admin-shell"]:has([data-slot="winter-sky-backdrop"])) .home-hero-backdrop {
  --home-hero-ground: color-mix(in oklab, var(--season-sky-ambient) 27%, var(--background));
}

.home-hero-scrim-mobile {
  background-image: linear-gradient(
    to top,
    var(--home-hero-ground) 0%,
    color-mix(in oklab, var(--home-hero-ground) 70%, transparent) 50%,
    color-mix(in oklab, var(--home-hero-ground) 15%, transparent) 100%
  );
}

.home-hero-scrim-left {
  background-image: linear-gradient(
    to right,
    color-mix(in oklab, var(--home-hero-ground) 95%, transparent) 0%,
    color-mix(in oklab, var(--home-hero-ground) 68%, transparent) 32%,
    color-mix(in oklab, var(--home-hero-ground) 22%, transparent) 62%,
    transparent 100%
  );
}

.home-hero-scrim-right {
  background-image: linear-gradient(
    to left,
    color-mix(in oklab, var(--home-hero-ground) 95%, transparent) 0%,
    color-mix(in oklab, var(--home-hero-ground) 68%, transparent) 32%,
    transparent 62%
  );
}

.home-hero-scrim-bottom {
  background-image: linear-gradient(
    to top,
    var(--home-hero-ground) 0%,
    transparent 60%,
    color-mix(in oklab, var(--home-hero-ground) 18%, transparent) 100%
  );
}
</style>
