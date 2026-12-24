import { trans, transChoice } from 'laravel-vue-i18n';

import { formatRecordDate } from '@/Utils/dateTime';

import type { TermMeeting, TermRow, TermStoryData } from './termStory';

export type TermScene = 'people' | 'heard' | 'timeline' | 'filled' | 'meeting' | 'votes' | 'compare';

export interface TermStep { scene: TermScene; title: string; text: string; caution?: string; follow?: string }

const t = (key: string, values: Record<string, string | number> = {}) => trans(`visak.statistics.term.${key}`, Object.fromEntries(Object.entries(values).map(([name, value]) => [name, String(value)])));
const counted = (key: string, count: number) => transChoice(`visak.statistics.term.${key}`, count, { count: String(count) });

/** The words beside each picture, written from the figures. `followed` adds a line about the row the reader picked. */
export function termSteps(story: TermStoryData, name: string, followed: TermRow | undefined, meeting: TermMeeting | undefined): TermStep[] {
  const { facts, units } = story;
  const [usual] = Object.entries(facts.formats).sort(([, a], [, b]) => b - a);
  const lost = story.rows
    .map(row => ({ label: row.label, count: row.meetings.flatMap(entry => entry.votes).filter(vote => vote === 'bad').length }))
    .filter(row => row.count > 0).sort((a, b) => b.count - a.count).slice(0, 3);
  const ownVotes = followed?.meetings.flatMap(entry => entry.votes) ?? [];
  const ranked = [...units].sort((a, b) => a.value - b.value);
  const tooLittle = facts.rate === null || facts.meetings - facts.unfilled < facts.unfilled;

  const steps: Array<TermStep | null> = [
    {
      scene: 'people',
      title: t('people.title', { name, people: counted('counted_people', facts.people) }),
      text: t('people.text', { institutions: facts.institutions }),
      caution: facts.vacant > 0 ? t('people.vacant', { count: facts.vacant }) : undefined,
      follow: followed && t('people.follow', { people: followed.people.length, vacant: followed.vacant }),
    },
    {
      scene: 'heard',
      title: t('heard.title', { count: facts.met + facts.none, total: facts.institutions }),
      text: t('heard.text', { met: facts.met, none: facts.none }),
      caution: facts.unknown > 0 ? t('heard.unknown', { count: facts.unknown }) : undefined,
      follow: followed && (followed.meetings.length > 0 ? t('heard.follow', { meetings: counted('counted_meetings', followed.meetings.length) }) : t('heard.follow_none')),
    },
    {
      scene: 'timeline',
      title: counted('timeline.title', facts.meetings),
      text: [t('timeline.text'), usual && t('timeline.usual', { format: trans(`visak.statistics.formats.${usual[0]}`).toLowerCase(), count: usual[1] })].filter(Boolean).join(' '),
      follow: followed && followed.meetings.length > 0
        ? t('timeline.follow', { first: formatRecordDate(followed.meetings[0]!.date), last: formatRecordDate(followed.meetings.at(-1)!.date) })
        : undefined,
    },
    {
      scene: 'filled',
      title: t('filled.title', { filled: facts.meetings - facts.unfilled, total: facts.meetings }),
      text: facts.unfilled > 0 ? t('filled.text', { count: facts.unfilled }) : t('filled.all'),
      caution: facts.unfilled > 0 ? t('filled.caution') : undefined,
      follow: followed && t('filled.follow', { filled: followed.meetings.filter(entry => entry.filled !== false).length, total: followed.meetings.length }),
    },
    meeting
      ? { scene: 'meeting', title: t('meeting.title'), text: t('meeting.text', { institution: meeting.institution, date: formatRecordDate(meeting.date) }) }
      : null,
    facts.votes > 0
      ? {
          scene: 'votes',
          title: facts.rate === null ? t('votes.title_few', { good: facts.good, total: facts.votes }) : t('votes.title', { rate: facts.rate }),
          text: [
            counted('votes.recorded', facts.votes),
            facts.bad > 0 ? t('votes.lost', { count: facts.bad, rows: lost.map(row => `${row.label} (${row.count})`).join(', ') }) : t('votes.none_lost'),
          ].join(' '),
          caution: facts.open > 0 ? t('votes.open', { count: facts.open }) : undefined,
          follow: followed && ownVotes.length > 0 ? t('votes.follow', { good: ownVotes.filter(vote => vote === 'good').length, total: ownVotes.length }) : undefined,
        }
      : null,
    story.single || ranked.length > 1
      ? {
          scene: 'compare',
          title: t(tooLittle ? 'compare.early' : story.single ? 'compare.title_one' : 'compare.title'),
          text: story.single
            ? t('compare.text_one')
            : t('compare.text', { low: ranked[0]!.value, low_unit: ranked[0]!.label, high: ranked.at(-1)!.value, high_unit: ranked.at(-1)!.label }),
          caution: tooLittle ? t('compare.early_text', { filled: facts.meetings - facts.unfilled, total: facts.meetings }) : undefined,
        }
      : null,
  ];

  return steps.filter(step => step !== null);
}
