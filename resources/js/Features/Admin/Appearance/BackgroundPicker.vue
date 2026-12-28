<template>
  <PictureChoice
    v-model="choice"
    :options
    :label="$t('appearance.background.title')"
    name="app-background"
    class="grid-cols-2 sm:grid-cols-3"
  >
    <template #picture="{ option }">
      <!-- Automatinis: plain paper and the scene it changes to, side by side. -->
      <span
        v-for="(background, index) in option.pictures"
        :key="background.key"
        :class="[
          'absolute inset-0 bg-background',
          index > 0 && '[clip-path:polygon(62%_0,100%_0,100%_100%,38%_100%)]',
        ]"
      >
        <component :is="background.scene" v-if="background.scene" :cloud-cover="50" preview />
        <span
          v-else
          class="absolute inset-x-[12%] top-[18%] flex flex-col gap-1.5"
          aria-hidden="true"
        >
          <span class="h-1.5 w-1/2 rounded-full bg-foreground/25" />
          <span class="h-1 w-4/5 rounded-full bg-foreground/10" />
          <span class="h-1 w-3/5 rounded-full bg-foreground/10" />
        </span>
      </span>
    </template>
  </PictureChoice>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { useUIPreferences } from '@/Composables/useUIPreferences';

import { BACKGROUNDS, type Background, type BackgroundChoice } from './backgrounds';
import PictureChoice from './PictureChoice.vue';

const { background, setBackground } = useUIPreferences();
const choice = computed({ get: () => background.value, set: setBackground });

const options = computed<{ key: BackgroundChoice; label: string; pictures: Background[] }[]>(() => [
  {
    key: 'auto',
    label: $t('appearance.background.auto'),
    pictures: [BACKGROUNDS.plain, BACKGROUNDS.winter],
  },
  ...Object.values(BACKGROUNDS).map((item) => ({
    key: item.key,
    label: $t(`appearance.background.${item.key}`),
    pictures: [item],
  })),
]);
</script>
