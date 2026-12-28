<template>
  <div class="@container/share flex flex-col gap-4" data-slot="representative-share-bar">
    <!-- The bar shows proportion at a glance; the legend below carries the numbers and the controls. -->
    <div class="flex h-2.5 w-full gap-px bg-muted" aria-hidden="true">
      <span
        v-for="segment in drawn"
        :key="segment.key"
        :class="['h-full', fillClass[segment.tone]]"
        :style="{ flexGrow: segment.value }"
        :data-segment="segment.key"
      />
    </div>
    <ul class="grid grid-cols-2 gap-x-6 gap-y-1 @lg/share:grid-cols-4">
      <li v-for="segment in segments" :key="segment.key">
        <div class="flex flex-col items-start gap-1 py-2" :data-legend="segment.key">
          <span class="text-2xl leading-none font-semibold tabular-nums">{{ segment.value }}</span>
          <span class="flex items-center gap-1.5 text-sm text-muted-foreground">
            <span :class="['size-2.5 shrink-0', fillClass[segment.tone]]" aria-hidden="true" />
            {{ segment.label }}
          </span>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import type { StatusRole } from '@/Constants/statuses';

export interface ShareSegment {
  key: string;
  label: string;
  value: number;
  tone: StatusRole;
}

const props = defineProps<{ segments: ShareSegment[] }>();

const drawn = computed(() => props.segments.filter((segment) => segment.value > 0));

const fillClass: Record<StatusRole, string> = {
  neutral: 'bg-status-neutral',
  info: 'bg-status-info',
  progress: 'bg-status-progress',
  attention: 'bg-status-attention',
  success: 'bg-status-success',
  danger: 'bg-status-danger',
};
</script>
