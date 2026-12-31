<template>
  <div class="@container/result-matrix">
    <div class="hidden overflow-x-auto @2xl/result-matrix:block">
      <table class="w-full border-collapse text-sm" data-testid="result-matrix">
        <thead>
          <tr class="border-b border-border align-bottom text-xs text-muted-foreground">
            <th scope="col" class="pr-4 pb-2 text-left font-medium">
              <span class="sr-only">{{ $t('surveys.flow.rule_row') }}</span>
            </th>
            <th
              v-for="choice in rows[0]?.choices ?? []"
              :key="choice.code"
              scope="col"
              class="max-w-28 px-1.5 pb-2 text-center font-medium hyphens-auto"
            >
              {{ choice.label }}
            </th>
            <th scope="col" class="pb-2 pl-3 text-right font-medium">
              {{ $t('surveys.results.average') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.code" class="border-b border-border">
            <th scope="row" class="py-2 pr-4 text-left font-medium text-foreground">
              {{ row.label }}
              <span class="block text-xs font-normal text-muted-foreground">
                {{ $t('surveys.results.answered', { count: String(row.answered) }) }}
              </span>
            </th>
            <td v-for="choice in row.choices" :key="choice.code" class="p-0.5">
              <div
                class="flex min-h-11 flex-col items-center justify-center text-foreground tabular-nums"
                :style="{ backgroundColor: tint(choice.count, row.answered) }"
              >
                <span class="font-semibold">{{ formatShare(choice.count, row.answered) }}</span>
                <span class="text-xs">{{ choice.count }}</span>
              </div>
            </td>
            <td class="py-2 pl-3 text-right font-semibold text-foreground tabular-nums">
              {{ formatNumber(row.average, locale) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="divide-y divide-border @2xl/result-matrix:hidden">
      <div v-for="row in rows" :key="row.code" class="space-y-3 py-4 first:pt-0 last:pb-0">
        <div>
          <p class="text-sm font-medium text-foreground">
            {{ row.label }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ $t('surveys.results.answered', { count: String(row.answered) }) }}
            <template v-if="row.average !== null">
              ·
              {{
                $t('surveys.results.average_value', { value: formatNumber(row.average, locale) })
              }}
            </template>
          </p>
        </div>
        <SurveyResultBars :choices="row.choices" :total="row.answered" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { formatNumber, formatShare, share } from './format';
import SurveyResultBars from './SurveyResultBars.vue';
import type { ResultRow } from './types';

defineProps<{
  rows: ResultRow[];
  locale: string;
}>();

/** Capped so the text stays readable on the darkest cell in both themes. */
const MAX_TINT = 30;

function tint(count: number, of: number): string {
  return `color-mix(in oklab, var(--plot-a) ${(share(count, of) / 100) * MAX_TINT}%, transparent)`;
}
</script>
