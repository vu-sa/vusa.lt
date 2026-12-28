import { describe, expect, it } from 'vite-plus/test';

import {
  getAgendaItemStatus,
  getAgendaItemStatusMeta,
  getDecisionLabel,
  getStudentBenefitLabel,
  getStudentVoteLabel,
  isVoteComplete,
} from '@/Composables/useAgendaItemStyling';
import { getFacetValueLabel } from '@/Search/admin/Config/collectionFacetConfig';

const vote = (overrides: Record<string, unknown> = {}) => ({
  id: 'v1',
  is_main: true,
  is_consensus: false,
  decision: null,
  student_vote: null,
  student_benefit: null,
  ...overrides,
});

const votingItem = (voteOverrides: Record<string, unknown> = {}) => ({
  id: 'item-1',
  type: 'voting',
  votes: [vote(voteOverrides)],
});

describe('getAgendaItemStatus - governance scope', () => {
  it('still demands the student perspective by default (external bodies)', () => {
    expect(getAgendaItemStatus(votingItem({ decision: 'positive' }))).toBe('no_vote');
    expect(getAgendaItemStatus(votingItem({ decision: 'positive' }), true)).toBe('no_vote');
  });

  it('treats a decision-only vote as decided for internal bodies', () => {
    expect(getAgendaItemStatus(votingItem({ decision: 'positive' }), false)).toBe(
      'decision_positive',
    );
    expect(getAgendaItemStatus(votingItem({ decision: 'negative' }), false)).toBe(
      'decision_negative',
    );
    expect(getAgendaItemStatus(votingItem({ decision: 'neutral' }), false)).toBe('neutral_decided');
  });

  it('keeps consensus, no-vote and non-voting statuses identical in both scopes', () => {
    expect(
      getAgendaItemStatus(votingItem({ decision: 'positive', is_consensus: true }), false),
    ).toBe('consensus');
    expect(getAgendaItemStatus(votingItem(), false)).toBe('no_vote');
    expect(getAgendaItemStatus({ id: 'a', type: 'informational' }, false)).toBe('informational');
  });

  it('resolves external decisions with a student vote through the alignment statuses', () => {
    expect(
      getAgendaItemStatus(votingItem({ decision: 'positive', student_vote: 'positive' })),
    ).toBe('student_aligned');
    expect(
      getAgendaItemStatus(votingItem({ decision: 'positive', student_vote: 'negative' })),
    ).toBe('student_misaligned');
  });
});

describe('isVoteComplete', () => {
  it("needs the students' vote only from external bodies, and never the student benefit", () => {
    expect(isVoteComplete(vote({ decision: 'positive', student_vote: 'negative' }) as never)).toBe(
      true,
    );
    expect(
      isVoteComplete(vote({ decision: 'positive', student_benefit: 'positive' }) as never),
    ).toBe(false);
    expect(isVoteComplete(vote({ decision: 'positive' }) as never, false)).toBe(true);
  });
});

describe('getAgendaItemStatus - several votes', () => {
  const aligned = { decision: 'positive', student_vote: 'positive' };
  const misaligned = { decision: 'positive', student_vote: 'negative' };
  const itemWith = (...votes: Array<Record<string, unknown>>) => ({
    id: 'item-1',
    type: 'voting',
    votes: votes.map((overrides, index) => vote({ id: `v${index}`, is_main: false, ...overrides })),
  });

  it('shows the status the votes share when none is main', () => {
    expect(getAgendaItemStatus(itemWith(aligned, aligned))).toBe('student_aligned');
  });

  it('counts shared internal decisions even when one vote was by consensus', () => {
    const item = itemWith(aligned, { ...aligned, is_consensus: true });

    expect(getAgendaItemStatus(item, false)).toBe('decision_positive');
    expect(getAgendaItemStatus(item)).toBe('mixed');
    expect(getAgendaItemStatus(itemWith({ decision: 'legacy-value' }), false)).toBe('no_vote');
  });

  it('is mixed when the votes disagree', () => {
    expect(getAgendaItemStatus(itemWith(aligned, misaligned))).toBe('mixed');
    expect(
      getAgendaItemStatus(itemWith({ decision: 'positive' }, { decision: 'negative' }), false),
    ).toBe('mixed');
  });

  it('waits for every vote before deciding', () => {
    expect(getAgendaItemStatus(itemWith(aligned, {}))).toBe('no_vote');
  });

  it('lets a main vote decide on its own', () => {
    expect(getAgendaItemStatus(itemWith({ ...misaligned, is_main: true }, aligned))).toBe(
      'student_misaligned',
    );
  });
});

describe('getAgendaItemStatusMeta - governance scope', () => {
  it('labels an internal body decision as decided instead of "Nėra balsavimo rezultato"', () => {
    const meta = getAgendaItemStatusMeta(votingItem({ decision: 'positive' }), false);
    expect(meta.status).toBe('decision_positive');
    expect(meta.label).toBe('Priimtas');
  });

  it('keeps "Nėra balsavimo rezultato" for an external body decision without a student vote', () => {
    expect(getAgendaItemStatusMeta(votingItem({ decision: 'positive' })).label).toBe(
      'Nėra balsavimo rezultato',
    );
  });
});

describe('break agenda items', () => {
  const breakItem = () => ({ id: 'b1', type: 'break' as const, votes: [] });

  it('has its own status rather than falling through to no_vote', () => {
    // A pause records no outcome; treating it as a voting item left it flagged amber.
    expect(getAgendaItemStatus(breakItem() as never)).toBe('break');
  });

  it('is labelled as a break', () => {
    expect(getAgendaItemStatusMeta(breakItem() as never).label).toBe('Pertrauka');
  });
});

describe('withdrawn agenda items', () => {
  const withdrawnItem = () => ({ id: 'w1', type: 'withdrawn' as const, votes: [] });

  it('has its own status', () => {
    expect(getAgendaItemStatus(withdrawnItem() as never)).toBe('withdrawn');
  });
});

describe('vote value labels', () => {
  // The same words on the vote buttons, badges and the agenda list filters (VoteValue on the server).
  it('names each value the same way the list filters do', () => {
    for (const value of ['positive', 'negative', 'neutral'] as const) {
      expect(getDecisionLabel(value)).toBe(getFacetValueLabel('decision', value));
      expect(getStudentVoteLabel(value)).toBe(getFacetValueLabel('student_vote', value));
      expect(getStudentBenefitLabel(value)).toBe(getFacetValueLabel('student_benefit', value));
    }
  });
});
