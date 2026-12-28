<template>
  <section
    id="reading"
    class="scroll-mt-24 space-y-5"
    aria-labelledby="learning-reading-title"
    data-slot="learning-reading"
  >
    <h2
      id="learning-reading-title"
      class="flex items-baseline gap-3 text-xl leading-tight font-semibold text-foreground sm:text-2xl"
    >
      {{ $t('learning.path.reading') }}
      <span v-if="items.length" class="text-sm font-normal text-muted-foreground tabular-nums"
        >{{ items.filter(isResolved).length }}/{{ items.length }}</span
      >
    </h2>
    <section
      v-for="group in groups"
      :key="group.key"
      :aria-labelledby="`reading-${group.key}`"
      :data-group="group.key"
    >
      <h3
        :id="`reading-${group.key}`"
        class="flex items-baseline gap-2 text-sm font-semibold text-foreground"
      >
        {{ group.title }}
        <span class="text-xs font-normal text-muted-foreground tabular-nums"
          >{{ group.items.filter(isResolved).length }}/{{ group.items.length }}</span
        >
      </h3>
      <ul :class="[ROW_LIST_PANEL_CLASS, 'mt-2']">
        <LearningStepRow v-for="item in group.items" :key="item.id" :step="item" compact />
      </ul>
    </section>
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { ROW_LIST_PANEL_CLASS } from '@/Components/Patterns/panel';
import { LearningImportance } from '@/Types/enums';
import type { KnowledgeItemData, SelfLearnedItemData } from '@/Types/learning';

import LearningStepRow from './LearningStepRow.vue';

const props = defineProps<{ items: KnowledgeItemData[]; selfLearned: SelfLearnedItemData[] }>();

const isResolved = (item: KnowledgeItemData | SelfLearnedItemData) =>
  item.state === 'done' || item.state === 'skipped';
const groups = computed(() =>
  [
    ...Object.values(LearningImportance).map((importance) => ({
      key: importance as string,
      title: $t(`learning.importance.${importance}`),
      items: props.items
        .filter((item) => item.importance === importance)
        .sort((a, b) => Number(isResolved(a)) - Number(isResolved(b))),
    })),
    { key: 'self', title: $t('learning.wiki.self_learned'), items: props.selfLearned },
  ].filter((group) => group.items.length),
);
</script>
