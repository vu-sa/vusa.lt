<template>
  <SurveyForm :assignable-tenants @submit:form="handleSubmit" />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import type { TenantOption } from '@/Features/Admin/Surveys';
import SurveyForm, { type SurveyFormData } from '@/Features/Admin/Surveys/SurveyForm.vue';

defineProps<{
  assignableTenants: TenantOption[];
}>();

function handleSubmit(form: InertiaForm<SurveyFormData>): void {
  form.post(route('surveys.store'));
}
</script>
