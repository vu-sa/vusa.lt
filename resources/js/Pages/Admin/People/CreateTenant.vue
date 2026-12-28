<template>
  <TenantForm
    remember-key="CreateTenant"
    @submit:form="(form) => form.post(route('tenants.store'))"
  />
</template>

<script setup lang="ts">
import TenantForm from '@/Components/AdminForms/TenantForm.vue';
</script>
