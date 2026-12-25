<template>
  <StudyProgramForm
    :study-program
    :tenants
    :committees
    :committee-type-ids
    :committee-tenant-ids
    :in-use="usage.terms.length + usage.hidden_count > 0"
    enable-delete
    @submit:form="submitForm"
    @delete="() => router.delete(route('studyPrograms.destroy', studyProgram.id))"
  >
    <template #usage>
      <StudyProgramUsageList :usage />
    </template>
  </StudyProgramForm>
</template>

<script setup lang="ts">
import { router, type InertiaForm } from '@inertiajs/vue3';

import StudyProgramForm from '@/Components/AdminForms/StudyProgramForm.vue';
import StudyProgramUsageList from '@/Features/Admin/StudyPrograms/StudyProgramUsage.vue';
import type { StudyProgramUsage } from '@/Features/Admin/StudyPrograms/types';

const props = defineProps<{
  studyProgram: App.Entities.StudyProgram;
  tenants: Array<App.Entities.Tenant>;
  usage: StudyProgramUsage;
  committees: { id: string; name: string }[];
  committeeTypeIds: number[];
  committeeTenantIds: number[];
  degreeOptions?: Array<{ label: string; value: string }>;
}>();

function submitForm(form: unknown): void {
  const inertiaForm = form as InertiaForm<Record<string, unknown>>;
  inertiaForm.defaults();
  inertiaForm.patch(route('studyPrograms.update', props.studyProgram.id), { preserveScroll: true });
}
</script>
