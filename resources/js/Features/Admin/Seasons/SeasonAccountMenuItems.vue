<template>
  <!-- The account menu's way into the season settings dialog, or the archive link after the season. -->
  <DropdownMenuItem
    v-if="season"
    data-slot="season-settings-menu-item"
    @select="settingsOpen = true"
  >
    <FirIcon />
    <span>{{ $t('season.settings_title') }}</span>
  </DropdownMenuItem>
  <DropdownMenuItem v-else-if="archive" as-child>
    <Link
      :href="route('seasonTree.show', { year: archive.year })"
      data-slot="season-tree-archive-link"
    >
      <FirIcon />
      <span>{{ $t('season.tree.label', { year: String(archive.year) }) }}</span>
    </Link>
  </DropdownMenuItem>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { DropdownMenuItem } from '@/Components/ui/dropdown-menu';
import type { PageProps } from '@/Types';

import { FirIcon } from './FirIcon';
import { useSeason } from './useSeason';
import { useSeasonSettings } from './useSeasonSettings';

const page = usePage<PageProps>();
const { season } = useSeason();
const { settingsOpen } = useSeasonSettings();
const archive = computed(() => page.props.seasonArchive ?? null);
</script>
