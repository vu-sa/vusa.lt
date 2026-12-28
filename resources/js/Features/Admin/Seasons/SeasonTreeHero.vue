<template>
  <!-- The shared tree stands on the hero's bottom edge, right side; the greeting keeps the left. -->
  <Link
    :href="route('seasonTree.show', { year: tree.year })"
    :class="[
      'season-enter-fade group flex h-full items-end gap-5',
      'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
    ]"
    data-slot="season-tree-hero"
  >
    <span class="mb-7 flex flex-col items-end text-right whitespace-nowrap">
      <span class="text-2xs font-bold tracking-[0.2em] text-muted-foreground uppercase">{{
        $t('season.card.title')
      }}</span>
      <span
        class="mt-1 text-sm font-bold text-foreground underline-offset-4 group-hover:underline"
        data-slot="season-tree-card-action"
      >
        {{ tree.locked || tree.mineHung ? $t('season.card.view') : $t('season.card.hang') }}
      </span>
      <!-- The details stay small, under the way in. -->
      <span class="mt-3 text-xs text-muted-foreground">{{
        $t('season.card.count', { count: String(tree.count) })
      }}</span>
      <span
        v-if="tree.unopenedDoors"
        class="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground"
        data-slot="season-tree-unopened-doors"
      >
        <Gift class="size-3 shrink-0" aria-hidden="true" />
        {{ $t('season.calendar.home_doors') }}
      </span>
    </span>
    <span class="pointer-events-none block aspect-[5/6] h-[calc(100%-0.5rem)]" aria-hidden="true">
      <SeasonTreeThumbnail
        :label="$t('season.tree.label', { year: String(tree.year) })"
        :ornaments="tree.ornaments"
        :snow="tree.snowCover"
      />
    </span>
  </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Gift } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { SeasonTreeSummary } from './SeasonTreeCard.vue';
import SeasonTreeThumbnail from './SeasonTreeThumbnail.vue';

defineProps<{ tree: SeasonTreeSummary }>();
</script>
