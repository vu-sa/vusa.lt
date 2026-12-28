<template>
  <OverviewSection
    v-if="links.length > 0"
    :title="$t('home.quick_access.title')"
    data-slot="home-quick-access"
  >
    <NavigationTiles :items="links" :columns="tileColumns" />
  </OverviewSection>
</template>

<script setup lang="ts">
import { UserPlus, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { NavigationTiles, OverviewSection, type NavigationTileItem } from '@/Components/Patterns';
import { useAdminNavigation, workspaceHref } from '@/Composables/useAdminNavigation';
import { workspaceIcon } from '@/Constants/adminWorkspaces';

import type { HomeRegistrationForm } from './types';

const props = withDefaults(
  defineProps<{
    /** Shared registration forms the user may open (members, student reps). */
    registrationForms?: HomeRegistrationForm[];
    columns?: 2 | 4;
  }>(),
  {
    registrationForms: () => [],
    columns: 4,
  },
);

const registrationLinks = {
  member: {
    label: 'home.quick_access.member_registrations',
    description: 'home.quick_access.member_registrations_description',
    icon: UserPlus,
  },
  student_rep: {
    label: 'home.quick_access.rep_registrations',
    description: 'home.quick_access.rep_registrations_description',
    icon: Users,
  },
} as const;

const { workspaces } = useAdminNavigation();

const links = computed<NavigationTileItem[]>(() => {
  const destinations = ['atstovavimas', 'rezervacijos'].map((key) => {
    const workspace = workspaces.value.find((candidate) => candidate.key === key);
    const href = workspace && workspaceHref(workspace);

    return workspace && href
      ? {
          key,
          label: workspace.label,
          description: workspace.description,
          href,
          icon: workspaceIcon(key),
        }
      : null;
  });

  return [
    ...destinations,
    ...props.registrationForms.map((form) => ({
      key: `registrations-${form.key}`,
      href: form.href,
      ...registrationLinks[form.key],
    })),
  ]
    .filter((link) => link !== null)
    .map((link) => ({ ...link, label: $t(link.label), description: $t(link.description) }));
});

// Full width with fewer destinations than columns would leave empty ruled cells; fill the row instead.
const tileColumns = computed<2 | 3 | 4>(
  () => Math.min(props.columns, Math.max(2, links.value.length)) as 2 | 3 | 4,
);
</script>
