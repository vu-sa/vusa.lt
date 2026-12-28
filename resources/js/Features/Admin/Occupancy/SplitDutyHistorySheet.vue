<template>
  <SheetForm
    v-model:open="open"
    :title="$t('dutiables.split.action')"
    :description="$t('dutiables.split.split_hint')"
    :save-label="$t('dutiables.split.action')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :disabled="!institution || !form.effective_on"
    @submit="submit"
  >
    <InstitutionSheetField
      id="split-institution"
      v-model="institution"
      :label="$t('dutiables.split.previous_institution')"
      :excluded-id="institutionId"
      :error="form.errors.previous_institution_id"
    >
      <FormFieldWrapper
        id="split-effective-on"
        :label="$t('Nuo')"
        required
        :error="form.errors.effective_on"
      >
        <DatePicker
          :model-value="form.effective_on"
          @update:model-value="
            (value?: Date) => (form.effective_on = value ? formatDate(value) : '')
          "
        />
      </FormFieldWrapper>
      <p
        v-if="form.effective_on"
        class="text-sm text-muted-foreground tabular-nums"
        data-testid="split-preview"
      >
        {{ $t('dutiables.split.preview', preview) }}
      </p>
    </InstitutionSheetField>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import InstitutionSheetField from '@/Components/Institutions/InstitutionSheetField.vue';
import { SheetForm } from '@/Components/Patterns';
import { DatePicker } from '@/Components/ui/date-picker';
import { formatDate } from '@/Utils/dateTime';

export interface DutySplitSuggestion {
  institution: { id: string; name: string };
  date: string;
}

/** Sends a duty's earlier terms back to the institution they were served in, after a reorganisation. */
const props = defineProps<{
  dutyId: string;
  institutionId: string;
  suggestion: DutySplitSuggestion | null;
  terms: { start_date: string; end_date: string | null }[];
}>();

const open = defineModel<boolean>('open', { required: true });

const institution = ref<{ id: string; name: string } | null>(null);
const form = useForm({ previous_institution_id: '', effective_on: '' });

const preview = computed(() => {
  const earlier = props.terms.filter((term) => term.start_date.slice(0, 10) < form.effective_on);
  const moved = earlier.filter(
    (term) => term.end_date !== null && term.end_date.slice(0, 10) < form.effective_on,
  ).length;

  return { moved: String(moved), split: String(earlier.length - moved) };
});

watch(
  open,
  (isOpen) => {
    if (isOpen) {
      institution.value = props.suggestion?.institution ?? null;
      form.defaults({ previous_institution_id: '', effective_on: props.suggestion?.date ?? '' });
      form.reset();
      form.clearErrors();
    }
  },
  { immediate: true },
);

function submit(): void {
  form
    .transform((data) => ({ ...data, previous_institution_id: institution.value?.id ?? '' }))
    .post(route('duties.splitHistory', props.dutyId), {
      preserveScroll: true,
      onSuccess: () => {
        form.defaults();
        open.value = false;
      },
    });
}
</script>
