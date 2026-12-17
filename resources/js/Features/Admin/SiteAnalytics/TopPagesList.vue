<template>
  <ol class="divide-y divide-border border-y border-border" data-slot="top-pages">
    <li v-for="(page, index) in pages" :key="page.path" class="grid grid-cols-[1.5rem_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 py-2.5">
      <span class="text-xs tabular-nums text-muted-foreground">{{ index + 1 }}</span>

      <div class="flex min-w-0 flex-col gap-1">
        <Link v-if="page.editUrl" :href="page.editUrl" class="truncate text-sm font-medium text-foreground underline-offset-4 hover:underline">
          {{ page.title ?? page.path }}
        </Link>
        <span v-else class="truncate text-sm text-foreground">{{ page.title ?? page.path }}</span>
        <span v-if="page.title" class="truncate text-xs text-muted-foreground">{{ page.path }}</span>
        <span class="h-1 bg-brand-fill/25" :style="{ width: `${(page.views / topViews) * 100}%` }" aria-hidden="true" />
      </div>

      <span class="text-sm font-semibold tabular-nums">{{ page.views }}</span>
    </li>
  </ol>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import type { AnalyticsOverviewData } from '@/Types/api.d';

const props = defineProps<{
  pages: AnalyticsOverviewData['topPages'];
}>();

const topViews = computed(() => Math.max(1, ...props.pages.map(page => page.views)));
</script>
