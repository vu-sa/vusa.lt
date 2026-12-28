<template>
  <template v-if="season">
    <template v-if="variant === 'icon'">
      <Dialog v-model:open="open">
        <!-- The trigger is also where focus returns after the account menu's item, gone by then, opened the dialog. -->
        <DialogTrigger as-child>
          <Button
            variant="outline"
            size="icon"
            class="size-8 shrink-0 text-muted-foreground pointer-coarse:size-11"
            data-slot="season-settings-open"
            :aria-label="$t('season.settings_title')"
            :title="$t('season.settings_title')"
          >
            <FirIcon class="size-4" />
          </Button>
        </DialogTrigger>

        <DialogContent close-at="corner" class="w-80 gap-0 p-0" data-slot="season-settings-dialog">
          <div class="flex min-h-13 items-center gap-2 border-b border-border px-4 py-3 pr-12">
            <FirIcon class="size-4" />
            <DialogTitle class="u-eyebrow text-xs">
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
            <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{
              $t('season.decorations_description')
            }}</span>
          </CheckControl>
          <Link
            :href="route('profile.appearance')"
            :class="[LINK_ROW, 'gap-4 border-b border-border py-3.5']"
            data-slot="season-settings-appearance-link"
            @click="open = false"
          >
            {{ $t('appearance.background_and_weather') }}
            <ArrowRight class="size-4 text-muted-foreground" aria-hidden="true" />
          </Link>

          <Link
            :href="route('seasonTree.show')"
            :class="[LINK_ROW, 'gap-4 py-3.5']"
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
        <span class="mt-0.5 block text-xs font-normal text-muted-foreground">{{
          $t('season.decorations_description')
        }}</span>
      </CheckControl>
      <Link
        :href="route('seasonTree.show')"
        :class="[LINK_ROW, 'gap-3 py-3']"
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

import CheckControl from '@/Components/Shared/CheckControl.vue';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
  DialogTrigger,
} from '@/Components/ui/dialog';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { FirIcon } from './FirIcon';
import { useSeason } from './useSeason';
import { useSeasonSettings } from './useSeasonSettings';

/** The season's decorations switch and links: a dialog from the desktop top bar (`icon`) or inline rows in the phone menu (`row`). */
withDefaults(defineProps<{ variant?: 'icon' | 'row' }>(), { variant: 'icon' });
const emit = defineEmits<{ navigate: [] }>();

const LINK_ROW = [
  'u-touch flex items-center justify-between px-4 text-sm font-medium text-foreground transition-colors hover:text-brand',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
];

const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations } = useUIPreferences();
const { settingsOpen: open } = useSeasonSettings();
</script>
