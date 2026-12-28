<template>
  <CollectionRowList
    :items="alerts"
    frame="panel"
    :item-key="(alert) => alert.key"
    data-slot="overview-alerts"
  >
    <template #default="{ item: alert }">
      <Link
        :href="alert.href"
        :class="cn(ROW_LINK_CLASS, 'group items-center')"
        :data-alert="alert.key"
      >
        <span :class="[ROW_TITLE_CLASS, 'min-w-0 flex-1 truncate']">{{ alert.label }}</span>
        <span
          :class="[
            'shrink-0 text-sm font-semibold tabular-nums',
            alert.quiet ? 'text-muted-foreground' : 'text-status-attention',
          ]"
          >{{ alert.count }}</span
        >
        <ChevronRight
          class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-data-loading:invisible"
          aria-hidden="true"
        />
      </Link>
    </template>
  </CollectionRowList>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import { cn } from '@/Utils/Shadcn/utils';

export interface OverviewAlert {
  key: string;
  label: string;
  count: number;
  href: string;
  /** Worth knowing, but nothing to do about it. */
  quiet?: boolean;
}

/** Counts that need someone's attention, each opening the list it counts. */
defineProps<{ alerts: OverviewAlert[] }>();
</script>
