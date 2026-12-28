<template>
  <OverviewSection
    :title="$t('Institucijos')"
    :icon="Landmark"
    :empty="institutions.length === 0"
    :empty-text="$t('visos institucijos posėdžius fiksuoja laiku')"
    data-slot="home-institutions"
  >
    <template v-if="followedTotal > 0 || requestsTotal > 0" #actions>
      <SectionHeaderAction
        v-if="followedTotal > 0"
        tone="muted"
        :href="route('institutions.index', { followed: 1 })"
        :label="$t('Visos sekamos')"
        trailing-chevron
        data-slot="home-institutions-followed-link"
      />
      <SectionHeaderAction
        v-if="requestsTotal > 0"
        tone="muted"
        :href="route('profile.activityRequests')"
        :label="$t('activity_requests.personal.view_all')"
        trailing-chevron
        data-slot="home-institutions-requests-link"
      />
    </template>

    <InstitutionAttentionList :institutions @record="emit('record', $event)" />
  </OverviewSection>
</template>

<script setup lang="ts">
import { Landmark } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import SectionHeaderAction from '@/Components/Patterns/SectionHeaderAction.vue';

import InstitutionAttentionList from './InstitutionAttentionList.vue';
import type { InstitutionActivityInsight } from './types';

withDefaults(
  defineProps<{
    institutions: InstitutionActivityInsight[];
    followedTotal?: number;
    requestsTotal?: number;
  }>(),
  {
    followedTotal: 0,
    requestsTotal: 0,
  },
);

const emit = defineEmits<{
  record: [institution: InstitutionActivityInsight];
}>();
</script>
