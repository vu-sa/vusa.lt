<template>
  <CollectionRow class="px-3 py-3 sm:px-4" data-slot="activity-request-recipient">
    <div class="@container min-w-0">
      <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 gap-y-2">
        <div class="min-w-0">
          <template v-if="request.institution">
            <Link
              v-if="request.institution.url"
              :href="request.institution.url"
              :class="recordLinkClass"
              class="inline-flex items-center text-sm leading-snug font-semibold wrap-anywhere text-foreground pointer-coarse:min-h-11"
            >
              {{ heading }}
            </Link>
            <p v-else class="text-sm leading-snug font-semibold wrap-anywhere text-foreground">
              {{ heading }}
            </p>
          </template>
          <div v-else-if="people.length >= RECIPIENT_GROUP_THRESHOLD" class="-my-1 -ml-1 w-fit">
            <UsersAvatarGroup
              :users="people"
              :max="3"
              size="xs"
              expandable
              :popover-title="$t('activity_requests.history.recipients')"
              :trigger-label="`${$t('activity_requests.history.recipients')} · ${people.length}`"
            >
              <template #trigger-suffix>
                <span class="text-sm leading-snug font-semibold text-foreground">
                  {{ $t('activity_requests.history.recipients') }} · {{ people.length }}
                </span>
              </template>
            </UsersAvatarGroup>
          </div>
          <div v-else class="flex min-h-6 min-w-0 flex-wrap items-center gap-x-4 gap-y-1.5">
            <div
              v-for="(person, index) in people"
              :key="person.id ?? `${person.name ?? 'unknown'}-${index}`"
              class="flex min-w-0 items-center gap-2"
            >
              <UserAvatar
                v-if="person.name"
                :user="person"
                size="xs"
                class="shrink-0"
                aria-hidden="true"
              />
              <span class="text-sm leading-snug font-semibold wrap-anywhere text-foreground">
                {{ person.name ?? $t('activity_requests.history.unknown_recipient') }}
              </span>
            </div>
          </div>
        </div>

        <StatusBadge
          :status="activityRequestStatuses[request.status]"
          voice="sentence"
          class="shrink-0 justify-self-end"
        />

        <div
          v-if="hasBody"
          :class="[
            'flex min-w-0 flex-col gap-2',
            hasAnswerAction ? 'col-span-2 @min-[34rem]:col-span-1' : 'col-span-2',
          ]"
        >
          <div
            v-if="request.institution"
            class="flex flex-wrap items-center gap-1.5"
            data-slot="activity-request-period"
          >
            <Badge variant="secondary">
              <component
                :is="request.campaign_type === 'missing_meetings' ? ListChecks : MailQuestion"
                class="size-3 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span>{{ $t(`activity_requests.campaigns.${request.campaign_type}`) }}</span>
            </Badge>
            <Badge variant="outline" class="tabular-nums">
              <CalendarRange class="size-3 shrink-0 text-muted-foreground" aria-hidden="true" />
              <span>{{ period }}</span>
            </Badge>
            <Badge
              v-if="
                request.status === 'pending' &&
                request.incomplete_meetings_count !== null &&
                request.incomplete_meetings_count !== undefined
              "
              :variant="request.incomplete_meetings_count > 0 ? 'warning' : 'success'"
              data-slot="activity-request-progress"
            >
              {{
                request.incomplete_meetings_count > 0
                  ? $t('activity_requests.complete_locked_badge', {
                      count: String(request.incomplete_meetings_count),
                    })
                  : $t('activity_requests.ready_to_confirm')
              }}
            </Badge>
          </div>

          <Badge
            v-if="!request.institution && !periodInHeader"
            variant="outline"
            class="tabular-nums"
            data-slot="activity-request-period"
          >
            <CalendarRange class="size-3 shrink-0 text-muted-foreground" aria-hidden="true" />
            <span class="sr-only">{{ $t('activity_requests.history.period') }}: </span>
            <span>{{ period }}</span>
          </Badge>

          <div
            v-if="hasOutcomeLine"
            class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-muted-foreground"
            data-slot="activity-request-outcome"
          >
            <span
              v-if="outcome"
              class="inline-flex min-w-0 items-start gap-1.5 text-sm leading-5 font-medium text-foreground"
            >
              <component
                :is="outcomeIcon"
                v-if="outcomeIcon"
                class="mt-[3px] size-3.5 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span class="wrap-anywhere">{{ outcome }}</span>
            </span>
            <span
              v-if="hasResolvedBy"
              class="inline-flex items-center gap-1.5 text-xs wrap-anywhere text-muted-foreground"
            >
              <UserAvatar
                v-if="request.resolved_by_person"
                :user="request.resolved_by_person"
                size="xxs"
                class="shrink-0"
                aria-hidden="true"
              />
              <span>{{
                $t('activity_requests.history.resolved_by', { name: request.resolved_by ?? '' })
              }}</span>
            </span>
            <time
              v-if="outcomeAt"
              :datetime="outcomeAt"
              class="text-xs text-muted-foreground tabular-nums"
              >{{ formatDateTime(outcomeAt) }}</time
            >
            <span
              v-if="deadline && !deadlineInHeader"
              class="inline-flex items-center gap-1.5 tabular-nums"
              data-slot="activity-request-deadline"
            >
              <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
              <span>{{
                $t(
                  deadline === 'pending'
                    ? 'activity_requests.valid_until'
                    : 'activity_requests.history.expired_at',
                )
              }}</span>
              <time :datetime="request.expires_at">{{ formatDateTime(request.expires_at) }}</time>
            </span>
          </div>

          <ul
            v-if="results.length"
            class="flex flex-wrap items-center gap-1.5"
            :aria-label="$t('activity_requests.history.results')"
          >
            <li v-for="result in results" :key="result.key" class="max-w-full min-w-0">
              <Link
                v-if="result.url"
                :href="result.url"
                :class="[
                  'inline-flex min-h-7 max-w-full items-center gap-1.5 rounded-md border u-control px-2.5 py-1',
                  'text-xs font-medium text-foreground tabular-nums transition-colors',
                  'pointer-coarse:min-h-11',
                  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                ]"
              >
                <component
                  :is="result.icon"
                  class="size-3.5 shrink-0 text-muted-foreground"
                  aria-hidden="true"
                />
                <span class="wrap-anywhere">{{ result.label }}</span>
                <ArrowUpRight class="size-3 shrink-0 text-muted-foreground" aria-hidden="true" />
              </Link>
              <span
                v-else
                class="inline-flex min-h-7 max-w-full items-center gap-1.5 rounded-sm border border-border/70 bg-(--inset) px-2.5 py-1 text-xs text-muted-foreground tabular-nums"
              >
                <component :is="result.icon" class="size-3.5 shrink-0" aria-hidden="true" />
                <span class="wrap-anywhere">{{ result.label }}</span>
              </span>
            </li>
          </ul>

          <div
            v-if="closedRecipients?.length"
            class="flex flex-wrap items-center gap-x-2 gap-y-1.5 border-t border-border/60 pt-2 text-xs text-muted-foreground"
            data-slot="activity-request-linked-closures"
          >
            <span class="inline-flex items-center gap-1.5">
              <CheckCheck class="size-3.5 shrink-0 text-status-success" aria-hidden="true" />
              <span>{{ $t('activity_requests.history.closed_by_reply') }}</span>
            </span>
            <UsersAvatarGroup
              v-if="closedRecipients.length >= RECIPIENT_GROUP_THRESHOLD"
              :users="closedRecipients"
              :max="3"
              size="xs"
              expandable
              :popover-title="$t('activity_requests.history.recipients')"
              :trigger-label="`${$t('activity_requests.history.recipients')} · ${closedRecipients.length}`"
            >
              <template #user-additional-info="{ user }">
                <span v-if="user.period" class="text-xs text-muted-foreground tabular-nums">
                  {{
                    formatRequestPeriod(
                      user.period.start,
                      user.period.end,
                      locale,
                      $t('activity_requests.legacy_period'),
                    )
                  }}
                </span>
              </template>
            </UsersAvatarGroup>
            <div
              v-for="(person, index) in closedRecipients"
              v-else
              :key="person.id ?? `${person.name ?? 'unknown'}-${index}`"
              class="inline-flex min-w-0 items-center gap-1.5"
            >
              <UserAvatar :user="person" size="xxs" class="shrink-0" aria-hidden="true" />
              <span class="font-medium wrap-anywhere text-foreground">
                {{ person.name ?? $t('activity_requests.history.unknown_recipient') }}
                <span v-if="person.period" class="font-normal text-muted-foreground tabular-nums">
                  ·
                  {{
                    formatRequestPeriod(
                      person.period.start,
                      person.period.end,
                      locale,
                      $t('activity_requests.legacy_period'),
                    )
                  }}
                </span>
              </span>
            </div>
          </div>

          <div
            v-if="request.institution"
            class="flex items-center gap-1.5 text-xs wrap-anywhere text-muted-foreground"
          >
            <UserAvatar
              v-if="request.requester_person"
              :user="request.requester_person"
              size="xxs"
              class="shrink-0"
              aria-hidden="true"
            />
            <Cog v-else-if="request.automatic" class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{ sender }}</span>
          </div>

          <blockquote
            v-if="hasNote"
            :class="[
              'rounded-sm border border-l-2 border-border/70 border-l-foreground/30 wrap-anywhere whitespace-pre-line',
              'bg-(--inset) px-3 py-2 text-xs leading-relaxed text-foreground/90',
            ]"
          >
            {{ request.note }}
          </blockquote>
        </div>

        <div
          v-if="hasAnswerAction"
          class="col-span-2 flex @min-[34rem]:col-span-1 @min-[34rem]:justify-end @min-[34rem]:self-start"
        >
          <Button as-child variant="outline" size="sm" voice="sentence" class="min-h-8">
            <a :href="request.answer_url!">
              <MessageSquareReply class="size-3.5 shrink-0" aria-hidden="true" />
              {{ $t('activity_requests.personal.answer') }}
            </a>
          </Button>
        </div>
      </div>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
  ArrowUpRight,
  CalendarClock,
  CalendarDays,
  CalendarRange,
  CalendarX,
  CheckCheck,
  Cog,
  ListChecks,
  MailQuestion,
  MessageSquareReply,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { StatusBadge } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { activityRequestStatuses } from '@/Constants/statusIcons';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';

