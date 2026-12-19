<template>
  <section v-if="links.length > 0" data-slot="home-quick-access">
    <h2 class="text-lg font-semibold tracking-tight text-foreground">
      {{ $t('home.quick_access.title') }}
    </h2>

    <HomeTileGrid :items="links" :columns class="mt-3" />
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Boxes, Landmark, UserPlus, Users } from '@lucide/vue';
import { computed } from 'vue';

import { useAdminNavigation, workspaceHref } from '@/Composables/useAdminNavigation';

import HomeTileGrid, { type HomeTile } from './HomeTileGrid.vue';
import type { HomeRegistrationForm } from './types';

const props = withDefaults(defineProps<{
  /** Shared registration forms the user may open (members, student reps). */
  registrationForms?: HomeRegistrationForm[];
  columns?: 2 | 4;
}>(), {
  registrationForms: () => [],
  columns: 4,
});

const registrationLinks = {
  member: { label: 'home.quick_access.member_registrations', description: 'home.quick_access.member_registrations_description', icon: UserPlus },
  student_rep: { label: 'home.quick_access.rep_registrations', description: 'home.quick_access.rep_registrations_description', icon: Users },
} as const;

const { workspaces } = useAdminNavigation();

const links = computed<HomeTile[]>(() => {
  const visak = workspaces.value.find(workspace => workspace.key === 'atstovavimas');
  const visakHref = visak ? workspaceHref(visak) : undefined;

  return [
    visak && visakHref
      ? { key: 'visak', label: visak.label, description: visak.description, href: visakHref, icon: Landmark }
      : null,
    workspaces.value.some(workspace => workspace.key === 'rezervacijos')
      ? { key: 'reservations', label: 'home.quick_access.manage_reservations', description: 'home.quick_access.manage_reservations_description', href: route('dashboard.reservations'), icon: Boxes }
      : null,
    ...props.registrationForms.map(form => ({ key: `registrations-${form.key}`, href: form.href, ...registrationLinks[form.key] })),
  ]
    .filter(link => link !== null)
    .map(link => ({ id: link.key, href: link.href, icon: link.icon, label: $t(link.label), detail: $t(link.description) }));
});
</script>
