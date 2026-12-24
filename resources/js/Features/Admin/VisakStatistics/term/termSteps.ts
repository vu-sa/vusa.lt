import { getActiveLanguage, trans, transChoice } from 'laravel-vue-i18n';

import { formatDateWith, formatRecordDate } from '@/Utils/dateTime';

import type { StatisticsComparison } from '../types';

import type { TermRow, TermStoryData } from './termStory';

export type TermScene = 'start' | 'whole' | 'silent' | 'ended' | 'compare' | 'next';

export interface TermStep { scene: TermScene; title: string; text: string; caution?: string; follow?: string }

const SILENT_NAMED = 4;

const t = (key: string, values: Record<string, string | number> = {}) => trans(`visak.statistics.term.${key}`, Object.fromEntries(Object.entries(values).map(([name, value]) => [name, String(value)])));
const counted = (key: string, count: number) => transChoice(`visak.statistics.term.${key}`, count, { count: String(count) });
const sentences = (parts: Array<string | null | undefined | false>) => parts.filter(Boolean).join(' ');

function againstLastTerm(meetings: number, previous: StatisticsComparison['previous']): string | null {
  if (!previous || previous.meetings_count === 0) {
    return null;
  }
  const change = Math.round(((meetings - previous.meetings_count) / previous.meetings_count) * 100);

  return t(change === 0 ? 'whole.same' : change > 0 ? 'whole.more' : 'whole.fewer', { count: Math.abs(change), term: previous.label });
}

function silentNames(story: TermStoryData): string | null {
  const names = story.rows.filter(row => row.institutions.some(institution => institution.state === 'no_info')).map(row => row.label);
  if (!story.single || names.length === 0 || story.hidden > 0) {
    return null;
  }

  return t(names.length > SILENT_NAMED ? 'silent.names_more' : 'silent.names', { names: names.slice(0, SILENT_NAMED).join(', '), more: names.length - SILENT_NAMED });
}

/** The words beside each picture, written from the figures. `followed` adds a line about the row the reader picked. */
export function termSteps(story: TermStoryData, name: string, followed: TermRow | undefined, previous: StatisticsComparison['previous']): TermStep[] {
  const { facts, units } = story;
  const [usual] = Object.entries(facts.formats).sort(([, a], [, b]) => b - a);
  const [busiest] = Object.entries(facts.months).sort(([, a], [, b]) => b - a);
  const lost = story.rows
    .map(row => ({ label: row.label, count: row.meetings.flatMap(entry => entry.votes).filter(vote => vote === 'bad').length }))
    .filter(row => row.count > 0).sort((a, b) => b.count - a.count).slice(0, 3);
  const ownVotes = followed?.meetings.flatMap(entry => entry.votes) ?? [];
  const ownSilent = followed?.institutions.filter(institution => institution.state === 'no_info').length ?? 0;
  const ranked = [...units].sort((a, b) => a.value - b.value);
  const tooLittle = facts.rate === null || facts.meetings - facts.unfilled < facts.unfilled;

  const steps: Array<TermStep | null> = [
    {
      scene: 'start',
      title: t('start.title', { name }),
      text: t('start.text', { people: counted('counted_people', facts.people), institutions: facts.institutions }),
      follow: followed && t('start.follow', { people: followed.people.length, vacant: followed.vacant }),
    },
    {
      scene: 'whole',
      title: counted('whole.title', facts.meetings),
      text: sentences([
        againstLastTerm(facts.meetings, previous),
        busiest && t('whole.busiest', { month: formatDateWith(`${busiest[0]}-15`, { month: 'long' }, { locale: getActiveLanguage() }), count: busiest[1] }),
        usual && t('whole.usual', { format: trans(`visak.statistics.formats.${usual[0]}`).toLowerCase(), count: usual[1] }),
      ]),
      follow: followed && (followed.meetings.length > 0
        ? t('whole.follow', { first: formatRecordDate(followed.meetings[0]!.date), last: formatRecordDate(followed.meetings.at(-1)!.date) })
        : t('whole.follow_none')),
    },
    facts.unknown > 0
      ? {
          scene: 'silent',
          title: t('silent.title', { count: facts.unknown, total: facts.institutions }),
          text: sentences([t('silent.text', { met: facts.met, none: facts.none }), silentNames(story)]),
          caution: t('silent.caution'),
          follow: followed && !story.single ? t('silent.follow', { count: ownSilent, total: followed.institutions.length }) : undefined,
        }
      : null,
    {
      scene: 'ended',
      title: facts.votes === 0 ? t('ended.none') : facts.rate === null ? t('ended.title_few', { good: facts.good, total: facts.votes }) : t('ended.title', { rate: facts.rate }),
      text: sentences([
        facts.votes > 0 && counted('ended.recorded', facts.votes),
        facts.votes > 0 && (facts.bad > 0 ? t('ended.lost', { count: facts.bad, rows: lost.map(row => `${row.label} (${row.count})`).join(', ') }) : t('ended.none_lost')),
        t('ended.pick'),
      ]),
      caution: facts.unfilled > 0 ? t('ended.open', { count: facts.unfilled }) : undefined,
      follow: followed && ownVotes.length > 0 ? t('ended.follow', { good: ownVotes.filter(vote => vote === 'good').length, total: ownVotes.length }) : undefined,
    },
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
    {
      scene: 'next',
      title: t('next.title'),
      text: t(facts.unfilled + facts.unknown + facts.vacant > 0 ? 'next.text' : 'next.done'),
    },
  ];

  return steps.filter(step => step !== null);
}
