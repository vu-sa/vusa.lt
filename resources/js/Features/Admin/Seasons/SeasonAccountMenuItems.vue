<template>
  <!-- The season's switches and tree link inside the account menu's Appearance submenu, or the archive link after the season. -->
  <template v-if="season">
    <DropdownMenuSeparator />
    <DropdownMenuCheckboxItem
      :model-value="seasonalDecorations"
      data-preference="seasonal-decorations"
      class="cursor-pointer rounded-none py-2 pr-3.5 pl-9 text-sm font-medium"
      @select.prevent="setSeasonalDecorations(!seasonalDecorations)"
    >
      {{ $t('season.decorations') }}
    </DropdownMenuCheckboxItem>
    <DropdownMenuCheckboxItem
      :model-value="seasonalWeather"
      data-preference="seasonal-weather"
      class="cursor-pointer rounded-none py-2 pr-3.5 pl-9 text-sm font-medium"
      @select.prevent="setSeasonalWeather(!seasonalWeather)"
    >
      {{ $t('season.weather') }}
    </DropdownMenuCheckboxItem>
    <DropdownMenuItem as-child :class="ITEM">
      <Link :href="route('seasonTree.show')" data-slot="season-tree-link">
        <TreePine class="size-4 shrink-0" aria-hidden="true" />
        <span>{{ $t('season.tree.title') }}</span>
      </Link>
    </DropdownMenuItem>
    <DropdownMenuSeparator />
  </template>
  <DropdownMenuItem v-else-if="archive" as-child :class="ITEM">
    <Link :href="route('seasonTree.show', { year: archive.year })" data-slot="season-tree-archive-link">
      <TreePine class="size-4 shrink-0" aria-hidden="true" />
      <span>{{ $t('season.tree.label', { year: String(archive.year) }) }}</span>
    </Link>
  </DropdownMenuItem>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { TreePine } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { DropdownMenuCheckboxItem, DropdownMenuItem, DropdownMenuSeparator } from '@/Components/ui/dropdown-menu';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { useSeason } from './useSeason';

import type { PageProps } from '@/Types';

/** The account menu's own item styling. */
const ITEM = 'gap-3 px-3.5 py-2 rounded-none cursor-pointer text-sm font-medium';

const page = usePage<PageProps>();
const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations, seasonalWeather, setSeasonalWeather } = useUIPreferences();
const archive = computed(() => page.props.seasonArchive ?? null);
</script>
