<template>
  <div data-slot="activity-request-history">
    <EmptyState
      v-if="!sendings.length"
      :title="$t('activity_requests.history_empty')"
      :icon="MailQuestion"
      class="py-10"
    />
    <ol v-else class="flex flex-col gap-4">
      <li
        v-for="sending in sendings"
        :key="sending.id"
        class="min-w-0 overflow-hidden u-panel"
        data-slot="activity-request-sending"
      >
        <header class="flex flex-col gap-2 bg-(--inset) px-3 py-3 sm:px-4">
          <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
            <div
              v-if="sending.titleCampaign"
              class="flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1.5"
            >
              <h3
                class="flex min-w-0 items-center gap-2 text-sm leading-snug font-semibold text-foreground"
              >
                <component
                  :is="sending.titleCampaign === 'missing_meetings' ? ListChecks : MailQuestion"
                  class="size-4 shrink-0 text-muted-foreground"
                  aria-hidden="true"
                />
                <span class="wrap-anywhere">{{
                  $t(`activity_requests.campaigns.${sending.titleCampaign}`)
                }}</span>
              </h3>
              <p
                v-if="sending.headerPeriod"
                class="inline-flex max-w-full items-center gap-1.5 rounded-sm border border-border bg-card px-2 py-0.5 text-xs leading-4 font-medium text-foreground tabular-nums"
                data-slot="activity-request-period"
              >
                <CalendarRange class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span class="sr-only">{{ $t('activity_requests.history.period') }}: </span>
                <span class="wrap-anywhere">
                  {{
                    formatRequestPeriod(
                      sending.headerPeriod.start,
                      sending.headerPeriod.end,
                      locale,
                      $t('activity_requests.legacy_period'),
                    )
                  }}
                </span>
              </p>
            </div>
            <div
              :class="[
                'flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground',
                sending.titleCampaign && 'sm:ml-auto sm:justify-end',
              ]"
            >
              <span
                :class="[
                  'inline-flex min-w-0 items-center gap-1.5',
                  !sending.titleCampaign && 'text-sm font-medium text-foreground',
                ]"
              >
                <UserAvatar
                  v-if="sending.requesterPerson"
                  :user="sending.requesterPerson"
                  size="xxs"
                  class="shrink-0"
                  aria-hidden="true"
                />
                <Cog
                  v-else-if="sending.automatic"
                  class="size-3.5 shrink-0 text-muted-foreground"
                  aria-hidden="true"
                />
                <span class="wrap-anywhere">{{ requestSender(sending) }}</span>
              </span>
              <template v-if="sending.sentAt">
                <span aria-hidden="true" class="text-muted-foreground/60">·</span>
                <time :datetime="sending.sentAt" class="whitespace-nowrap tabular-nums">{{
                  formatDateTime(sending.sentAt)
                }}</time>
              </template>
            </div>
          </div>
          <p
            v-if="sending.headerDeadline"
            class="inline-flex items-center gap-1.5 text-xs text-muted-foreground tabular-nums"
            data-slot="activity-request-deadline"
          >
            <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{
              $t(
                sending.headerDeadline.status === 'pending'
                  ? 'activity_requests.valid_until'
                  : 'activity_requests.history.expired_at',
              )
            }}</span>
            <time :datetime="sending.headerDeadline.at">{{
              formatDateTime(sending.headerDeadline.at)
            }}</time>
          </p>
          <blockquote
            v-if="sending.note"
            :class="[
              'rounded-sm border border-l-2 border-border/70 border-l-foreground/30 wrap-anywhere whitespace-pre-line',
              'px-3 py-2 text-xs leading-relaxed text-foreground/90',
            ]"
          >
            {{ sending.note }}
          </blockquote>
        </header>

        <section
          v-for="campaign in sending.campaigns"
          :key="campaign.type"
          class="border-t border-border"
        >
          <div
            v-if="!sending.titleCampaign"
            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 border-b border-border/70 bg-(--inset) px-3 py-2 sm:px-4"
          >
            <h3 class="flex min-w-0 items-center gap-1.5 text-sm font-semibold text-foreground">
              <component
                :is="campaign.type === 'missing_meetings' ? ListChecks : MailQuestion"
                class="size-3.5 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span class="wrap-anywhere">{{
                $t(`activity_requests.campaigns.${campaign.type}`)
              }}</span>
            </h3>
            <p
              v-if="campaign.deadline"
              class="inline-flex items-center gap-1.5 text-xs text-muted-foreground tabular-nums"
              data-slot="activity-request-deadline"
            >
              <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
              <span>{{
                $t(
                  campaign.deadline.status === 'pending'
                    ? 'activity_requests.valid_until'
                    : 'activity_requests.history.expired_at',
                )
              }}</span>
              <time :datetime="campaign.deadline.at">{{
                formatDateTime(campaign.deadline.at)
              }}</time>
            </p>
          </div>
          <div
            v-for="(period, periodIndex) in campaign.periods"
            :key="period.key"
            :class="periodIndex > 0 && 'border-t border-border/70'"
          >
            <p
              v-if="!sending.headerPeriod"
              class="flex items-center gap-1.5 border-b border-border/60 px-3 py-1.5 text-xs font-medium text-muted-foreground tabular-nums sm:px-4"
              data-slot="activity-request-period"
            >
              <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
              <span>
                {{ $t('activity_requests.history.period') }} ·
                {{
                  formatRequestPeriod(
                    period.start,
                    period.end,
                    locale,
                    $t('activity_requests.legacy_period'),
                  )
                }}
              </span>
            </p>
            <CollectionRowList
              :items="period.outcomes"
              :item-key="(outcome) => outcome.request.id"
              :row-hover="() => false"
              class="border-y-0"
            >
              <template #default="{ item }">
                <ActivityRequestHistoryRow
                  :request="item.request"
                  :recipients="item.recipients"
                  :closed-recipients="item.closedRecipients"
                  period-in-header
                  :deadline-in-header="Boolean(sending.headerDeadline || campaign.deadline)"
                  :note-in-header="Boolean(sending.note)"
                />
              </template>
            </CollectionRowList>
          </div>
        </section>
      </li>
    </ol>
    <Button
      v-if="history.next_page"
      variant="outline"
      voice="sentence"
      class="mt-4"
      :disabled="loading"
      @click="loadMore"
    >
      {{ $t('common.show_more') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarClock, CalendarRange, Cog, ListChecks, MailQuestion } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { ActivityRequestStatus } from '@/Constants/statuses';
import type { MeetingTypeValue } from '@/Types/MeetingType';

import {
  formatRequestPeriod,
  requestDeadline,
  requestPerson,
  requestSender,
  relatedReply,
  type ClosedRequestRecipient,
  type RequestPerson,
} from './activityRequestHistory';
import ActivityRequestHistoryRow from './ActivityRequestHistoryRow.vue';

export interface ActivityRequestHistoryItem {
  id: string;
  institution?: { id: string; name: string | null; url: string | null };
  campaign_type?: string;
  answer_url?: string | null;
  incomplete_meetings_count?: number | null;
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
  meetings: Array<{
    id: string;
    date: string;
    url: string | null;
    start_time?: string;
    type?: MeetingTypeValue;
  }>;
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

watch(
  () => props.history,
  (value) => {
    const incoming = new Set(value.data.map((batch) => batch.id));
    batches.value = [
      ...(value.next_page === 2 ? [] : batches.value).filter((batch) => !incoming.has(batch.id)),
      ...value.data,
    ];
  },
  { immediate: true },
);

function groupPeriods(requests: ActivityRequestHistoryItem[]) {
  const periods = new Map<
    string,
    { key: string; start: string; end: string | null; requests: ActivityRequestHistoryItem[] }
  >();
  const replies = requests.filter((request) => request.status === 'answered');
  const linkedClosures = new Map<string, ClosedRequestRecipient[]>();
  for (const request of requests) {
    const { period_start: start, period_end: end } = request;
    const reply = request.status === 'resolved' ? relatedReply(request, replies) : undefined;
    if (reply) {
      const recipients = linkedClosures.get(reply.id) ?? [];
      recipients.push({
        ...requestPerson(request),
        period:
          start === reply.period_start && end === reply.period_end ? undefined : { start, end },
      });
      linkedClosures.set(reply.id, recipients);
      continue;
    }

    const key = `${start}/${end ?? ''}`;
    const period = periods.get(key) ?? { key, start, end, requests: [] };
    period.requests.push(request);
    periods.set(key, period);
  }
  return [...periods.values()].map(({ requests, ...period }) => ({
    ...period,
    outcomes: groupOutcomes(requests, linkedClosures),
  }));
}

function groupOutcomes(
  requests: ActivityRequestHistoryItem[],
  linkedClosures: Map<string, ClosedRequestRecipient[]>,
) {
  const outcomes = new Map<
    string,
    {
      request: ActivityRequestHistoryItem;
      recipients: RequestPerson[];
      closedRecipients: ClosedRequestRecipient[];
    }
  >();
  for (const request of requests) {
    const key =
      request.status === 'answered' || request.answer_url
        ? request.id
        : JSON.stringify([
            request.status,
            request.note,
            request.resolution_source,
            request.resolved_at,
            request.resolved_by,
            requestDeadline(request) ? request.expires_at : null,
            request.meetings.map((meeting) => meeting.id).sort(),
            request.check_ins.map((checkIn) => checkIn.id).sort(),
          ]);
    const outcome = outcomes.get(key) ?? {
      request,
      recipients: [],
      closedRecipients: linkedClosures.get(request.id) ?? [],
    };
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
  return dated.every((request) => request.status === status && request.expires_at === at)
    ? { status, at }
    : null;
}

const sendings = computed(() =>
  batches.value.flatMap((batch) => {
    const campaigns = Object.entries(batch.campaigns).filter(([, requests]) => requests.length);
    const requests = campaigns.flatMap(([, requests]) => requests);
    const first = requests[0];
    if (!first) return [];

    const sections = campaigns.map(([type, items]) => ({
      type,
      deadline: sharedDeadline(items),
      periods: groupPeriods(items),
    }));
    const titleCampaign = campaigns.length === 1 ? (campaigns[0]?.[0] ?? null) : null;

    return [
      {
        id: batch.id,
        headerPeriod:
          sections.length === 1 && sections[0]?.periods.length === 1
            ? sections[0].periods[0]
            : null,
        headerDeadline: titleCampaign ? (sections[0]?.deadline ?? null) : null,
        titleCampaign,
        requester: first.requester,
        requesterPerson: first.requester_person,
        automatic: first.automatic,
        sentAt: requests.flatMap((request) => request.created_at ?? []).sort()[0],
        note:
          first.note?.trim() && requests.every((request) => request.note === first.note)
            ? first.note
            : null,
        campaigns: sections,
      },
    ];
  }),
);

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
