<template>
  <OverviewSection
    v-if="requests.total > 0"
    :title="$t('activity_requests.personal.active_title')"
    :icon="MailQuestion"
    variant="editorial"
    content-ruled
    data-slot="home-activity-requests"
  >
    <template #actions>
      <SpotlightPopover
        :title="$t('activity_requests.personal.spotlight_title')"
        :description="$t('activity_requests.personal.spotlight_body')"
        :is-dismissed="spotlight.isDismissed.value"
        @dismiss="spotlight.dismiss()"
      >
        <SectionHeaderAction
          tone="muted"
          :href="route('profile.activityRequests')"
          trailing-chevron
          @click="spotlight.dismiss()"
        >
          <span class="sr-only sm:not-sr-only">{{ $t('activity_requests.personal.view_all', { count: String(requests.total) }) }}</span>
          <span class="sm:hidden" aria-hidden="true">{{ requests.total }}</span>
        </SectionHeaderAction>
      </SpotlightPopover>
    </template>

    <CollectionRowList :items="requests.data" frame="rules" class="rounded-sm border-x border-border bg-card/25" :item-key="request => request.id">
      <template #default="{ item: request }">
        <div :class="['flex items-center gap-3 px-4! sm:gap-4', ROW_PADDING_CLASS]">
          <MailQuestion class="size-5 shrink-0 text-brand" aria-hidden="true" />
          <div class="min-w-0 flex-1">
            <p class="text-[0.9375rem] font-medium text-foreground">
              {{ request.institution_name }}
            </p>
            <p class="mt-0.5 text-xs text-muted-foreground">
              {{ $t(`activity_requests.campaigns.${request.campaign_type}`) }}
              · {{ formatDate(request.period_start) }} – {{ request.period_end ? formatDate(request.period_end) : $t('activity_requests.legacy_period') }}
              · {{ $t('activity_requests.valid_until') }} {{ formatDate(request.expires_at) }}
              <template v-if="request.incomplete_meetings_count !== null && request.incomplete_meetings_count !== undefined">
                ·
                <span :class="request.incomplete_meetings_count > 0 ? 'text-status-attention' : 'text-status-success'" data-slot="home-activity-request-progress">
                  {{ request.incomplete_meetings_count > 0
                    ? $t('activity_requests.complete_locked_badge', { count: String(request.incomplete_meetings_count) })
                    : $t('activity_requests.ready_to_confirm') }}
                </span>
              </template>
            </p>
          </div>
          <CollectionRowActions :actions="[answerAction(request)]" stacked @navigate="spotlight.dismiss()" />
        </div>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { MailQuestion, MessageSquareReply } from '@lucide/vue';

import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection } from '@/Components/Patterns';
import SectionHeaderAction from '@/Components/Patterns/SectionHeaderAction.vue';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

export interface ActiveActivityRequests {
  total: number;
  data: Array<{
    id: string;
    institution_name: string;
    campaign_type: string;
    period_start: string;
    period_end: string | null;
    expires_at: string;
    answer_url: string;
    incomplete_meetings_count?: number | null;
  }>;
}

defineProps<{ requests: ActiveActivityRequests }>();
const { formatDate } = useDateFormatter();
const spotlight = useFeatureSpotlight('user-activity-requests-v1');

type ActivityRequestRow = ActiveActivityRequests['data'][number];

// The answer page lives outside the Inertia app, so the action is a plain same-tab link.
const answerAction = (request: ActivityRequestRow): AdminRecordAction => ({
  key: 'answer',
  label: $t('activity_requests.personal.answer'),
  icon: MessageSquareReply,
  href: request.answer_url,
  plain: true,
  primary: true,
});
</script>
