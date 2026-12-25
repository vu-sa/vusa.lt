<template>
  <NavigationForm
    enable-delete
    :navigation
    :parent-elements
    :menu-items
    :topic-options
    @submit:form="submitForm"
    @delete="deleteElement"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue';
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

// Computed, so the form's bar shows the record as it is after each save.
const navigation = computed(() => ({
  ...props.navigationElement,
  extra_attributes: props.navigationElement.extra_attributes || {},
}));

function submitForm(form: unknown): void {
  const inertiaForm = form as InertiaForm<Record<string, unknown>>;
  inertiaForm.patch(route('navigation.update', props.navigationElement.id), {
    preserveScroll: true,
    // The refreshed menu items already carry the new order.
    onSuccess: () => {
      inertiaForm.after_id = null;
      inertiaForm.defaults();
    },
  });
}

function deleteElement(): void {
  router.delete(route('navigation.destroy', props.navigationElement.id));
}
</script>
