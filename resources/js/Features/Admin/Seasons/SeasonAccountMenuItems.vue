<template>
  <!-- The season's switch and tree link inside the account menu's Appearance submenu, or the archive link after the season. -->
  <template v-if="season">
    <DropdownMenuSeparator />
    <DropdownMenuCheckboxItem
      :model-value="seasonalDecorations"
      data-preference="seasonal-decorations"
      @select.prevent="setSeasonalDecorations(!seasonalDecorations)"
    >
      {{ $t('season.decorations') }}
    </DropdownMenuCheckboxItem>
    <DropdownMenuItem as-child>
      <Link :href="route('seasonTree.show')" data-slot="season-tree-link">
        <TreePine aria-hidden="true" />
        <span>{{ $t('season.tree.title') }}</span>
      </Link>
    </DropdownMenuItem>
    <DropdownMenuSeparator />
  </template>
  <DropdownMenuItem v-else-if="archive" as-child>
    <Link :href="route('seasonTree.show', { year: archive.year })" data-slot="season-tree-archive-link">
      <TreePine aria-hidden="true" />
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

const page = usePage<PageProps>();
const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations } = useUIPreferences();
const archive = computed(() => page.props.seasonArchive ?? null);
</script>
