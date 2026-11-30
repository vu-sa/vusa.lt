<template>
  <SurveyForm
    :assignable-tenants
    @submit:form="handleSubmit"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import SurveyForm, { type SurveyFormData } from '@/Components/AdminForms/SurveyForm.vue';
import type { TenantOption } from '@/Components/Surveys';

defineProps<{
  assignableTenants: TenantOption[];
}>();

function handleSubmit(form: InertiaForm<SurveyFormData>): void {
  form.post(route('surveys.store'));
}
</script>
