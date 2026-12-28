<template>
  <QuickLinkForm
    remember-key="CreateQuickLink"
    :tenant-options
    :topic-options
    :quick-link
    @submit:form="submitForm"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import type { LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import { pickDefaultTenantId } from '@/Components/AdminForms/TenantSelectField.vue';
import QuickLinkForm from '@/Features/Admin/QuickLinks/QuickLinkForm.vue';

const props = defineProps<{
  tenantOptions: Record<string, unknown>[];
  topicOptions: LinkTopicOption[];
  defaultTenantId?: number | null;
  defaultLang?: 'lt' | 'en' | null;
}>();

const quickLink = {
  text: '',
  link: '',
  lang: props.defaultLang ?? 'lt',
  icon: '',
  is_active: true,
  is_important: false,
  tenant_id:
    props.defaultTenantId ??
    pickDefaultTenantId(props.tenantOptions as unknown as App.Entities.Tenant[]),
};

function submitForm(form: unknown): void {
  (form as InertiaForm<Record<string, unknown>>).post(route('quickLinks.store'));
}
</script>
