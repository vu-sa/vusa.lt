<template>
  <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
    <span
      v-for="mark in marks"
      :key="mark.key"
      :class="['rounded-sm px-1.5 py-0.5 font-medium', mark.class]"
      :data-testid="`comparison-mark-${mark.key}`"
    >
      {{ $t(MARK_KEYS[mark.key] ?? `surveys.comparison.marks.${mark.key}`) }}
    </span>
    <span v-if="row.source && isOtherSource" class="text-muted-foreground">
      {{
        $t('surveys.comparison.from', {
          name: row.source.name[locale] || row.source.name.lt,
          number: String(row.source.number),
        })
      }}
    </span>
  </span>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { SurveyLocale } from '../types';
import type { ComparisonQuestion, ComparisonSection, ComparisonSource } from './types';

const MARK_KEYS: Record<string, string> = {
  changed: 'surveys.comparison.marks.changed',
  added: 'activity.attached',
  removed: 'activity.detached',
  moved: 'surveys.comparison.marks.moved',
};

const CLASSES: Record<string, string> = {
  changed: 'bg-status-attention-surface text-status-attention',
  added: 'bg-status-success-surface text-status-success',
  removed: 'bg-status-danger-surface text-status-danger',
  moved: 'bg-status-info-surface text-status-info',
};

const props = defineProps<{
  row: ComparisonQuestion | ComparisonSection;
  locale: SurveyLocale;
  /** The survey's own template, named once above the list. */
  main: ComparisonSource | null;
}>();

const isOtherSource = computed(
  () =>
    props.row.source?.name.lt !== props.main?.name.lt ||
    props.row.source?.number !== props.main?.number,
);

const marks = computed(() =>
  [
    ...(props.row.status === 'added' ? ['added'] : []),
    ...(props.row.status === 'removed' ? ['removed'] : []),
    ...(props.row.changes.length > 0 ? ['changed'] : []),
    ...(props.row.is_moved ? ['moved'] : []),
  ].map((key) => ({ key, class: CLASSES[key]! })),
);
</script>
