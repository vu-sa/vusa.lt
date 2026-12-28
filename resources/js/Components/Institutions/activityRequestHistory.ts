import { trans as $t } from 'laravel-vue-i18n';

import type { AvatarUser } from '@/Components/Avatars/UserAvatar.vue';
import { formatEventDateSpan } from '@/Utils/dateTime';

import type { ActivityRequestHistoryItem } from './InstitutionActivityRequestHistory.vue';

export function formatRequestPeriod(
  start: string,
  end: string | null,
  locale: string,
  legacyEnd: string,
): string {
  const period = formatEventDateSpan(start, end, { locale, allDay: true }).primary;
  return end ? period : `${period} – ${legacyEnd}`;
}

export function requestDeadline(request: ActivityRequestHistoryItem): 'pending' | 'expired' | null {
  return request.status === 'pending' || request.status === 'expired' ? request.status : null;
}

export function requestSender({
  requester,
  automatic,
}: Pick<ActivityRequestHistoryItem, 'requester' | 'automatic'>): string {
  return requester
    ? $t('activity_requests.history.sent_by', { name: requester })
    : $t(
        automatic === false
          ? 'activity_requests.history.unknown_sender'
          : 'activity_requests.automatic',
      );
}

export interface RequestPerson extends AvatarUser {
  id?: string;
}

export interface ClosedRequestRecipient extends RequestPerson {
  period?: { start: string; end: string | null };
}

export function requestPerson(request: ActivityRequestHistoryItem): RequestPerson {
  return (
    request.recipient_person ?? {
      name: request.recipient ?? $t('activity_requests.history.unknown_recipient'),
    }
  );
}

function resultKeys(request: ActivityRequestHistoryItem): string[] {
  return [
    ...request.meetings.map((meeting) => `meeting-${meeting.id}`),
    ...request.check_ins.map((checkIn) => `check-in-${checkIn.id}`),
  ];
}

export function relatedReply(
  request: ActivityRequestHistoryItem,
  replies: ActivityRequestHistoryItem[],
): ActivityRequestHistoryItem | undefined {
  const records = resultKeys(request);
  return replies.find((reply) => {
    if (reply.note !== request.note || !reply.answer || reply.answer === 'not_mine') return false;
    const replyRecords = resultKeys(reply);
    if (!records.every((record) => replyRecords.includes(record))) return false;

    return request.resolved_by_request_id
      ? request.resolved_by_request_id === reply.id
      : records.length > 0 &&
          request.resolved_at?.slice(0, 16) === reply.answered_at?.slice(0, 16) &&
          ['meeting', 'check_in'].includes(request.resolution_source ?? '');
  });
}