import {
  formatRequestPeriod,
  requestDeadline,
  requestPerson,
  requestSender,
  type ClosedRequestRecipient,
  type RequestPerson,
} from './activityRequestHistory';
import type { ActivityRequestHistoryItem } from './InstitutionActivityRequestHistory.vue';

const props = defineProps<{
  request: ActivityRequestHistoryItem;
  recipients?: RequestPerson[];
  closedRecipients?: ClosedRequestRecipient[];
  periodInHeader?: boolean;
  deadlineInHeader?: boolean;
  noteInHeader?: boolean;
}>();
const RECIPIENT_GROUP_THRESHOLD = 10;
const { locale, formatDate, formatDateTime } = useDateFormatter();
const recordLinkClass =
  'hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';
const heading = computed(
  () => props.request.institution?.name ?? $t('activity_requests.personal.unavailable_institution'),
);
const people = computed(() => props.recipients ?? [requestPerson(props.request)]);
const sender = computed(() => requestSender(props.request));
const period = computed(() =>
  formatRequestPeriod(
    props.request.period_start,
    props.request.period_end,
    locale.value,
    $t('activity_requests.legacy_period'),
  ),
);
const deadline = computed(() => requestDeadline(props.request));
const hasAnswerAction = computed(
  () => props.request.status === 'pending' && Boolean(props.request.answer_url),
);
const hasResolvedBy = computed(
  () => props.request.status === 'resolved' && Boolean(props.request.resolved_by),
);
const hasNote = computed(() => !props.noteInHeader && Boolean(props.request.note?.trim()));
const outcomeAt = computed(() => {
  const { status, answered_at, resolved_at } = props.request;
  return status === 'answered' ? answered_at : status === 'resolved' ? resolved_at : null;
});

