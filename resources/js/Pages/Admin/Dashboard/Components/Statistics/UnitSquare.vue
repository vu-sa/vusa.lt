<template>
  <g :transform="`translate(${x}, ${y})`" :data-unit="institution.id" :data-state="institution.state">
    <title>{{ title }}</title>
    <rect
      :width="size"
      :height="size"
      rx="3"
      :stroke-width="unstaffed ? 2 : 1"
      :stroke-dasharray="unstaffed ? '4 3' : undefined"
      :class="unstaffed ? periodStates[institution.state].unstaffedClass : periodStates[institution.state].squareClass"
      :data-unstaffed="unstaffed || undefined"
    />
    <path
      v-if="!unstaffed && institution.duties_vacant > 0"
      :d="`M ${size - 9} 0 H ${size - 3} Q ${size} 0 ${size} 3 V 9 Z`"
      class="fill-status-danger"
      data-vacancy-mark
    />
    <text
      v-if="figure !== null"
      :x="size / 2"
      :y="size / 2"
      dominant-baseline="central"
      text-anchor="middle"
      :class="[size >= 32 ? 'text-[13px]' : 'text-[12px]', 'font-semibold tabular-nums', periodStates[institution.state].inkClass]"
    >
      {{ figure }}
    </text>
  </g>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { periodStates } from './periodStates';
import { isUnstaffed, squareFigure } from './statisticsLayout';
import type { StatisticsInstitution } from './types';

const props = defineProps<{
  institution: StatisticsInstitution;
  x: number;
  y: number;
  size: number;
}>();

const unstaffed = computed(() => isUnstaffed(props.institution));
const figure = computed(() => squareFigure(props.institution));

const title = computed(() => {
  const { institution } = props;
  const parts = [institution.name, $t(periodStates[institution.state].labelKey), $t('visak.statistics.meetings_short', { count: String(institution.meetings_count) })];
  if (institution.duties_vacant > 0) {
    parts.push($t('visak.statistics.vacancy.count', { vacant: String(institution.duties_vacant), total: String(institution.duties_total) }));
  }

  return parts.join(' · ');
});
</script>
