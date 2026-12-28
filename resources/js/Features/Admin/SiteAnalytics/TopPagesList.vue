<template>
  <ol class="divide-y divide-border border-y border-border" data-slot="top-pages">
    <li
      v-for="(page, index) in pages"
      :key="page.path"
      class="grid grid-cols-[1.5rem_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 py-2.5"
    >
      <span class="text-xs text-muted-foreground tabular-nums">{{ index + 1 }}</span>

      <div class="flex min-w-0 flex-col gap-1">
        <Link
          v-if="page.editUrl"
          :href="page.editUrl"
          class="truncate text-sm font-medium text-foreground underline-offset-4 hover:underline"
        >
          {{ page.title ?? page.path }}
        </Link>
        <span v-else class="truncate text-sm text-foreground">{{ nameOf(page) ?? page.path }}</span>
        <span v-if="nameOf(page)" class="truncate text-xs text-muted-foreground">{{
          page.path
        }}</span>
      </div>

      <span class="text-sm font-semibold tabular-nums">{{ page.views }}</span>
    </li>
  </ol>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import type { AnalyticsOverviewData } from '@/Types/api.d';

defineProps<{
  pages: AnalyticsOverviewData['topPages'];
}>();

const nameOf = (page: AnalyticsOverviewData['topPages'][number]) =>
  page.title ?? (page.kind === 'home' ? $t('analytics.kinds.home') : null);
</script>
