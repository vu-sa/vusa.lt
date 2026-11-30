<template>
  <SurveyQuestionTemplateForm
    :assignable-tenants
    :question-types
    :scales
    :can-share-globally
    @submit:form="handleSubmit"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import SurveyQuestionTemplateForm, { type TemplateFormData } from '@/Components/AdminForms/SurveyQuestionTemplateForm.vue';
import type { QuestionTypeOption, SurveyScaleOptions, TenantOption } from '@/Components/Surveys';

defineProps<{
  assignableTenants: TenantOption[];
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  canShareGlobally: boolean;
}>();

function handleSubmit(form: InertiaForm<TemplateFormData>): void {
  form.post(route('surveyQuestionTemplates.store'));
}
</script>
