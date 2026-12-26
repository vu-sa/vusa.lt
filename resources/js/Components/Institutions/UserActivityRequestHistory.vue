<template>
  <div data-slot="user-activity-request-history">
    <EmptyState
      v-if="!requests.length"
      :title="$t('activity_requests.personal.empty_title')"
      :description="$t('activity_requests.personal.empty_description')"
      :icon="MailQuestion"
    />
    <CollectionRowList
      v-else
      :items="requests"
      :item-key="request => request.id"
      :row-hover="() => false"
      frame="box"
      class="overflow-hidden bg-card"
    >
      <template #default="{ item }">
        <ActivityRequestHistoryRow :request="item" @answer="spotlight.dismiss()" />
      </template>
    </CollectionRowList>
    <Button v-if="history.next_page" variant="outline" voice="sentence" class="mt-4 min-h-11" :disabled="loading" @click="loadMore">
      {{ $t('common.show_more') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { MailQuestion } from '@lucide/vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';

import type { ActivityRequestHistoryItem } from './InstitutionActivityRequestHistory.vue';
import ActivityRequestHistoryRow from './ActivityRequestHistoryRow.vue';

export interface UserActivityRequestHistory {
  data: ActivityRequestHistoryItem[];
  page: number;
  next_page: number | null;
}

const props = defineProps<{ history: UserActivityRequestHistory }>();
const requests = ref<ActivityRequestHistoryItem[]>([]);
const loading = ref(false);
const spotlight = useFeatureSpotlight('user-activity-requests-v1');

watch(() => props.history, (history) => {
  const incoming = new Set(history.data.map(request => request.id));
  requests.value = [...(history.page === 1 ? [] : requests.value).filter(request => !incoming.has(request.id)), ...history.data];
}, { immediate: true });

function loadMore(): void {
  loading.value = true;
  router.reload({
    only: ['activityRequests'],
    data: { activity_requests_page: props.history.next_page },
    onFinish: () => { loading.value = false; },
  });
}
</script>
