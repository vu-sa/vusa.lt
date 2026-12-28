<template>
  <InstitutionForm
    remember-key="CreateInstitution"
    :assignable-tenants
    :alias-base-urls
    :institution
    :institution-types
    :committee-type-ids
    :study-programs
    @submit:form="handleSubmit"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import InstitutionForm, {
  type InstitutionStudyProgram,
} from '@/Components/AdminForms/InstitutionForm.vue';

defineProps<{
  assignableTenants: Array<App.Entities.Tenant>;
  aliasBaseUrls: Record<number, string>;
  institutionTypes: App.Entities.InstitutionType[];
  committeeTypeIds: number[];
  studyPrograms: InstitutionStudyProgram[];
}>();

const institution = {
  name: { lt: '', en: '' },
  short_name: { lt: '', en: '' },
  description: { lt: '', en: '' },
  address: { lt: '', en: '' },
  working_hours: { lt: '', en: '' },
  website: '',
  alias: '',
  image_url: null,
  image_focal_point: null,
  logo_url: null,
  is_public: true,
  tenant_id: null,
  types: [],
} as unknown as App.Entities.Institution;

const handleSubmit = (form: unknown) => {
  (form as InertiaForm<Record<string, unknown>>).post(route('institutions.store'));
};
</script>
