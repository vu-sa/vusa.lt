<template>
  <QuickLinkForm
    :quick-link
    :tenant-options
    :topic-options
    enable-delete
    @submit:form="submitForm"
    @delete="deleteQuickLink"
  />
</template>

<script setup lang="ts">
import { router, type InertiaForm } from '@inertiajs/vue3';

import type { LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import QuickLinkForm from '@/Features/Admin/QuickLinks/QuickLinkForm.vue';

const props = defineProps<{
  quickLink: App.Entities.QuickLink;
  tenantOptions: Record<string, unknown>[];
  topicOptions: LinkTopicOption[];
}>();

function submitForm(form: unknown): void {
  const inertiaForm = form as InertiaForm<App.Entities.QuickLink>;
  inertiaForm.defaults();
  inertiaForm.patch(route('quickLinks.update', props.quickLink.id), { preserveScroll: true });
}

function deleteQuickLink(): void {
  router.delete(route('quickLinks.destroy', props.quickLink.id));
}
</script>
