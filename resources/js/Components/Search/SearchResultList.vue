<template>
  <div class="flex min-h-0 flex-1 flex-col">
    <!-- Error -->
    <div
      v-if="error"
      class="m-3 border border-status-attention-border bg-status-attention-surface p-3"
    >
      <p class="flex items-center gap-2 text-sm text-status-attention">
        <Clock class="size-4 shrink-0" />
        {{ error }}
      </p>
    </div>

    <!-- Loading skeleton -->
    <div v-else-if="isLoading && hits.length === 0" class="space-y-1 p-2">
      <div v-for="i in 8" :key="i" class="flex items-center gap-3 px-3 py-2.5">
        <Skeleton class="size-10" />
        <div class="flex-1 space-y-2">
          <Skeleton class="h-4 w-3/4" />
          <Skeleton class="h-3 w-1/2" />
        </div>
      </div>
    </div>

    <!-- Empty -->
    <div
      v-else-if="hits.length === 0"
      class="flex flex-1 flex-col items-center justify-center px-6 py-16 text-center"
    >
      <div class="mb-4 flex size-12 items-center justify-center bg-(--inset)">
        <component :is="hasSearched ? SearchX : Sparkles" class="size-6 text-muted-foreground/50" />
      </div>
      <p class="text-sm font-medium text-foreground">
        {{ hasSearched ? emptyMessage : $t('Pradėk rašyti') }}
      </p>
      <p class="mt-1 text-xs text-muted-foreground">
        {{
          hasSearched
            ? $t('Pabandyk kitą paieškos frazę')
            : $t('Ieškok visose tau prieinamose srityse vienu metu')
        }}
      </p>
    </div>

    <!-- Results -->
    <div
      v-else
      class="min-h-0 flex-1 divide-y divide-border/60 overflow-y-auto"
      data-slot="search-results"
    >
      <SearchResultListItem
        v-for="hit in hits"
        :key="hit.id"
        :hit
        :selected="hit.id === selectedId"
        :selectable
        :multiple
        :checked="selectedIds?.has(hit.id)"
        :disabled="disabledIds?.has(hit.id)"
        @select="$emit('select', hit)"
        @preview="$emit('preview', hit)"
        @toggle="$emit('toggle', hit)"
      />

      <div v-if="hasMore" class="p-2">
        <Button
          type="button"
          variant="outline"
          voice="sentence"
          size="sm"
          class="w-full"
          :disabled="isLoadingMore"
          @click="$emit('loadMore')"
        >
          <Loader2 v-if="isLoadingMore" class="mr-2 size-4 animate-spin" />
          {{ $t('common.show_more') }}
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Clock, Sparkles, SearchX, Loader2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';

import SearchResultListItem from './SearchResultListItem.vue';

withDefaults(
  defineProps<{
    hits: NormalizedSearchHit[];
    selectedId?: string;
    isLoading?: boolean;
    isLoadingMore?: boolean;
    hasMore?: boolean;
    hasSearched?: boolean;
    error?: string | null;
    emptyMessage?: string;
    /** Selection mode (checkbox/radio affordance per row). */
    selectable?: boolean;
    multiple?: boolean;
    /** Ids currently in the selection. */
    selectedIds?: Set<string>;
    /** Ids that cannot be toggled. */
    disabledIds?: Set<string>;
  }>(),
  {
    isLoading: false,
    isLoadingMore: false,
    hasMore: false,
    hasSearched: false,
    error: null,
    emptyMessage: '',
    selectable: false,
    multiple: false,
  },
);

defineEmits<{
  select: [hit: NormalizedSearchHit];
  preview: [hit: NormalizedSearchHit];
  toggle: [hit: NormalizedSearchHit];
  loadMore: [];
}>();
</script>