const outcome = computed(() => {
  const { status, answer, resolution_source, meetings, check_ins } = props.request;
  if (status === 'answered' && answer) return $t(`activity_requests.history.answers.${answer}`);
  if (status !== 'resolved') return null;

  const reason =
    resolution_source ?? (meetings.length ? 'meeting' : check_ins.length ? 'check_in' : null);
  switch (reason) {
    case 'meeting':
    case 'check_in':
    case 'confirmed_period':
    case 'task_completed':
      return $t(`activity_requests.resolution.${reason}`);
    default:
      return null;
  }
});

const outcomeIcon = computed(() => {
  const { resolution_source, answer, status } = props.request;
  if (status === 'resolved' && resolution_source === 'task_completed') return Cog;
  if (resolution_source === 'check_in' || answer === 'not_met') return CalendarX;
  return null;
});

const hasOutcomeLine = computed(() =>
  Boolean(
    outcome.value ||
    hasResolvedBy.value ||
    outcomeAt.value ||
    (deadline.value && !props.deadlineInHeader),
  ),
);

const results = computed(() => {
  const { meetings, check_ins, period_start, period_end } = props.request;
  return [
    ...meetings.map((meeting) => {
      const email = isEmailMeeting(meeting);
      const date =
        meeting.start_time && !email
          ? formatDateTime(meeting.start_time)
          : formatDate(meeting.date);
      return {
        key: `meeting-${meeting.id}`,
        date: meeting.date,
        time: meeting.start_time ?? '',
        icon: CalendarDays,
        url: meeting.url,
        label: $t(
          email ? 'activity_requests.history.email_decision' : 'activity_requests.history.meeting',
          { date },
        ),
      };
    }),
    ...check_ins
      .filter((checkIn) => {
        const reportsNoMeeting =
          props.request.answer === 'not_met' || props.request.resolution_source === 'check_in';
        return !reportsNoMeeting || checkIn.start !== period_start || checkIn.end !== period_end;
      })
      .map((checkIn) => ({
        key: `check-in-${checkIn.id}`,
        date: checkIn.start,
        time: '',
        icon: CalendarX,
        url: null,
        label:
          checkIn.start === period_start && checkIn.end === period_end
            ? $t('activity_requests.history.check_in_requested_period')
            : $t('activity_requests.history.check_in_period', {
                period: formatRequestPeriod(checkIn.start, checkIn.end, locale.value, ''),
              }),
      })),
  ].sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));
});

const hasBody = computed(() =>
  Boolean(
    props.request.institution ||
    !props.periodInHeader ||
    hasOutcomeLine.value ||
    results.value.length > 0 ||
    (props.closedRecipients?.length ?? 0) > 0 ||
    hasNote.value,
  ),
);
</script>
