<template>
  <CollectionRow class="px-3 py-3 sm:px-4" data-slot="activity-request-recipient">
    <div class="@container min-w-0">
      <div class="grid gap-3 @min-[34rem]:grid-cols-[minmax(0,1fr)_auto]">
        <div class="min-w-0">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <template v-if="request.institution">
                <p class="text-base font-semibold leading-snug wrap-anywhere text-foreground">
                  <Link v-if="request.institution.url" :href="request.institution.url" :class="recordLinkClass" class="inline-flex items-center pointer-coarse:min-h-11">
                    {{ heading }}
                  </Link>
                  <span v-else>{{ heading }}</span>
                </p>
              </template>
              <div v-else-if="people.length > 1" class="-ml-1 w-fit">
                <UsersAvatarGroup
                  :users="people"
                  :max="2"
                  size="xs"
                  expandable
                  :popover-title="$t('activity_requests.history.recipients')"
                  :trigger-label="`${$t('activity_requests.history.recipients')} · ${people.length}`"
                >
                  <template #trigger-prefix>
                    <span class="hidden text-xs font-semibold text-foreground @min-[19rem]:inline">{{ $t('activity_requests.history.recipients') }}</span>
                  </template>
                </UsersAvatarGroup>
              </div>
              <div v-else class="flex min-h-6 min-w-0 items-center gap-2">
                <UserAvatar v-if="people[0]?.name" :user="people[0]" size="xs" class="shrink-0" aria-hidden="true" />
                <span class="text-sm font-semibold leading-snug wrap-anywhere text-foreground">{{ people[0]?.name ?? $t('activity_requests.history.unknown_recipient') }}</span>
              </div>
            </div>
            <StatusBadge v-if="!statusInHeader" :status="activityRequestStatuses[request.status]" voice="sentence" class="mt-0.5 shrink-0" />
          </div>
          <div v-if="request.institution" class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs" data-slot="activity-request-period">
            <span class="inline-flex items-start gap-1.5">
              <component :is="request.campaign_type === 'missing_meetings' ? ListChecks : MailQuestion" class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
              <span>{{ $t(`activity_requests.campaigns.${request.campaign_type}`) }}</span>
            </span>
            <span class="inline-flex items-start gap-1.5 text-muted-foreground">
              <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
              <span>{{ period }}</span>
            </span>
          </div>
          <p v-if="!request.institution && !periodInHeader" class="mt-1.5 flex items-start gap-1.5 text-xs text-muted-foreground" data-slot="activity-request-period">
            <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{ $t('activity_requests.history.period') }} · {{ period }}</span>
          </p>
          <div v-if="outcome || outcomeAt || (deadline && !deadlineInHeader)"
            class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-1 text-xs text-muted-foreground"
            data-slot="activity-request-outcome">
            <span v-if="outcome" class="inline-flex min-w-0 items-start gap-1.5">
              <component :is="outcomeIcon" v-if="outcomeIcon" class="size-3.5 shrink-0" aria-hidden="true" />
              <span>{{ outcome }}</span>
            </span>
            <div v-if="request.status === 'resolved' && request.resolved_by" class="inline-flex items-center gap-1.5 text-xs wrap-anywhere text-muted-foreground">
              <UserAvatar v-if="request.resolved_by_person" :user="request.resolved_by_person" size="xxs" class="shrink-0" aria-hidden="true" />
              {{ $t('activity_requests.history.resolved_by', { name: request.resolved_by }) }}
            </div>
            <time v-if="outcomeAt" :datetime="outcomeAt" class="text-xs text-muted-foreground">{{ formatDateTime(outcomeAt) }}</time>
            <span v-if="deadline && !deadlineInHeader" class="inline-flex items-start gap-1.5" data-slot="activity-request-deadline">
              <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
              <span class="flex flex-wrap items-baseline gap-x-1">
                <span v-if="deadline === 'pending'">{{ $t('activity_requests.valid_until') }}</span>
                <time :datetime="request.expires_at">{{ formatDateTime(request.expires_at) }}</time>
              </span>
            </span>
          </div>

          <ul
            v-if="results.length"
            class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs"
            :aria-label="$t('activity_requests.history.results')"
          >
            <li v-for="result in results" :key="result.key" class="min-w-0">
              <component
                :is="result.url ? Link : 'span'"
                :href="result.url ?? undefined"
                :class="[
                  'inline-flex items-center gap-1.5 wrap-anywhere',
                  result.url ? ['min-h-8 py-1 pointer-coarse:min-h-11', recordLinkClass, 'underline underline-offset-4'] : 'py-1 text-muted-foreground',
                ]"
              >
                <component :is="result.icon" class="size-3.5 shrink-0" aria-hidden="true" />
                <span>{{ result.label }}</span>
              </component>
            </li>
          </ul>
          <div
            v-if="closedRecipients?.length"
            class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 border-l border-border pl-2 text-xs"
            data-slot="activity-request-linked-closures"
          >
            <span class="text-muted-foreground">{{ $t('activity_requests.history.closed_by_reply') }}</span>
            <UsersAvatarGroup
              v-if="closedRecipients.length > 1"
              :users="closedRecipients"
              :max="3"
              size="xs"
              expandable
              :popover-title="$t('activity_requests.history.recipients')"
              :trigger-label="`${$t('activity_requests.history.recipients')} · ${closedRecipients.length}`"
            >
              <template #user-additional-info="{ user }">
                <span v-if="user.period" class="text-xs text-muted-foreground">
                  {{ formatRequestPeriod(user.period.start, user.period.end, locale, $t('activity_requests.legacy_period')) }}
                </span>
              </template>
            </UsersAvatarGroup>
            <div v-for="person in closedRecipients" v-else :key="person.id" class="flex min-w-0 items-center gap-1.5">
              <UserAvatar :user="person" size="xxs" class="shrink-0" aria-hidden="true" />
              <span class="wrap-anywhere">
                {{ person.name ?? $t('activity_requests.history.unknown_recipient') }}
                <span v-if="person.period" class="text-muted-foreground">
                  · {{ formatRequestPeriod(person.period.start, person.period.end, locale, $t('activity_requests.legacy_period')) }}
                </span>
              </span>
            </div>
          </div>

          <div v-if="request.institution" class="mt-2 flex items-center gap-1.5 text-xs wrap-anywhere text-muted-foreground">
            <UserAvatar v-if="request.requester_person" :user="request.requester_person" size="xxs" class="shrink-0" aria-hidden="true" />
            <Cog v-else-if="request.automatic" class="size-3.5 shrink-0" aria-hidden="true" />
            {{ sender }}
          </div>

          <blockquote v-if="!noteInHeader && request.note?.trim()" class="mt-2 whitespace-pre-line wrap-anywhere border-l-2 border-border pl-3 text-sm">
            {{ request.note }}
          </blockquote>
        </div>
        <Button
          v-if="request.status === 'pending' && request.answer_url"
          as-child variant="outline" voice="sentence"
          class="min-h-11 self-start justify-self-start"
        >
          <a :href="request.answer_url" @click="emit('answer')">{{ $t('activity_requests.personal.answer') }}</a>
        </Button>
      </div>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarClock, CalendarDays, CalendarRange, CalendarX, Cog, ListChecks, MailQuestion } from '@lucide/vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { activityRequestStatuses } from '@/Constants/statusIcons';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';

