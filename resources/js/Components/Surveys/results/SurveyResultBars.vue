<template>
  <ul class="space-y-3" data-testid="result-bars">
    <li v-for="choice in choices" :key="choice.code">
      <div class="flex items-baseline justify-between gap-4 text-sm">
        <span class="min-w-0 break-words text-foreground">{{ choice.label }}</span>
        <span class="shrink-0 tabular-nums text-muted-foreground">
          <span class="font-semibold text-foreground">{{ formatShare(choice.count, total) }}</span>
          · {{ choice.count }}
        </span>
      </div>
      <div class="mt-1.5 h-2 bg-secondary" aria-hidden="true">
        <div
          class="h-full rounded-r-sm bg-foreground/75"
          :style="{ width: `${share(choice.count, total)}%` }"
          data-testid="result-bar"
        />
      </div>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { formatShare, share } from './format';
import type { ResultChoice } from './types';

defineProps<{
  choices: ResultChoice[];
  total: number;
}>();
</script>
