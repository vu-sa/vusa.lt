import { describe, expect, it } from 'vite-plus/test';

import { statisticsRows } from '../statisticsViews';
import { termSteps } from '../term/termSteps';
import { buildTermStory, exampleOf } from '../term/termStory';
import type {
  StatisticsComparison,
  StatisticsCoverage,
  StatisticsInstitution,
  StatisticsMeetingRecord,
} from '../types';

const body = (id: string, typeId: number): StatisticsInstitution => ({
  id,
  name: id,
  type_id: typeId,
  state: 'met',
  meetings_count: 1,
  active_representatives: 0,
  duties_total: 2,
  duties_vacant: 1,
  representatives: [],
});
const meeting = (
  id: string,
  institutionIds: string[],
  votes: Partial<StatisticsMeetingRecord['votes']> = {},
  over: Partial<StatisticsMeetingRecord> = {},
): StatisticsMeetingRecord => ({
  id,
  date: '2026-09-01',
  format: 'remote',
  institution_ids: institutionIds,
  filled: true,
  discussed: 0,
  votes: { aligned: 0, mixed: 0, neutral: 0, misaligned: 0, unknown: 0, ...votes },
  ...over,
});

function storyOf(
  units: StatisticsInstitution[][],
  records: StatisticsMeetingRecord[],
  limit = 14,
  unknown = 0,
) {
  const all = units.flat();
  const coverage = {
    types: [
      { id: 1, title: 'Taryba' },
      { id: 2, title: 'Komitetas' },
    ],
    tenants: units.map((institutions, index) => ({
      id: index + 1,
      shortname: `VU SA U${index + 1}`,
      institutions,
    })),
    totals: {
      institutions_total: all.length,
      met: all.length,
      declared_none: 0,
      no_info: unknown,
      duties_vacant: all.length,
      representatives: { total: 3 },
    },
  } as unknown as StatisticsCoverage;

  return buildTermStory({
    rows: statisticsRows(coverage, records),
    records,
    coverage,
    single: units.length === 1,
    limit,
    names: { single: 'Institucijos', other: 'Kita' },
  });
}
const scenes = (story: ReturnType<typeof storyOf>) =>
  termSteps(story, 'X', undefined, null).map((step) => step.scene);

describe('buildTermStory', () => {
  it('names a group only for types with several institutions', () => {
    const story = storyOf([[body('council', 1), body('a', 2), body('b', 2)]], []);

    expect(story.rows.map((row) => row.group)).toEqual(['Institucijos', 'Komitetas', undefined]);
  });

  it('keeps the most active institutions and counts the rest, without losing their meetings from the totals', () => {
    const quiet = Array.from({ length: 5 }, (_, index) => body(`quiet${index}`, 2));
    const story = storyOf(
      [[...quiet, body('busy', 2)]],
      [meeting('1', ['busy']), meeting('2', ['busy']), meeting('3', ['quiet4'], { unknown: 1 })],
      2,
    );

    expect(story.rows.map((row) => row.key).sort()).toEqual(['busy', 'quiet4']);
    expect(story.hidden).toBe(4);
    expect(story.facts.meetings).toBe(3);
  });

  it('counts a joint meeting once although both units show it', () => {
    const story = storyOf(
      [[body('a', 1)], [body('b', 1)]],
      [meeting('1', ['a', 'b'], { aligned: 2 })],
    );

    expect(story.rows.map((row) => row.meetings.length)).toEqual([1, 1]);
    expect(story.facts).toMatchObject({ meetings: 1, votes: 2, good: 2 });
  });
});

describe('meeting endings', () => {
  it('lets one lost vote decide, and keeps every unfilled meeting hollow', () => {
    const story = storyOf(
      [[body('a', 1)]],
      [
        meeting('good', ['a'], { aligned: 2 }),
        meeting('bad', ['a'], { aligned: 3, misaligned: 1 }),
        meeting('open', ['a'], { aligned: 1 }, { filled: false }),
        meeting('none', ['a']),
      ],
    );

    expect(
      Object.fromEntries(story.rows[0]!.meetings.map((entry) => [entry.id, entry.ending])),
    ).toEqual({ good: 'good', bad: 'bad', open: 'open', none: 'none' });
    expect(story.facts.unfilled).toBe(1);
  });
});

describe('termSteps', () => {
  it('starts with the meetings and tells of silence only when there is some', () => {
    const records = [meeting('1', ['a'])];

    expect(scenes(storyOf([[body('a', 1)]], records))).toEqual([
      'start',
      'whole',
      'ended',
      'compare',
      'next',
    ]);
    expect(scenes(storyOf([[body('a', 1)]], records, 14, 1))).toEqual([
      'start',
      'whole',
      'silent',
      'ended',
      'compare',
      'next',
    ]);
  });

  it('compares with the last term only when it had meetings', () => {
    const story = storyOf([[body('a', 1)]], [meeting('1', ['a']), meeting('2', ['a'])]);
    const change = (count: number | null) =>
      termSteps(
        story,
        'X',
        undefined,
        count === null
          ? null
          : ({ label: '2025–2026', meetings_count: count } as StatisticsComparison['previous']),
      ).find((step) => step.scene === 'whole')?.change;

    expect(change(1)).toEqual({ by: 100, unit: '%' });
    expect(change(4)).toEqual({ by: -50, unit: '%' });
    expect(change(0)).toBeUndefined();
    expect(change(null)).toBeUndefined();
  });

  it('compares units only when at least two have enough votes', () => {
    const units = [[body('a', 1)], [body('b', 1)]];

    expect(
      scenes(
        storyOf(units, [meeting('1', ['a'], { aligned: 12 }), meeting('2', ['b'], { aligned: 3 })]),
      ),
    ).not.toContain('compare');
    expect(
      scenes(
        storyOf(units, [
          meeting('1', ['a'], { aligned: 12 }),
          meeting('2', ['b'], { aligned: 13 }),
        ]),
      ),
    ).toContain('compare');
  });

  it('opens only a meeting the reader may read, preferring the followed row', () => {
    const story = storyOf(
      [[body('a', 1), body('b', 2)]],
      [
        meeting('1', ['a'], { aligned: 1, misaligned: 1 }),
        meeting('2', ['b'], { aligned: 1 }),
        meeting('3', ['b'], { aligned: 9 }, { id: null }),
      ],
    );

    expect(exampleOf(story.rows, undefined)?.id).toBe('1');
    expect(
      exampleOf(
        story.rows,
        story.rows.find((row) => row.key === 'b'),
      )?.id,
    ).toBe('2');
  });
});
