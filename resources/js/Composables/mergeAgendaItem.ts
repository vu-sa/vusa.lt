import type { AgendaItemFormData, EditableVote } from './useAgendaItemAutosave';

export const sameValue = (a: unknown, b: unknown): boolean =>
  JSON.stringify(a ?? null) === JSON.stringify(b ?? null);

/** A text with its translations, where each language is written on its own. */
export const isTranslated = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value) && 'lt' in value;

/** Fields of `current` nobody touched since `base` take the server's value. */
function mergeFields<T extends object>(base: T, current: T, server: T): T {
  const merged = { ...current };
  (Object.keys(server) as Array<keyof T>).forEach((key) => {
    const [before, now, saved] = [base[key], current[key], server[key]];
    if (sameValue(now, before)) {
      merged[key] = saved;
    } else if (isTranslated(before) && isTranslated(now) && isTranslated(saved)) {
      merged[key] = mergeFields(before, now, saved);
    }
  });

  return merged;
}

type TemplateFields = Pick<AgendaItemFormData, 'template' | 'template_data'>;

/** Position fields are written on the page, often by two people at once, so each one merges on its own. */
function mergeTemplateData(
  base: TemplateFields,
  current: TemplateFields,
  server: TemplateFields,
): AgendaItemFormData['template_data'] {
  if (current.template !== server.template) {
    // Converted here and not saved yet, or by a colleague: the fields belong to one template.
    return sameValue(current.template, base.template)
      ? server.template_data
      : current.template_data;
  }
  if (!current.template_data || !server.template_data) {
    return sameValue(current.template_data, base.template_data)
      ? server.template_data
      : current.template_data;
  }

  const before = base.template_data ?? {};
  const merged = mergeFields(before, current.template_data, server.template_data);
  // The server's keys, so a field opened and left empty does not count as an unsaved change.
  const written = Object.keys(merged).filter(
    (key) => !(key in server.template_data!) && merged[key] && !sameValue(merged[key], before[key]),
  );

  return Object.fromEntries(
    [...Object.keys(server.template_data), ...written].map((key) => [key, merged[key] ?? null]),
  );
}

function mergeVotes(
  base: EditableVote[],
  current: EditableVote[],
  server: EditableVote[],
): EditableVote[] {
  const inBase = new Map(base.filter((vote) => vote.id).map((vote) => [vote.id, vote]));
  const onServer = new Map(server.map((vote) => [vote.id, vote]));
  const currentIds = new Set(current.map((vote) => vote.id));

  const kept = current.flatMap((vote): EditableVote[] => {
    if (!vote.id) {
      // The blank vote a new item opens with gives way to a colleague's recorded one.
      return server.length > 0 && base.some((other) => sameValue(other, vote)) ? [] : [vote];
    }
    const before = inBase.get(vote.id);
    const now = onServer.get(vote.id);
    if (now) {
      // The same object, so the open card keeps its place on screen.
      return [Object.assign(vote, mergeFields(before ?? vote, vote, now))];
    }

    // Removed by a colleague: gone unless it was being edited here, then it is saved as a new one.
    return before && sameValue(before, vote) ? [] : [Object.assign(vote, { id: null })];
  });
  const added = server.filter((vote) => !inBase.has(vote.id) && !currentIds.has(vote.id));
  const votes = [...kept, ...added.map((vote) => ({ ...vote }))];

  if (
    !sameValue(
      base.map((vote) => vote.id),
      current.map((vote) => vote.id),
    )
  ) {
    return votes;
  }
  const position = new Map(server.map((vote, index) => [vote.id, index]));

  return votes.sort(
    (a, b) => (position.get(a.id) ?? votes.length) - (position.get(b.id) ?? votes.length),
  );
}

/**
 * Brings a colleague's saved changes into the open form without losing what is being edited here.
 * `baseline` is what counts as saved from now on.
 */
export function mergeAgendaItem(
  base: AgendaItemFormData,
  current: AgendaItemFormData,
  server: AgendaItemFormData,
): { form: AgendaItemFormData; baseline: AgendaItemFormData } {
  const onlyBlankVotes = server.votes.length === 0 && base.votes.every((vote) => !vote.id);
  const { votes: baseVotes = [], ...baseFields } = base;
  const { votes: currentVotes = [], ...currentFields } = current;
  const { votes: serverVotes, ...serverFields } = server;

  return {
    form: {
      ...mergeFields(baseFields, currentFields, serverFields),
      template_data: mergeTemplateData(base, current, server),
      votes: mergeVotes(baseVotes, currentVotes, serverVotes),
    },
    baseline: { ...server, votes: onlyBlankVotes ? baseVotes : serverVotes },
  };
}
