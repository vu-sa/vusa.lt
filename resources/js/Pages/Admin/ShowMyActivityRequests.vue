<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.pradzia.title')"
    :title="$t('activity_requests.personal.title')"
    :lead="$t('activity_requests.personal.lead')"
  >
    <UserActivityRequestHistory :history="activityRequests" />
  </OverviewPage>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import UserActivityRequestHistory, {
  type UserActivityRequestHistory as History,
} from '@/Components/Institutions/UserActivityRequestHistory.vue';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';

defineProps<{ activityRequests: History }>();
</script>
