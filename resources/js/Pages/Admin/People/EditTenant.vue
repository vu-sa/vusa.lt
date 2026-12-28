<template>
  <TenantForm
    :tenant
    :can-delete
    @submit:form="
      (form) => form.patch(route('tenants.update', tenant.id), { preserveScroll: true })
    "
    @delete="router.delete(route('tenants.destroy', tenant.id))"
  />
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';

import TenantForm, { type EditableTenant } from '@/Components/AdminForms/TenantForm.vue';

defineProps<{
  tenant: EditableTenant;
  canDelete: boolean;
}>();
</script>
