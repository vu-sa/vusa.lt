<template>
  <Skeleton
    v-if="state.status === 'loading'"
    class="ml-auto h-4 w-10"
    data-slot="content-views-cell"
  />
  <span
    v-else-if="state.status === 'ready' && state.views !== null"
    class="block text-right tabular-nums"
    data-slot="content-views-cell"
    >{{ state.views }}</span
  >
  <span v-else class="block text-right text-muted-foreground" data-slot="content-views-cell">
    <span aria-hidden="true">–</span>
    <span class="sr-only">{{
      state.status === 'ready' ? $t('analytics.views_unknown') : $t('analytics.unavailable_title')
    }}</span>
  </span>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Skeleton } from '@/Components/ui/skeleton';

import type { ContentViewsState } from './useContentViews';

defineProps<{
  state: ContentViewsState;
}>();
</script>
