<template>
  <NavigationForm
    remember-key="CreateNavigation"
    :navigation="navigationElement"
    :parent-elements
    :menu-items
    :topic-options
    @submit:form="submitForm"
  />
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';

import type { LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import NavigationForm from '@/Features/Admin/NavigationBuilder/NavigationForm.vue';
import type { AdminNavigationLink } from '@/Features/Admin/NavigationBuilder/types';

const props = defineProps<{
  // eslint-disable-next-line vue/prop-name-casing
  parent_id: number | string;
  lang?: 'lt' | 'en';
  location?: 'header' | 'footer';
  parentElements?: App.Entities.Navigation[];
  menuItems?: AdminNavigationLink[];
  topicOptions?: LinkTopicOption[];
}>();

const navigationElement = {
  id: null,
  parent_id: parseInt(String(props.parent_id), 10),
  name: '',
  lang: props.lang ?? 'lt',
  url: '',
  is_active: true,
  extra_attributes: props.location === 'footer' ? { location: 'footer' } : {},
} as unknown as App.Entities.Navigation;

function submitForm(form: unknown): void {
  (form as InertiaForm<Record<string, unknown>>).post(route('navigation.store'));
}
</script>
