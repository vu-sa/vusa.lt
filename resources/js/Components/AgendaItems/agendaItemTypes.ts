import type { InertiaForm } from '@inertiajs/vue3';
import { CalendarClock, Coffee, ListX, MessagesSquare, Vote } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import { createVote, type AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { parseDate } from '@/Utils/dateTime';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';

export type AgendaItemType = NonNullable<AgendaItemFormData['type']>;

export interface AgendaItemTypeOption {
  value: AgendaItemType;
  label: string;
  /** Omitted where it would only restate the label. */
  description?: string;
  /** One of the two types nearly every item has. */
  common?: boolean;
  icon: Component;
}

/** `allowed` comes from the item's template; without one every type is offered. */
export const agendaItemTypeOptions = (
  allowed?: readonly AgendaItemType[],
): AgendaItemTypeOption[] =>
  (
    [
      {
        value: 'voting',
        label: $t('Klausimas su balsavimu'),
        description: $t('meetings.item.types.voting'),
        common: true,
        icon: Vote,
      },
      {
        value: 'informational',
        label: $t('Aptarimas'),
        description: $t('meetings.item.types.informational'),
        common: true,
        icon: MessagesSquare,
      },
      {
        value: 'deferred',
        label: $t('Atidėtas'),
        description: $t('meetings.item.types.deferred'),
        icon: CalendarClock,
      },
      {
        value: 'withdrawn',
        label: $t('Išbrauktas'),
        description: $t('meetings.item.types.withdrawn'),
        icon: ListX,
      },
      // A pause is a real agenda entry — excluding it forced editors to mistype it as something else.
      { value: 'break', label: $t('Pertrauka'), icon: Coffee },
    ] satisfies AgendaItemTypeOption[]
  ).filter(({ value }) => !allowed || allowed.includes(value));

export interface AgendaItemTypeMeeting {
  start_time?: string | Date | null;
  type?: string | { value?: string | null } | null;
}

/** Email or in person, held already or still ahead: texts about an item are worded by it. */
export function meetingMoment(meeting?: AgendaItemTypeMeeting | null): {
  channel: 'email' | 'meeting';
  timing: 'undated' | 'past' | 'upcoming';
} {
  const startsAt = meeting?.start_time
    ? (parseDate(meeting.start_time)?.getTime() ?? Number.NaN)
    : Number.NaN;

  return {
    channel: meeting && isEmailMeeting(meeting) ? 'email' : 'meeting',
    timing: Number.isNaN(startsAt) ? 'undated' : startsAt <= Date.now() ? 'past' : 'upcoming',
  };
}

export function agendaItemTypeQuestion(meeting?: AgendaItemTypeMeeting | null): string {
  const { channel, timing } = meetingMoment(meeting);

  return $t(`meetings.item.type_question.${channel}_${timing}`);
}

/** Choosing "Balsavimas" opens the first vote straight away, so the outcome is one more tap. */
export function applyAgendaItemType(
  form: InertiaForm<AgendaItemFormData>,
  value: AgendaItemType,
): void {
  form.type = value;

  if (value === 'voting' && form.votes.length === 0) {
    form.votes.push(createVote());
  }
}
