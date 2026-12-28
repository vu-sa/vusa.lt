import { getActiveLanguage, trans } from 'laravel-vue-i18n';

import { formatDateWith, formatRecordDate } from '@/Utils/dateTime';

import type { StatisticsComparison } from '../types';
import type { TermRow, TermStoryData } from './termStory';

export type TermScene = 'start' | 'whole' | 'silent' | 'ended' | 'compare' | 'next';

export interface TermFact {
  label: string;
  value: string | number;
}

export interface TermStep {
  scene: TermScene;
  title: string;
  /** The step's one large number. */
  figure?: string;
  change?: { by: number; unit?: '%' | 'points' };
  facts: TermFact[];
  /** What could be misread, behind the ⓘ. */
  info?: string;
  /** The same step for the row the reader follows. */
  followed?: TermFact[];
}

const t = (key: string, values: Record<string, string | number> = {}) =>
  trans(
    `visak.statistics.term.${key}`,
    Object.fromEntries(Object.entries(values).map(([name, value]) => [name, String(value)])),
  );

/** The figures beside each picture. The picture tells the story, so there are no sentences here. */
export function termSteps(
  story: TermStoryData,
  name: string,
  followed: TermRow | undefined,
  previous: StatisticsComparison['previous'],
): TermStep[] {
  const { facts, units } = story;
  const fact = (key: string, value: string | number): TermFact => ({
    label: t(`facts.${key}`),
    value,
  });
  const [busiest] = Object.entries(facts.months).sort(([, a], [, b]) => b - a);
  const ownVotes = followed?.meetings.flatMap((entry) => entry.votes) ?? [];
  const ownSilent =
    followed?.institutions.filter((institution) => institution.state === 'no_info').length ?? 0;
  const filled = facts.meetings - facts.unfilled;
  const tooLittle = facts.rate === null || filled < facts.unfilled;

  const steps: Array<TermStep | null> = [
    {
      scene: 'start',
      title: name,
      facts: [fact('institutions', facts.institutions), fact('people', facts.people)],
      followed: followed && [
        fact('people', followed.people.length),
        fact('vacant', followed.vacant),
      ],
    },
    {
      scene: 'whole',
      title: t('names.whole'),
      figure: String(facts.meetings),
      change:
        previous && previous.meetings_count > 0
          ? {
              by: Math.round(
                ((facts.meetings - previous.meetings_count) / previous.meetings_count) * 100,
              ),
              unit: '%',
            }
          : undefined,
      facts: [
        ...(busiest
          ? [
              {
                label: t('facts.busiest', {
                  month: formatDateWith(
                    `${busiest[0]}-15`,
                    { month: 'long' },
                    { locale: getActiveLanguage() },
                  ),
                }),
                value: busiest[1],
              },
            ]
          : []),
        ...Object.entries(facts.formats)
          .sort(([, a], [, b]) => b - a)
          .map(([format, count]) => ({
            label: trans(`visak.statistics.formats.${format}`),
            value: count,
          })),
      ],
      followed:
        followed &&
        (followed.meetings.length > 0
          ? [
              fact('first', formatRecordDate(followed.meetings[0]!.date)),
              fact('last', formatRecordDate(followed.meetings.at(-1)!.date)),
            ]
          : [fact('meetings', 0)]),
    },
    facts.unknown > 0
      ? {
          scene: 'silent',
          title: t('names.silent'),
          figure: `${facts.unknown} / ${facts.institutions}`,
          facts: [
            { label: trans('visak.statistics.states.met'), value: facts.met },
            { label: trans('visak.statistics.states.declared_none'), value: facts.none },
          ],
          info: t('silent.info'),
          followed:
            followed && !story.single
              ? [fact('silent', `${ownSilent} / ${followed.institutions.length}`)]
              : undefined,
        }
      : null,
    {
      scene: 'ended',
      title: t('ended.title'),
      figure:
        facts.votes === 0
          ? undefined
          : facts.rate === null
            ? `${facts.good} / ${facts.votes}`
            : `${facts.rate}%`,
      facts: [
        fact('votes', facts.votes),
        ...(facts.bad > 0 ? [fact('lost', facts.bad)] : []),
        ...(facts.unfilled > 0 ? [fact('unfilled', facts.unfilled)] : []),
      ],
      info: facts.unfilled > 0 ? t('ended.info') : undefined,
      followed:
        followed && ownVotes.length > 0
          ? [
              fact(
                'matched',
                `${ownVotes.filter((vote) => vote === 'good').length} / ${ownVotes.length}`,
              ),
            ]
          : undefined,
    },
    story.single || units.length > 1
      ? {
          scene: 'compare',
          title: t(
            tooLittle ? 'compare.early' : story.single ? 'compare.title_one' : 'compare.title',
          ),
          facts: tooLittle ? [fact('filled', `${filled} / ${facts.meetings}`)] : [],
          info: tooLittle ? t('compare.info') : undefined,
        }
      : null,
    {
      scene: 'next',
      title: t(facts.unfilled + facts.unknown + facts.vacant > 0 ? 'next.title' : 'next.done'),
      facts: [],
    },
  ];

  return steps.filter((step) => step !== null);
}
