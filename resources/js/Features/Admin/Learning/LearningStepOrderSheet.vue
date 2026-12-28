<template>
  <SheetForm
    v-model:open="open"
    :title="$t('Keisti tvarką')"
    :dirty="changed"
    :processing="saving"
    :disabled="!changed"
    :save-label="$t('Išsaugoti tvarką')"
    save-voice="sentence"
    @submit="save"
  >
    <section
      v-for="group in groups"
      :key="group.key"
      :aria-labelledby="`step-order-${group.key}`"
      :data-group="group.key"
    >
      <h3 :id="`step-order-${group.key}`" class="mb-2 text-sm font-semibold text-foreground">
        {{ group.label }}
      </h3>
      <SortableRowList
        v-model:items="group.steps"
        frame="box"
        :item-key="(step: LearningLibraryStep) => step.id"
        :item-label="(step: LearningLibraryStep) => step.title"
        :disabled="saving"
      >
        <template #default="{ item: step }">
          <p :class="['truncate py-2.5 font-semibold', !step.isActive && 'text-muted-foreground']">
            {{ step.title }}
          </p>
        </template>
      </SortableRowList>
    </section>
  </SheetForm>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import { SheetForm } from '@/Components/Patterns';
import { LearningStage, LearningStepArea, LearningStepKind } from '@/Types/enums';
import type { LearningLibraryStep } from '@/Types/learning';

/** The steps in the groups the path page shows them in, so moving a row does what it looks like. */
const props = defineProps<{ steps: LearningLibraryStep[] }>();
const open = defineModel<boolean>('open', { required: true });

const groupKey = (step: LearningLibraryStep): string => {
  if (step.kind === LearningStepKind.MeetingPrep) return 'meeting_prep';
  if (step.area === LearningStepArea.Platform) return 'setup';
  return (
    Object.values(LearningStage).find((stage) =>
      step.audiences.some((audience) => audience.stage === stage),
    ) ?? LearningStage.BeforeStart
  );
};
const labels = computed<[string, string][]>(() => [
  ['setup', $t('learning.path.setup')],
  ...Object.values(LearningStage).map((stage): [string, string] => [
    stage,
    $t(`learning.stages.${stage}`),
  ]),
  ['meeting_prep', $t('learning.kinds.meeting_prep')],
]);
const grouped = () =>
  labels.value
    .map(([key, label]) => ({
      key,
      label,
      steps: props.steps.filter((step) => groupKey(step) === key),
    }))
    .filter((group) => group.steps.length > 0);

const groups = ref(grouped());
const saving = ref(false);
const ids = (list: { steps: LearningLibraryStep[] }[]) =>
  list.flatMap((group) => group.steps.map((step) => step.id));
const changed = computed(() => ids(groups.value).join() !== ids(grouped()).join());

watch(open, (visible) => {
  if (visible) groups.value = grouped();
});

function save(): void {
  saving.value = true;
  router.post(
    route('learningSteps.reorder'),
    { steps: ids(groups.value) },
    {
      preserveScroll: true,
      onSuccess: () => {
        open.value = false;
      },
      onFinish: () => {
        saving.value = false;
      },
    },
  );
}
</script>
