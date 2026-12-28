import { describe, expect, it } from 'vite-plus/test';

import { MeetingType } from '@/Types/enums';

import { discussionField, positionField } from '../agendaItemTexts';

const DAY = 86_400_000;
const meeting = (days: number, type = MeetingType.Remote) => ({
  start_time: new Date(Date.now() + days * DAY).toISOString(),
  type,
});
const T = 'meetings.item.texts';

describe('agenda item hints', () => {
  it.each([
    ['before the meeting, nudges to say it there', meeting(2), `${T}.position_before`],
    ['after it, asks for the view even if nobody said it', meeting(-2), `${T}.position_after`],
    ['by email there is no meeting to speak at', meeting(-2, MeetingType.Email), undefined],
  ])('%s', (_, held, hint) => {
    expect(positionField({ meeting: held, shownPublicly: false }).hint).toBe(hint);
  });

  it('asks for reasons once the vote is recorded, and warns when the text is public', () => {
    const { hint } = positionField({ meeting: meeting(-2), shownPublicly: true, voted: true });

    expect(hint).toBe(`${T}.position_after ${T}.position_voted ${T}.public`);
  });

  it('points to the position field only where students have one', () => {
    expect(discussionField({ meeting: meeting(-2), shownPublicly: false }).hint).toBe(
      `${T}.discussion_not_position`,
    );
    expect(
      discussionField({
        meeting: meeting(-2),
        shownPublicly: false,
        requiresStudentPerspective: false,
      }).hint,
    ).toBeUndefined();
  });
});
