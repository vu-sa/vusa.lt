<template>
  <InstitutionForm
    enable-delete
    :assignable-tenants
    :institution
    :institution-types
    :deactivation
    :duties
    :committee-type-ids
    :study-programs
    @submit:form="(form) => form.patch(route('institutions.update', institution.id), { preserveScroll: true })"
    @delete="() => router.delete(route('institutions.destroy', institution.id))"
  />
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';

import InstitutionForm, { type InstitutionDeactivationSummary, type InstitutionDutyName, type InstitutionStudyProgram } from '@/Components/AdminForms/InstitutionForm.vue';

defineProps<{
  institution: App.Entities.Institution;
  institutionTypes: Array<App.Entities.InstitutionType>;
  assignableTenants: Array<App.Entities.Tenant>;
  deactivation: InstitutionDeactivationSummary;
  duties: InstitutionDutyName[];
  committeeTypeIds: number[];
  studyPrograms: InstitutionStudyProgram[];
}>();
</script>
