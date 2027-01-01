<template>
  <div class="space-y-1 text-sm" data-testid="comparison-summary">
    <p v-if="lines.length === 0" class="text-foreground">
      {{ $t('surveys.comparison.identical') }}
    </p>
    <p v-for="line in lines" :key="line" class="text-foreground">
      {{ line }}
    </p>
    <p
      v-if="comparison.is_anonymity_removed"
      class="flex items-start gap-2 font-medium text-status-attention"
      data-testid="comparison-anonymity"
    >
      <TriangleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      {{ $t('surveys.comparison.anonymity_removed') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { comparisonLines } from './comparisonSummary';
import type { SurveyComparisonData } from './types';

const props = defineProps<{
  comparison: SurveyComparisonData;
}>();

const lines = computed(() => comparisonLines(props.comparison, $t, $tChoice));
</script>
