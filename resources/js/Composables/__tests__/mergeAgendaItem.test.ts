import { describe, expect, it } from 'vitest';

import { mergeAgendaItem } from '../mergeAgendaItem';
import { agendaItemFormData, createVote, type EditableVote } from '../useAgendaItemAutosave';

const vote = (id: string | null, overrides: Partial<EditableVote> = {}): EditableVote => ({ ...createVote(), id, order: 0, ...overrides });
const item = (votes: EditableVote[], overrides: Record<string, unknown> = {}) => agendaItemFormData({ type: 'voting', votes, ...overrides });

describe('mergeAgendaItem', () => {
  it('takes a colleague’s fields and keeps the ones edited here', () => {
    const { form, baseline } = mergeAgendaItem(
      item([], { description: { lt: 'Senas' }, student_position: { lt: '' } }),
      item([], { description: { lt: 'Senas' }, student_position: { lt: 'Rašau' } }),
      item([], { description: { lt: 'Kolegos' }, student_position: { lt: 'Kito' } }),
    );

    expect(form.description.lt).toBe('Kolegos');
    expect(form.student_position.lt).toBe('Rašau');
    expect(baseline.student_position.lt).toBe('Kito');
  });

  it('merges two people’s answers on one vote and keeps the open card', () => {
    const open = vote('a', { decision: 'positive' });
    const { form } = mergeAgendaItem(item([vote('a')]), { ...item([]), votes: [open] }, item([vote('a', { student_vote: 'negative' })]));

    expect(form.votes[0]).toBe(open);
    expect(open).toMatchObject({ decision: 'positive', student_vote: 'negative' });
  });

  it('adds a colleague’s vote, and respects removals on both sides', () => {
    const { form } = mergeAgendaItem(
      item([vote('mine-gone'), vote('theirs-gone'), vote('stays')]),
      item([vote('theirs-gone'), vote('stays')]),
      item([vote('mine-gone'), vote('stays'), vote('new')]),
    );

    expect(form.votes.map(({ id }) => id)).toEqual(['stays', 'new']);
  });

  it('keeps a vote being edited when a colleague removed it, as a new one', () => {
    const { form } = mergeAgendaItem(item([vote('a')]), item([vote('a', { decision: 'negative' })]), item([]));

    expect(form.votes).toEqual([expect.objectContaining({ id: null, decision: 'negative' })]);
  });

  it('keeps the untouched blank vote only until someone records one', () => {
    const blank = item([createVote()]);

    const untouched = mergeAgendaItem(blank, item([createVote()]), item([]));
    expect(untouched.form.votes).toHaveLength(1);
    expect(untouched.baseline.votes).toEqual(untouched.form.votes);

    expect(mergeAgendaItem(blank, item([createVote()]), item([vote('a')])).form.votes.map(({ id }) => id)).toEqual(['a']);
  });
});
