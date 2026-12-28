<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t('types.directory_title')"
    :lead="$t('types.directory_lead')"
  >
    <NavigationTiles :items="tiles" :columns="3" />
  </OverviewPage>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { NavigationTiles } from '@/Components/Patterns';
import type { AdminSection } from '@/Composables/useAdminNavigation';
import { sectionTile } from '@/Constants/adminSections';

const props = defineProps<{ destinations: AdminSection[] }>();
const tiles = computed(() => props.destinations.map(sectionTile));
</script>
