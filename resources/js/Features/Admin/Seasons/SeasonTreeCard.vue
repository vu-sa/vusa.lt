<template>
  <!-- Phones and small tablets only: wider screens stand the tree in the Pradžia hero. -->
  <OverviewSection :title="$t('season.card.title')" data-slot="season-tree-card">
    <Link
      :href="route('seasonTree.show', { year: tree.year })"
      :class="[
        'group flex items-center gap-5 px-3 py-2 hover:bg-foreground/[0.05]',
        'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
      ]"
    >
      <div class="pointer-events-none h-28 w-24 shrink-0" aria-hidden="true">
        <SeasonTreeThumbnail
          :label="$t('season.tree.label', { year: String(tree.year) })"
          :ornaments="tree.ornaments"
          :snow="tree.snowCover"
        />
      </div>
      <span class="flex min-w-0 flex-col gap-1">
        <span class="text-sm text-muted-foreground">{{
          $t('season.card.count', { count: String(tree.count) })
        }}</span>
        <span
          class="font-bold text-foreground underline-offset-4 group-hover:underline"
          data-slot="season-tree-card-action"
        >
          {{ tree.locked || tree.mineHung ? $t('season.card.view') : $t('season.card.hang') }}
        </span>
        <span
          v-if="tree.unopenedDoors"
          class="flex items-center gap-1.5 text-xs text-muted-foreground"
          data-slot="season-tree-unopened-doors"
        >
          <Gift class="size-3.5 shrink-0" aria-hidden="true" />
          {{ $t('season.calendar.home_doors') }}
        </span>
      </span>
    </Link>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Gift } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import OverviewSection from '@/Components/Patterns/OverviewSection.vue';

import SeasonTreeThumbnail, { type ThumbnailOrnament } from './SeasonTreeThumbnail.vue';

export interface SeasonTreeSummary {
  year: number;
  count: number;
  mineHung: boolean;
  locked: boolean;
  /** Snow on the branches, 0–1, the same as on the tree page. */
  snowCover: number;
  /** The newest ones, for the small tree. */
  ornaments: ThumbnailOrnament[];
  /** An advent door that can already be opened is still shut. */
  unopenedDoors?: boolean;
}

defineProps<{ tree: SeasonTreeSummary }>();
</script>