import { formatRequestPeriod, requestDeadline, requestPerson, requestSender, type ClosedRequestRecipient, type RequestPerson } from './activityRequestHistory';
import type { ActivityRequestHistoryItem } from './InstitutionActivityRequestHistory.vue';

const props = defineProps<{
  request: ActivityRequestHistoryItem;
  recipients?: RequestPerson[];
  closedRecipients?: ClosedRequestRecipient[];
  periodInHeader?: boolean;
  statusInHeader?: boolean;
  deadlineInHeader?: boolean;
  noteInHeader?: boolean;
}>();
const emit = defineEmits<{ answer: [] }>();
const { locale, formatDate, formatDateTime } = useDateFormatter();
const recordLinkClass = 'hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';
const heading = computed(() => props.request.institution?.name ?? $t('activity_requests.personal.unavailable_institution'));
const people = computed(() => props.recipients ?? [requestPerson(props.request)]);
const sender = computed(() => requestSender(props.request));
const period = computed(() => formatRequestPeriod(
  props.request.period_start, props.request.period_end, locale.value, $t('activity_requests.legacy_period'),
));
const deadline = computed(() => requestDeadline(props.request));
const outcomeAt = computed(() => {
  const { status, answered_at, resolved_at } = props.request;
  return status === 'answered' ? answered_at : status === 'resolved' ? resolved_at : null;
});

const outcome = computed(() => {
  const { status, answer, resolution_source, meetings, check_ins } = props.request;
  if (status === 'answered' && answer) return $t(`activity_requests.history.answers.${answer}`);
  if (status !== 'resolved') return null;

  const reason = resolution_source ?? (meetings.length ? 'meeting' : check_ins.length ? 'check_in' : null);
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

const results = computed(() => {
  const { meetings, check_ins, period_start, period_end } = props.request;
  return [
    ...meetings.map((meeting) => {
      const email = isEmailMeeting(meeting);
      const date = meeting.start_time && !email ? formatDateTime(meeting.start_time) : formatDate(meeting.date);
      return {
        key: `meeting-${meeting.id}`, date: meeting.date, time: meeting.start_time ?? '',
        icon: CalendarDays, url: meeting.url,
        label: $t(email ? 'activity_requests.history.email_decision' : 'activity_requests.history.meeting', { date }),
      };
    }),
    ...check_ins.filter((checkIn) => {
      const reportsNoMeeting = props.request.answer === 'not_met' || props.request.resolution_source === 'check_in';
      return !reportsNoMeeting || checkIn.start !== period_start || checkIn.end !== period_end;
    }).map(checkIn => ({
      key: `check-in-${checkIn.id}`, date: checkIn.start, time: '', icon: CalendarX, url: null,
      label: checkIn.start === period_start && checkIn.end === period_end
        ? $t('activity_requests.history.check_in_requested_period')
        : $t('activity_requests.history.check_in_period', {
            period: formatRequestPeriod(checkIn.start, checkIn.end, locale.value, ''),
          }),
    })),
  ].sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));
});
</script>
