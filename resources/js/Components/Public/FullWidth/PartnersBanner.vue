<template>
  <SectionBand divider="top" spacing="tight" :aria-labelledby="headingId">
    <EyebrowLabel
      :id="headingId"
      :text="$t('accessibility.partner_organizations')"
      class="text-center text-muted-foreground"
    />

    <RuledGrid
      as="ul"
      :columns="{ base: 2, sm: 3, lg: 5 }"
      align="center"
      top-rule="full"
      class="mt-6"
    >
      <li v-for="banner in banners" :key="banner.id">
        <SmartLink
          :href="safeHref(banner.link_url || null)"
          :aria-label="`${$t('accessibility.visit')} ${banner.title}`"
          :class="[
            'flex h-full items-center justify-center px-4 py-6 text-center',
            banner.link_url &&
              'group transition-colors hover:bg-secondary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          ]"
        >
          <MediaImage
            v-if="banner.image_media?.thumb ?? banner.image_url"
            :image="banner.image_media"
            sizes="200px"
            :src="banner.image_url"
            :alt="banner.title"
            loading="lazy"
            :class="[
              PARTNER_LOGO_CLASS,
              'transition-[filter] duration-300',
              'grayscale group-hover:grayscale-0',
              // Dark logos need inverting to read against the near-black canvas — but only at
              // rest. Reversing the invert on hover would recolour the mark in dark mode too,
              // which is the light-mode-only affordance; `dark:group-hover:grayscale` re-asserts
              // grayscale on hover to cancel the plain (light-mode) `group-hover:grayscale-0`.
              'dark:invert dark:group-hover:grayscale',
            ]"
          />
          <span
            v-else
            class="text-base leading-tight font-bold tracking-wide text-foreground uppercase transition-colors group-hover:text-brand"
          >
            {{ banner.title }}
          </span>
        </SmartLink>
      </li>
    </RuledGrid>
  </SectionBand>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { useId } from 'vue';

import { RuledGrid } from '@/Components/Brand';
import MediaImage from '@/Components/Brand/MediaImage.vue';
import { EyebrowLabel, SectionBand } from '@/Components/Public/Base';
import SmartLink from '@/Components/Public/SmartLink.vue';
import { PARTNER_LOGO_CLASS } from '@/Constants/partnerLogo';
import { safeHref } from '@/Utils/safeHref';

defineProps<{
  banners: App.Entities.Banner[];
}>();

const headingId = useId();
</script>
