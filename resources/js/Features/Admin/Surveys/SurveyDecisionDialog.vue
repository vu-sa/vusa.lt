<template>
  <Dialog :open @update:open="emit('update:open', $event)">
    <DialogContent class="max-w-lg" data-slot="survey-decision-dialog">
      <DialogHeader>
        <DialogTitle>{{ $t('surveys.approval.dialog_title') }}</DialogTitle>
        <DialogDescription>
          {{ $t('surveys.approval.dialog_description', { name: surveyName }) }}
        </DialogDescription>
      </DialogHeader>

      <div class="flex flex-col gap-4">
        <div v-if="comparison" class="border-y border-border py-3">
          <p class="mb-1 text-xs font-medium text-muted-foreground">
            {{ $t('surveys.comparison.title') }}
          </p>
          <SurveyComparisonSummary :comparison />
        </div>

        <FormSegmentedControl
          v-model="decision"
          :options="decisionOptions"
          :label="$t('visak.statistics.panels.template.decision')"
          test-id-prefix="survey-decision"
        />

        <p class="text-sm text-muted-foreground">
          {{
            decision === 'approved'
              ? $t('surveys.approval.approve_hint')
              : $t('surveys.approval.reject_hint')
          }}
        </p>

        <FormFieldWrapper
          id="survey-decision-notes"
          :label="
            decision === 'rejected'
              ? $t('surveys.approval.reject_notes_label')
              : $t('meetings.item.vote_note')
          "
          :required="decision === 'rejected'"
          :error="notesError"
        >
          <Textarea
            id="survey-decision-notes"
            :model-value="notes"
            maxlength="1000"
            @update:model-value="notes = String($event)"
            rows="3"
            @input="notesError = undefined"
          />
        </FormFieldWrapper>

        <div class="flex justify-end gap-2">
          <Button
            type="button"
            variant="ghost"
            voice="sentence"
            @click="emit('update:open', false)"
          >
            {{ $t('common.cancel') }}
          </Button>
          <Button
            type="button"
            :variant="decision === 'rejected' ? 'destructive' : 'brand'"
            :disabled="processing"
            data-testid="survey-decision-submit"
            @click="submit"
          >
            <Check v-if="decision === 'approved'" aria-hidden="true" />
            <X v-else aria-hidden="true" />
            {{
              decision === 'approved'
                ? $t('surveys.actions.approve')
                : $t('reservations.actions.reject')
            }}
          </Button>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormSegmentedControl, type FormSegmentOption } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Textarea } from '@/Components/ui/textarea';
import { statusRoleClasses } from '@/Constants/statuses';

import SurveyComparisonSummary from './comparison/SurveyComparisonSummary.vue';
import type { SurveyComparisonData } from './comparison/types';

export type SurveyDecisionChoice = 'approved' | 'rejected';

const props = withDefaults(
  defineProps<{
    open: boolean;
    surveyId: string;
    surveyName: string;
    submission: number;
    initialDecision?: SurveyDecisionChoice;
    comparison?: SurveyComparisonData | null;
  }>(),
  {
    initialDecision: 'approved',
    comparison: null,
  },
);

const emit = defineEmits<{
  'update:open': [open: boolean];
  done: [];
}>();

const currentPage = usePage();
const decision = ref<SurveyDecisionChoice>(props.initialDecision);
const notes = ref('');
const notesError = ref<string | undefined>(undefined);
const processing = ref(false);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      decision.value = props.initialDecision;
      notes.value = '';
      notesError.value = undefined;
    }
  },
);

watch(decision, () => {
  notesError.value = undefined;
});

const decisionOptions = computed<FormSegmentOption<SurveyDecisionChoice>[]>(() => [
  {
    value: 'approved',
    label: $t('surveys.actions.approve'),
    icon: Check,
    activeClass: statusRoleClasses.success,
  },
  {
    value: 'rejected',
    label: $t('reservations.actions.reject'),
    icon: X,
    activeClass: statusRoleClasses.danger,
  },
]);

function submit(): void {
  const trimmedNotes = notes.value.trim();

  if (decision.value === 'rejected' && trimmedNotes === '') {
    notesError.value = $t('surveys.approval.reject_notes_required');
    return;
  }

  processing.value = true;

  router.post(
    route('approvals.store'),
    {
      approvable_type: 'survey',
      approvable_id: props.surveyId,
      decision: decision.value,
      notes: trimmedNotes || null,
      step: 1,
      submission: props.submission,
    },
    {
      preserveScroll: true,
      onSuccess: (page) => {
        const flashError =
          (page?.props as { flash?: { error?: string | null } } | undefined)?.flash?.error ??
          currentPage.props.flash?.error ??
          null;
        emit('update:open', false);
        if (flashError) {
          if (flashError === $t('surveys.flash.stale_submission')) {
            router.reload();
          }
          return;
        }
        emit('done');
      },
      onError: (errors) => {
        notesError.value = errors.notes;
      },
      onFinish: () => {
        processing.value = false;
      },
    },
  );
}
</script>
