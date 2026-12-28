<template>
  <div>
    <p v-if="heading" class="mb-1 text-sm font-semibold">
      {{ heading }}
    </p>
    <dl class="max-w-72 text-sm">
      <div
        v-for="fact in facts"
        :key="fact.label"
        class="flex items-baseline justify-between gap-4 py-1"
      >
        <dt class="text-muted-foreground">
          {{ fact.label }}
        </dt>
        <dd class="shrink-0 font-semibold tabular-nums">
          {{ fact.value }}
        </dd>
      </div>
    </dl>
  </div>
</template>

<script setup lang="ts">
import type { TermFact } from './termSteps';

defineProps<{ facts: TermFact[]; heading?: string }>();
</script>
