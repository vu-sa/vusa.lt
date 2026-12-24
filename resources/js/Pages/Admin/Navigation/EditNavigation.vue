<template>
  <NavigationForm
    enable-delete
    :navigation="navigationElement"
    :parent-elements
    :menu-items
    :topic-options
    @submit:form="submitForm"
    @delete="deleteElement"
  />
</template>

<script setup lang="ts">
import { router, type InertiaForm } from '@inertiajs/vue3';

import type { LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import NavigationForm from '@/Features/Admin/NavigationBuilder/NavigationForm.vue';
import type { AdminNavigationLink } from '@/Features/Admin/NavigationBuilder/types';

const props = defineProps<{
  navigationElement: App.Entities.Navigation;
  parentElements?: App.Entities.Navigation[];
  menuItems?: AdminNavigationLink[];
  topicOptions?: LinkTopicOption[];
}>();

const navigationElement = {
  ...props.navigationElement,
  extra_attributes: props.navigationElement.extra_attributes || {},
};

function submitForm(form: unknown): void {
  (form as InertiaForm<Record<string, unknown>>).patch(route('navigation.update', navigationElement.id), {
    preserveScroll: true,
  });
}

function deleteElement(): void {
  router.delete(route('navigation.destroy', navigationElement.id));
}
</script>
