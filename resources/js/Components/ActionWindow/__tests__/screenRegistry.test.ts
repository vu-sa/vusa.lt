import { describe, expect, it } from 'vite-plus/test';

import type { ScreenId } from '@/Composables/useActionWindow';

import { flowProgress } from '../screenRegistry';

const walk = (screens: ScreenId[], skipped: ScreenId[] = []) =>
  screens.map((id, index) => flowProgress(id, screens.slice(0, index + 1), skipped));

describe('flowProgress', () => {
  it('moves on every screen of a new meeting', () => {
    const steps = walk([
      'meeting.institution',
      'meeting.type',
      'meeting.when',
      'meeting.time',
      'meeting.agenda',
      'meeting.review',
    ]);

    expect(steps.map((progress) => progress?.step)).toEqual([1, 2, 3, 4, 5, 6]);
    expect(steps.every((progress) => progress?.total === 6 && progress.parts === 1)).toBe(true);
  });

  it('counts the search and the calendar as parts of the step they were opened from', () => {
    const steps = walk([
      'meeting.institution',
      'meeting.institution.search',
      'meeting.type',
      'meeting.when',
      'meeting.date',
      'meeting.time',
    ]);

    expect(steps.map((progress) => [progress?.step, progress?.parts])).toEqual([
      [1, 1],
      [1, 2],
      [2, 1],
      [3, 1],
      [3, 2],
      [4, 1],
    ]);
  });

  it('leaves out a step this run skips', () => {
    expect(
      walk(['meeting.type', 'meeting.when', 'meeting.agenda'], ['meeting.time']).map((progress) => [
        progress?.step,
        progress?.total,
      ]),
    ).toEqual([
      [1, 4],
      [2, 4],
      [3, 4],
    ]);
  });

  it('treats institutions and people as one step with a single part', () => {
    expect(walk(['activity.campaign', 'activity.mode', 'activity.people']).at(-1)).toEqual({
      step: 3,
      total: 4,
      parts: 1,
    });
  });
});
