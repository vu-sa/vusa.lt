<template>
  <template v-if="season">
    <template v-if="variant === 'icon'">
      <Button
        variant="ghost"
        size="icon"
        class="size-8 shrink-0 border border-border text-muted-foreground hover:border-brand hover:text-foreground pointer-coarse:size-11"
        data-slot="season-settings-open"
        aria-haspopup="dialog"
        :aria-expanded="open"
        :aria-label="$t('season.settings_title')"
        :title="$t('season.settings_title')"
        @click="open = true"
      >
        <FirIcon class="size-4" />
      </Button>

      <Dialog v-model:open="open">
        <DialogContent class="w-80 gap-0 p-0" data-slot="season-settings-dialog">
          <div class="flex items-center gap-2 border-b border-border px-4 py-3 pr-12">
            <FirIcon class="size-4" />
            <DialogTitle class="u-eyebrow">
              {{ $t('season.settings_title') }}
            </DialogTitle>
          </div>
          <DialogDescription class="sr-only">
            {{ $t('season.settings_description') }}
          </DialogDescription>

          <CheckControl
            data-preference="seasonal-decorations"
            :model-value="seasonalDecorations"
            class="border-b border-border"
            @update:model-value="setSeasonalDecorations"
          >
            <span class="block">{{ $t('season.decorations') }}</span>
            <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{ $t('season.decorations_description') }}</span>
          </CheckControl>
          <CheckControl
            data-preference="seasonal-weather"
            :model-value="seasonalWeather"
            class="border-b border-border"
            @update:model-value="setSeasonalWeather"
          >
            <span class="block">{{ $t('season.weather') }}</span>
            <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{ $t('season.weather_description') }}</span>
          </CheckControl>

          <Link
            :href="route('seasonTree.show')"
            :class="[
              'u-touch flex items-center justify-between gap-4 px-4 py-3.5 text-sm font-medium text-foreground transition-colors hover:text-brand',
              'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
            ]"
            data-slot="season-settings-tree-link"
            @click="open = false"
          >
            {{ $t('season.tree.title') }}
            <ArrowRight class="size-4 text-muted-foreground" aria-hidden="true" />
          </Link>
        </DialogContent>
      </Dialog>
    </template>

    <!-- Inside the full-screen phone menu, render controls inline instead of opening a nested dialog behind z-[60]. -->
    <div v-else class="mt-1 border-t border-border/60 pt-1" data-slot="season-settings-inline">
      <CheckControl
        data-preference="seasonal-decorations"
        :model-value="seasonalDecorations"
        @update:model-value="setSeasonalDecorations"
      >
        <span class="block">{{ $t('season.decorations') }}</span>
        <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{ $t('season.decorations_description') }}</span>
      </CheckControl>
      <CheckControl
        data-preference="seasonal-weather"
        :model-value="seasonalWeather"
        @update:model-value="setSeasonalWeather"
      >
        <span class="block">{{ $t('season.weather') }}</span>
        <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{ $t('season.weather_description') }}</span>
      </CheckControl>
      <Link
        :href="route('seasonTree.show')"
        :class="[
          'u-touch flex items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-foreground transition-colors hover:text-brand',
          'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
        ]"
        data-slot="season-settings-tree-link"
        @click="emit('navigate')"
      >
        <span class="flex items-center gap-3">
          <FirIcon class="size-5 text-muted-foreground" />
          {{ $t('season.tree.title') }}
        </span>
        <ArrowRight class="size-4 text-muted-foreground" aria-hidden="true" />
      </Link>
    </div>
  </template>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import CheckControl from '@/Components/Shared/CheckControl.vue';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { FirIcon } from './FirIcon';
import { useSeason } from './useSeason';

/** The season's two switches: a dialog from the desktop top bar (`icon`) or inline rows in the phone menu (`row`). */
withDefaults(defineProps<{ variant?: 'icon' | 'row' }>(), { variant: 'icon' });
const emit = defineEmits<{ navigate: [] }>();

const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations, seasonalWeather, setSeasonalWeather } = useUIPreferences();
const open = ref(false);
</script>
