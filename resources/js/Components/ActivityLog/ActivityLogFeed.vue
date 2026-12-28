<template>
  <div>
    <div v-if="loading" class="space-y-4">
      <div v-for="i in 3" :key="i" class="space-y-2">
        <div class="flex items-center gap-2">
          <Skeleton class="size-6" />
          <Skeleton class="h-4 w-24" />
        </div>
        <Skeleton class="ml-8 h-10" />
      </div>
    </div>

    <div v-else-if="entries.length === 0" class="py-8 text-center">
      <p class="text-sm text-muted-foreground">
        {{ $t('activity.empty') }}
      </p>
    </div>

    <div v-else class="flex flex-col gap-4">
      <div
        v-for="entry in entries"
        :key="entry.id"
        class="border-b border-border pb-4 last:border-0 last:pb-0"
      >
        <ActivityLogEntry :entry />
      </div>

      <Button
        v-if="hasMore"
        variant="outline"
        size="sm"
        class="w-full"
        :disabled="loadingMore"
        @click="$emit('load-more')"
      >
        {{ loadingMore ? $t('common.loading') : $t('common.show_more') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import type { ActivityEntry } from '@/Types/activityLog';

import ActivityLogEntry from './ActivityLogEntry.vue';

withDefaults(
  defineProps<{
    entries: ActivityEntry[];
    loading?: boolean;
    loadingMore?: boolean;
    hasMore?: boolean;
  }>(),
  {
    loading: false,
    loadingMore: false,
    hasMore: false,
  },
);

defineEmits<{
  'load-more': [];
}>();
</script>
