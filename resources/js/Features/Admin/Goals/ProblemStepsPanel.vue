<template>
  <div class="space-y-4" data-testid="problem-steps-panel">
    <OverviewSection
      variant="home"
      :content-ruled="steps.length > 0"
      :title="$t('goals.sections.steps')"
      :icon="ListChecks"
    >
      <template #actions>
        <Badge variant="outline">
          {{ $t('goals.experimental') }}
        </Badge>
        <Button
          v-if="canUpdate"
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openStep(null)"
        >
          <Plus class="size-4" />
          {{ entityText('add', 'step') }}
        </Button>
      </template>
      <GoalStepList
        :steps
        :can-update
        other-side="goal"
        @edit="openStep"
        @delete="stepToDelete = $event"
      />
      <p v-if="!steps.length" class="text-sm text-muted-foreground">
        {{ $t('goals.steps.empty_description') }}
      </p>
    </OverviewSection>

    <StepSheetForm
      v-model:open="stepOpen"
      :parent="{ type: 'problem', id: problemId }"
      :step="editingStep"
      :link-options="goals.map((goal) => ({ id: goal.id, title: goal.title }))"
    />

    <ConfirmDialog
      :open="stepToDelete !== null"
      v-bind="
        deleteDialog(stepToDelete ? translatedText(stepToDelete.title, getActiveLanguage()) : '', {
          entity: 'step',
          irreversible: true,
          note: $t('goals.steps.delete_description'),
        })
      "
      @update:open="!$event && (stepToDelete = null)"
      @confirm="deleteStep"
    />
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ListChecks, Plus } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { ConfirmDialog, OverviewSection } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

import GoalStepList from './GoalStepList.vue';
import StepSheetForm from './StepSheetForm.vue';
import { translatedText, type GoalStep, type LinkedGoal } from './types';

const props = defineProps<{
  problemId: string;
  steps: GoalStep[];
  /** The problem's goals, which a step may also count towards. */
  goals: LinkedGoal[];
  canUpdate: boolean;
}>();

const stepOpen = ref(false);
const editingStep = ref<GoalStep | null>(null);
const stepToDelete = ref<GoalStep | null>(null);

function openStep(step: GoalStep | null): void {
  editingStep.value = step;
  stepOpen.value = true;
}

function deleteStep(): void {
  if (!stepToDelete.value) {
    return;
  }
  const { id } = stepToDelete.value;
  stepToDelete.value = null;
  router.delete(route('problems.steps.destroy', { problem: props.problemId, step: id }), {
    preserveScroll: true,
  });
}
</script>
