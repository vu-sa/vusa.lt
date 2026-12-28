<template>
  <OverviewPage :eyebrow="$t('shell.workspaces.sistema.title')" :title="$t('settings.title')">
    <OverviewSection :title="$t('settings.categories.general')">
      <NavigationTiles :items="generalItems" :columns="3" data-category="general" />
    </OverviewSection>
  </OverviewPage>
</template>

<script setup lang="ts">
import {
  Building2,
  CalendarRange,
  Compass,
  FileText,
  Globe,
  KeyRound,
  ListChecks,
  TreePine,
  Users,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { NavigationTiles, OverviewSection, type NavigationTileItem } from '@/Components/Patterns';

const props = defineProps<{ canManageKeys?: boolean }>();

const generalItems = computed<NavigationTileItem[]>(() => [
  {
    key: 'forms',
    label: $t('settings.pages.forms.title'),
    description: $t('settings.pages.forms.description'),
    icon: ListChecks,
    href: route('settings.forms.edit'),
  },
  {
    key: 'meetings',
    label: $t('settings.pages.meetings.title'),
    description: $t('settings.pages.meetings.description'),
    icon: Users,
    href: route('settings.meetings.edit'),
  },
  {
    key: 'atstovavimas',
    label: $t('settings.pages.atstovavimas.title'),
    description: $t('settings.pages.atstovavimas.description'),
    icon: Building2,
    href: route('settings.atstovavimas.edit'),
  },
  {
    key: 'documents',
    label: $t('settings.pages.documents.title'),
    description: $t('settings.pages.documents.description'),
    icon: FileText,
    href: route('settings.documents.edit'),
  },
  {
    key: 'cadences',
    label: $t('settings.pages.cadences.title'),
    description: $t('settings.pages.cadences.description'),
    icon: CalendarRange,
    href: route('settings.cadences.index'),
  },
  {
    key: 'purposes',
    label: $t('settings.pages.purposes.title'),
    description: $t('settings.pages.purposes.description'),
    icon: Compass,
    href: route('settings.purposes.edit'),
  },
  {
    key: 'site',
    label: $t('settings.pages.site.title'),
    description: $t('settings.pages.site.description'),
    icon: Globe,
    href: route('settings.site.edit'),
  },
  {
    key: 'season',
    label: $t('settings.pages.season.title'),
    description: $t('settings.pages.season.description'),
    icon: TreePine,
    href: route('settings.season.edit'),
  },
  ...(props.canManageKeys
    ? [
        {
          key: 'keys',
          label: $t('settings.pages.keys.title'),
          description: $t('settings.pages.keys.description'),
          icon: KeyRound,
          href: route('settings.keys.edit'),
        },
      ]
    : []),
]);
</script>
