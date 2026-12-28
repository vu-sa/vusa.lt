<template>
  <div>
    <DutyForm
      :duty
      :duty-types
      :assignable-institutions
      :assignable-tenants
      :assignable-duties
      :selectable-base-duties
      :assignable-tenant-users
      :ex-officio-members
      :acting-assignable-tenant-ids
      :can-edit-duty
      @submit:form="handleSubmit"
      @delete="handleDelete"
    />
    <AccessChangeWarningDialog
      :open
      :report
      @update:open="open = $event"
      @confirm="confirm"
      @cancel="cancel"
    />
  </div>
</template>

<script setup lang="ts">
import { router, type InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import DutyForm from '@/Components/AdminForms/DutyForm.vue';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';

const props = defineProps<{
  duty: App.Entities.Duty;
  canEditDuty: boolean;
  actingAssignableTenantIds?: number[];
  assignableTenantUsers?: Record<number, string[]>;
  exOfficioMembers?: Array<{
    dutiable_id: string;
    user_id: string;
    name: string;
    profile_photo_path?: string | null;
    tenant_id: number | null;
    source_duty_name?: string | null;
  }>;
  assignableInstitutions: App.Entities.Institution[];
  dutyTypes: App.Entities.DutyType[];
  assignableTenants: { id: number; shortname: string; type?: string }[];
  selectableBaseDuties?: { id: string; name: string; institution_id: string }[];
  assignableDuties: Array<{
    id: string;
    name: string;
    institution?: App.Entities.Institution | Record<string, unknown>;
  }>;
}>();

const { report, open, guardedSubmit, confirm, cancel } = useAccessChangeGuard();

const dutyTitle = computed(() => {
  if (typeof props.duty?.name === 'string') return props.duty.name;
  return props.duty?.name?.lt || props.duty?.name?.en || '';
});

const handleSubmit = (form: InertiaForm<Record<string, unknown>>) => {
  if (props.canEditDuty) {
    guardedSubmit((acknowledge) => {
      form
        .transform(({ base_duty_id, ...data }: Record<string, unknown>) => ({
          ...data,
          ...(base_duty_id !== null ||
          !props.duty.base_duty_id ||
          props.selectableBaseDuties?.some((base) => base.id === props.duty.base_duty_id)
            ? { base_duty_id }
            : {}),
          acknowledge_access_change: acknowledge,
        }))
        .patch(route('duties.update', props.duty.id), { preserveScroll: true });
    });
  }
};

const handleDelete = () => {
  guardedSubmit((acknowledge) => {
    router.delete(route('duties.destroy', props.duty.id), {
      data: { acknowledge_access_change: acknowledge },
    });
  });
};
</script>
