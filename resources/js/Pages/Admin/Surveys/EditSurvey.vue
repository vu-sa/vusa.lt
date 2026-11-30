<template>
  <SurveyForm
    :survey
    :assignable-tenants
    @submit:form="handleSubmit"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import SurveyForm, { type SurveyFormData } from '@/Components/AdminForms/SurveyForm.vue';
import type { SurveyEdit, TenantOption } from '@/Components/Surveys';

const props = defineProps<{
  survey: SurveyEdit;
  assignableTenants: TenantOption[];
}>();

function handleSubmit(form: InertiaForm<SurveyFormData>): void {
  form.patch(route('surveys.update', props.survey.id));
}
</script>
