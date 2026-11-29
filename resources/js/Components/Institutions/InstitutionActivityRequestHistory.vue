<template>
  <div data-slot="activity-request-history">
    <p v-if="!sendings.length" class="text-sm text-muted-foreground">
      {{ $t('activity_requests.history_empty') }}
    </p>
    <ol v-else :class="ROW_LIST_BOX_CLASS">
      <li v-for="sending in sendings" :key="sending.id" class="min-w-0 first:[&>header]:rounded-t-md" data-slot="activity-request-sending">
        <header class="space-y-2 bg-muted/30 px-3 py-3 sm:px-4">
          <div v-if="sending.titleCampaign || sending.headerRequest" class="flex items-start justify-between gap-3">
            <h3 v-if="sending.titleCampaign" class="min-w-0 text-base font-semibold leading-snug text-foreground">
              {{ $t(`activity_requests.campaigns.${sending.titleCampaign}`) }}
            </h3>
            <StatusBadge v-if="sending.headerRequest" :status="activityRequestStatuses[sending.headerRequest.status]" voice="sentence" class="ml-auto shrink-0" />
          </div>
          <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-muted-foreground">
            <div class="flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-0.5">
              <UserAvatar v-if="sending.requesterPerson" :user="sending.requesterPerson" size="xxs" aria-hidden="true" />
              <Cog v-else-if="sending.automatic" class="size-3.5 shrink-0" aria-hidden="true" />
              <span class="wrap-anywhere">{{ requestSender(sending) }}</span>
              <span v-if="sending.sentAt" class="whitespace-nowrap">
                · <time :datetime="sending.sentAt">{{ formatDateTime(sending.sentAt) }}</time>
              </span>
            </div>
            <p v-if="sending.headerPeriod" class="flex min-w-0 items-start gap-1.5" data-slot="activity-request-period">
              <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
              <span>
                {{ $t('activity_requests.history.period') }} ·
                {{ formatRequestPeriod(sending.headerPeriod.start, sending.headerPeriod.end, locale, $t('activity_requests.legacy_period')) }}
              </span>
            </p>
          </div>
          <blockquote v-if="sending.note" class="whitespace-pre-line wrap-anywhere border-l-2 border-border pl-3 text-sm">
            {{ sending.note }}
          </blockquote>
        </header>

        <section
          v-for="campaign in sending.campaigns"
          :key="campaign.type"
          :class="['[&+section]:border-t [&+section]:border-border', sending.headerPeriod ? 'border-t border-border' : 'space-y-2 py-2']"
        >
          <div v-if="!sending.titleCampaign || campaign.deadline" class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-3 sm:px-4">
            <h3 v-if="!sending.titleCampaign" class="font-semibold text-foreground">
              {{ $t(`activity_requests.campaigns.${campaign.type}`) }}
            </h3>
            <p v-if="campaign.deadline" class="flex items-start gap-1.5 text-xs text-muted-foreground" data-slot="activity-request-deadline">
              <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
              <span class="flex flex-wrap items-baseline gap-x-1">
                <span>{{ $t(campaign.deadline.status === 'pending' ? 'activity_requests.valid_until' : 'activity_requests.history.expired_at') }}</span>
                <time :datetime="campaign.deadline.at">{{ formatDateTime(campaign.deadline.at) }}</time>
              </span>
            </p>
          </div>
          <div v-for="period in campaign.periods" :key="period.key" class="space-y-1.5">
            <p v-if="!sending.headerPeriod" class="flex items-start gap-1.5 px-3 text-xs text-muted-foreground sm:px-4" data-slot="activity-request-period">
              <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
              <span>
                {{ $t('activity_requests.history.period') }} ·
                {{ formatRequestPeriod(period.start, period.end, locale, $t('activity_requests.legacy_period')) }}
              </span>
            </p>
            <CollectionRowList
              :items="period.outcomes"
              :item-key="outcome => outcome.request.id"
              :row-hover="() => false"
              :class="sending.headerPeriod ? 'border-y-0' : 'border-b-0'"
            >
              <template #default="{ item }">
                <ActivityRequestHistoryRow
                  :request="item.request"
                  :recipients="item.recipients"
                  :closed-recipients="item.closedRecipients"
                  period-in-header
                  :status-in-header="!!sending.headerRequest"
                  :deadline-in-header="!!campaign.deadline"
                  :note-in-header="!!sending.note"
                />
              </template>
            </CollectionRowList>
          </div>
        </section>
      </li>
    </ol>
    <Button v-if="history.next_page" variant="outline" voice="sentence" class="mt-4 min-h-11" :disabled="loading" @click="loadMore">
      {{ $t('Rodyti daugiau') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarClock, CalendarRange, Cog } from '@lucide/vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LIST_BOX_CLASS } from '@/Components/Collection/rowList';
import { StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { activityRequestStatuses } from '@/Constants/statusIcons';
import type { ActivityRequestStatus } from '@/Constants/statuses';
import type { MeetingTypeValue } from '@/Types/MeetingType';

import ActivityRequestHistoryRow from './ActivityRequestHistoryRow.vue';
import { formatRequestPeriod, requestDeadline, requestPerson, requestSender, relatedReply, type ClosedRequestRecipient, type RequestPerson } from './activityRequestHistory';

export interface ActivityRequestHistoryItem {
  id: string;
  institution?: { id: string; name: string | null; url: string | null };
  campaign_type?: string;
  answer_url?: string | null;
  recipient: string | null;
  recipient_person?: RequestPerson | null;
  requester_person?: RequestPerson | null;
  requester: string | null;
  automatic?: boolean;
  period_start: string;
  period_end: string | null;
  note: string | null;
  status: ActivityRequestStatus;
  answer: string | null;
  created_at: string | null;
  answered_at: string | null;
  resolved_at: string | null;
  resolution_source: string | null;
  resolved_by: string | null;
  resolved_by_request_id?: string | null;
  resolved_by_person?: RequestPerson | null;
  expires_at: string;
  meetings: Array<{ id: string; date: string; url: string | null; start_time?: string; type?: MeetingTypeValue }>;
  check_ins: Array<{ id: string; start: string; end: string }>;
}

export interface ActivityRequestHistoryBatch {
  id: string;
  campaigns: Record<string, ActivityRequestHistoryItem[]>;
}

export interface ActivityRequestHistory {
  data: ActivityRequestHistoryBatch[];
  next_page: number | null;
}

const props = defineProps<{ history: ActivityRequestHistory }>();
const batches = ref<ActivityRequestHistory['data']>([]);
const loading = ref(false);
const { locale, formatDateTime } = useDateFormatter();

watch(() => props.history, (value) => {
  const incoming = new Set(value.data.map(batch => batch.id));
  batches.value = [...(value.next_page === 2 ? [] : batches.value).filter(batch => !incoming.has(batch.id)), ...value.data];
}, { immediate: true });

function groupPeriods(requests: ActivityRequestHistoryItem[]) {
  const periods = new Map<string, { key: string; start: string; end: string | null; requests: ActivityRequestHistoryItem[] }>();
  const replies = requests.filter(request => request.status === 'answered');
  const linkedClosures = new Map<string, ClosedRequestRecipient[]>();
  for (const request of requests) {
    const { period_start: start, period_end: end } = request;
    const reply = request.status === 'resolved' ? relatedReply(request, replies) : undefined;
    if (reply) {
      const recipients = linkedClosures.get(reply.id) ?? [];
      recipients.push({
        ...requestPerson(request),
        period: start === reply.period_start && end === reply.period_end ? undefined : { start, end },
      });
      linkedClosures.set(reply.id, recipients);
      continue;
    }

    const key = `${start}/${end ?? ''}`;
    const period = periods.get(key) ?? { key, start, end, requests: [] };
    period.requests.push(request);
    periods.set(key, period);
  }
  return [...periods.values()].map(({ requests, ...period }) => ({ ...period, outcomes: groupOutcomes(requests, linkedClosures) }));
}

function groupOutcomes(requests: ActivityRequestHistoryItem[], linkedClosures: Map<string, ClosedRequestRecipient[]>) {
  const outcomes = new Map<string, { request: ActivityRequestHistoryItem; recipients: RequestPerson[]; closedRecipients: ClosedRequestRecipient[] }>();
  for (const request of requests) {
    const key = request.status === 'answered' || request.answer_url
      ? request.id
      : JSON.stringify([
          request.status, request.note, request.resolution_source, request.resolved_at, request.resolved_by,
          requestDeadline(request) ? request.expires_at : null,
          request.meetings.map(meeting => meeting.id).sort(),
          request.check_ins.map(checkIn => checkIn.id).sort(),
        ]);
    const outcome = outcomes.get(key) ?? { request, recipients: [], closedRecipients: linkedClosures.get(request.id) ?? [] };
    outcome.recipients.push(requestPerson(request));
    outcomes.set(key, outcome);
  }
  return [...outcomes.values()];
}

function sharedDeadline(requests: ActivityRequestHistoryItem[]) {
  const dated = requests.filter(requestDeadline);
  const first = dated[0];
  if (!first || dated.length < 2) return null;

  const status = requestDeadline(first);
  const at = first.expires_at;
  return dated.every(request => request.status === status && request.expires_at === at) ? { status, at } : null;
}

const sendings = computed(() => batches.value.flatMap((batch) => {
  const campaigns = Object.entries(batch.campaigns).filter(([, requests]) => requests.length);
  const requests = campaigns.flatMap(([, requests]) => requests);
  const first = requests[0];
  if (!first) return [];

  const sections = campaigns.map(([type, items]) => ({
    type,
    deadline: sharedDeadline(items),
    periods: groupPeriods(items),
  }));
  const outcomes = sections.flatMap(section => section.periods.flatMap(period => period.outcomes));

  return [{
    id: batch.id,
    headerRequest: outcomes.length === 1 ? outcomes[0]?.request : null,
    headerPeriod: sections.length === 1 && sections[0]?.periods.length === 1 ? sections[0].periods[0] : null,
    titleCampaign: campaigns.length === 1 ? campaigns[0]?.[0] : null,
    requester: first.requester,
    requesterPerson: first.requester_person,
    automatic: first.automatic,
    sentAt: requests.flatMap(request => request.created_at ?? []).sort()[0],
    note: first.note?.trim() && requests.every(request => request.note === first.note) ? first.note : null,
    campaigns: sections,
  }];
}));

const loadMore = () => {
  loading.value = true;
  router.reload({
    only: ['activityRequests'],
    data: { activity_requests_page: props.history.next_page },
    onFinish: () => {
      loading.value = false;
    },
  });
};
</script>
