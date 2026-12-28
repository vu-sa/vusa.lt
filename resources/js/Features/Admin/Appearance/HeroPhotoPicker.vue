<template>
  <div class="flex flex-col gap-6" data-slot="hero-photo-picker">
    <div v-for="group in groups" :key="group.label" class="flex flex-col gap-3">
      <h3 class="text-sm font-semibold text-foreground">
        {{ group.label }}
      </h3>
      <PictureChoice
        v-model="choice"
        :options="group.options"
        :label="group.label"
        name="hero-photo"
        aspect="aspect-[16/9]"
        class="grid-cols-2 sm:grid-cols-3"
      >
        <template #picture="{ option }">
          <img
            :src="option.photo.thumb"
            alt=""
            loading="lazy"
            decoding="async"
            class="absolute inset-0 size-full object-cover"
            :style="{ objectPosition: option.photo.focalPoint ?? '50% 30%' }"
          />
        </template>
      </PictureChoice>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { useUIPreferences } from '@/Composables/useUIPreferences';

import PictureChoice from './PictureChoice.vue';
import type { HeroPhoto } from './types';

const props = defineProps<{
  /** What `auto` shows: the person's own padalinys, or null when a community photo changes daily. */
  ownPhoto: HeroPhoto | null;
  tenantPhotos: HeroPhoto[];
  communityPhotos: HeroPhoto[];
}>();

const { heroPhoto, setHeroPhoto } = useUIPreferences();

const known = computed(
  () => new Set([...props.tenantPhotos, ...props.communityPhotos].map((photo) => photo.key)),
);
/** A chosen photo that is gone falls back to the automatic one, as Pradžia does. */
const choice = computed({
  get: () => (known.value.has(heroPhoto.value) ? heroPhoto.value : 'auto'),
  set: setHeroPhoto,
});

const toOptions = (photos: HeroPhoto[]) =>
  photos.map((photo) => ({ key: photo.key, label: photo.label ?? '', photo }));

const groups = computed(() => {
  const automatic = props.ownPhoto ?? props.communityPhotos[0];

  return [
    {
      label: $t('appearance.background.auto'),
      options: automatic
        ? [
            {
              key: 'auto',
              label: $t(
                props.ownPhoto ? 'appearance.hero_photo.own' : 'appearance.hero_photo.daily',
              ),
              photo: automatic,
            },
          ]
        : [],
    },
    { label: $t('appearance.hero_photo.community'), options: toOptions(props.communityPhotos) },
    { label: $t('appearance.hero_photo.tenants'), options: toOptions(props.tenantPhotos) },
  ].filter((group) => group.options.length > 0);
});
</script>
