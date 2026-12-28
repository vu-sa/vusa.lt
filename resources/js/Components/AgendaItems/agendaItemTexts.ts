import { trans as $t } from 'laravel-vue-i18n';

import { meetingMoment, type AgendaItemTypeMeeting } from './agendaItemTypes';
import type { AgendaTemplateField } from './agendaTemplates';

/** A field written on the page; `help` and `hint` read as one line under it. */
export interface WrittenField extends AgendaTemplateField {
  hint?: string;
  /** Why it should be written, shown while it is empty. */
  reminder?: string;
}

interface TextContext {
  meeting?: AgendaItemTypeMeeting | null;
  /** Readers of vusa.lt see the text too. */
  shownPublicly: boolean;
  requiresStudentPerspective?: boolean;
  /** The students' vote is already recorded. */
  voted?: boolean;
  /** Students voted against or abstained. */
  reasoningExpected?: boolean;
}

const text = (
  key: string,
  label: string,
  help: string,
  example: string,
  hints: Array<string | false>,
  maxLength: number | null = null,
): WrittenField => ({
  key,
  kind: 'textarea',
  required: false,
  group: null,
  max_length: maxLength,
  label,
  help,
  example,
  hint: hints.filter(Boolean).join(' ') || undefined,
  shared: false,
  options: [],
});

const publicNote = ({ shownPublicly }: TextContext) =>
  shownPublicly && $t('meetings.item.texts.public');

export function discussionField(context: TextContext): WrittenField {
  const { channel, timing } = meetingMoment(context.meeting);

  return text(
    'description',
    $t('meetings.item.description'),
    $t('meetings.item.texts.discussion'),
    $t('meetings.item.texts.discussion_example'),
    [
      context.requiresStudentPerspective !== false &&
        $t('meetings.item.texts.discussion_not_position'),
      channel === 'meeting' && timing === 'upcoming' && $t('meetings.item.texts.discussion_before'),
      publicNote(context),
    ],
  );
}

/** The students' view is often never said aloud, so the hint nudges before the meeting and only asks for it after. */
export function positionField(context: TextContext): WrittenField {
  const { channel, timing } = meetingMoment(context.meeting);

  const field = text(
    'student_position',
    $t('meetings.item.student_position'),
    $t('meetings.item.texts.position'),
    $t('meetings.item.texts.position_example'),
    [
      channel === 'meeting' && timing === 'upcoming' && $t('meetings.item.texts.position_before'),
      channel === 'meeting' && timing === 'past' && $t('meetings.item.texts.position_after'),
      Boolean(context.voted) && $t('meetings.item.texts.position_voted'),
      publicNote(context),
    ],
    5000,
  );

  return context.reasoningExpected
    ? { ...field, reminder: $t('agenda_templates.ui.reasoning_hint') }
    : field;
}
