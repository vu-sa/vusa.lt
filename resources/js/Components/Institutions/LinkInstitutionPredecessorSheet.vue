<template>
  <SheetForm
    v-model:open="open"
    :title="$t('institutions.succession.link')"
    :processing="form.processing"
    :dirty="institution !== null || form.isDirty"
    :disabled="!institution || !form.effective_on"
    @submit="submit"
  >
    <ChangeSummary
      :changes="[
        $t('institutions.succession.changes.shown'),
        $t('institutions.succession.changes.redirect'),
      ]"
      :stays="[
        $t('institutions.succession.stays.records'),
        $t('institutions.succession.stays.access'),
        $t('institutions.succession.stays.archive'),
      ]"
      :docs-href="docsHref"
    />
    <InstitutionSheetField
      id="predecessor-institution"
      v-model="institution"
      :label="$t('dutiables.split.previous_institution')"
      :excluded-id="institutionId"
      :error="form.errors.predecessor_id"
    >
      <FormFieldWrapper
        id="succession-effective-on"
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
    </InstitutionSheetField>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { ChangeSummary, SheetForm } from '@/Components/Patterns';
import { DatePicker } from '@/Components/ui/date-picker';
import { useDocsHref } from '@/Composables/useDocsHref';
import { formatDate } from '@/Utils/dateTime';

import InstitutionSheetField from './InstitutionSheetField.vue';

/** Records that this institution carries on another's work. For access between two working institutions, use a relationship. */
const props = defineProps<{
  institutionId: string;
  /** The day already recorded for another predecessor: several usually merge at once. */
  suggestedDate?: string;
}>();

const docsHref = useDocsHref('/visak/institucijos#pertvarkymas');
const open = defineModel<boolean>('open', { required: true });
const institution = ref<{ id: string; name: string } | null>(null);
const form = useForm({ predecessor_id: '', effective_on: '' });

watch(
  open,
  (isOpen) => {
    if (isOpen) {
      institution.value = null;
      form.defaults({ predecessor_id: '', effective_on: props.suggestedDate ?? '' });
      form.reset();
      form.clearErrors();
    }
  },
  { immediate: true },
);

function submit(): void {
  form
    .transform((data) => ({ ...data, predecessor_id: institution.value?.id ?? '' }))
    .post(route('institutions.predecessors.store', props.institutionId), {
      preserveScroll: true,
      onSuccess: () => {
        form.defaults();
        open.value = false;
      },
    });
}
</script>
