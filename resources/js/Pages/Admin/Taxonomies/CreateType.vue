<template>
  <TypeForm
    :type-kind
    :remember-key="`Create${typeKind}`"
    :content-types
    :agenda-templates
    :type
    @submit:form="submit"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

import TypeForm from '@/Components/AdminForms/TypeForm.vue';
import type { AgendaTemplateSchema } from '@/Types/AgendaTemplate';

const props = defineProps<{
  typeKind: 'institutionType' | 'dutyType';
  contentTypes: Array<App.Entities.InstitutionType | App.Entities.DutyType>;
  agendaTemplates?: AgendaTemplateSchema[];
}>();
const type = computed(() => ({
  title: { lt: '', en: '' },
  description: { lt: '', en: '' },
  parent_id: null,
  ...(props.typeKind === 'institutionType' ? { slug: '', extra_attributes: {} } : {}),
})) as unknown as App.Entities.InstitutionType | App.Entities.DutyType;
function submit(form: unknown): void {
  const resource = props.typeKind === 'institutionType' ? 'institutionTypes' : 'dutyTypes';
  (form as InertiaForm<Record<string, unknown>>).post(route(`${resource}.store`));
}
</script>
