<template>
  <!-- The way to the tree in the account menu, or to last winter's after it; the switches sit behind the top bar's tree button. -->
  <template v-if="season">
    <DropdownMenuItem as-child :class="ITEM">
      <Link :href="route('seasonTree.show')" data-slot="season-tree-link">
        <TreePine class="size-4 shrink-0" aria-hidden="true" />
        <span>{{ $t('season.tree.title') }}</span>
      </Link>
    </DropdownMenuItem>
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

import { DropdownMenuItem } from '@/Components/ui/dropdown-menu';
import type { PageProps } from '@/Types';

import { useSeason } from './useSeason';

/** The account menu's own item styling. */
const ITEM = 'gap-3 px-3.5 py-2 rounded-none cursor-pointer text-sm font-medium';

const page = usePage<PageProps>();
const { season } = useSeason();
const archive = computed(() => page.props.seasonArchive ?? null);
</script>
