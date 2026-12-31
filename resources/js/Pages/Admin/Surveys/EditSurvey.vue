<template>
  <SurveyForm :survey :assignable-tenants @submit:form="handleSubmit" />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import type { SurveyEdit, TenantOption } from '@/Features/Admin/Surveys';
import SurveyForm, { type SurveyFormData } from '@/Features/Admin/Surveys/SurveyForm.vue';

const props = defineProps<{
  survey: SurveyEdit;
  assignableTenants: TenantOption[];
}>();

function handleSubmit(form: InertiaForm<SurveyFormData>): void {
  form.patch(route('surveys.update', props.survey.id));
}
</script>
