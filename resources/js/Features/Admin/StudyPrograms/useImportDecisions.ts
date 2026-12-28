import { computed, reactive } from 'vue';

import { choiceToLanguages } from '@/Utils/studyLanguages';

import type { CombinedProgram, ImportDecision, ImportItem, ImportPreview } from './types';

/** A split is a decision only once something is chosen for it. */
const isComplete = (decision?: ImportDecision): boolean =>
  decision !== undefined &&
  (decision.action !== 'split' || decision.state_codes.length + decision.degrees.length > 0);

/** What the reviewer changed from the defaults; everything else is applied as proposed. */
export function useImportDecisions(preview: ImportPreview) {
  const skipped = reactive(new Set<string>());
  const decisions = reactive<Record<string, ImportDecision>>({});
  const languages = reactive<Record<string, string>>({});

  const tenants = reactive<Record<string, string>>({});

  const needsTenant = (item: ImportItem): boolean =>
    item.programs.length === 0 && item.tenant === null;
  const isApplied = (item: ImportItem): boolean =>
    !skipped.has(item.key) && (!needsTenant(item) || Boolean(tenants[item.state_code]));

  const isSplit = (item: CombinedProgram): boolean => !skipped.has(item.key);

  const toggle = (item: { key: string }, apply: boolean): void => {
    if (apply) skipped.delete(item.key);
    else skipped.add(item.key);
  };

  const decide = (id: string, decision: ImportDecision | null): void => {
    if (decision) decisions[id] = decision;
    else delete decisions[id];
  };

  const setLanguage = (item: ImportItem, choice: string): void => {
    languages[item.state_code] = choice;
  };

  const setTenant = (item: ImportItem, id: string): void => {
    tenants[item.state_code] = id;
  };

  const undecidedCount = computed(
    () => preview.undecided.filter((program) => !isComplete(decisions[program.id])).length,
  );
  const appliedCount = computed(
    () =>
      [...preview.new, ...preview.changed, ...preview.linked, ...preview.deregistered].filter(
        isApplied,
      ).length +
      preview.combined.filter(isSplit).length +
      Object.values(decisions).filter(
        (decision) => decision.action !== 'leave' && isComplete(decision),
      ).length,
  );

  const payload = () => ({
    fingerprint: preview.fingerprint,
    skipped: [...skipped],
    decisions: Object.fromEntries(
      Object.entries(decisions).filter(([, decision]) => isComplete(decision)),
    ),
    languages: Object.fromEntries(
      Object.entries(languages)
        .filter(([, choice]) => choice !== '')
        .map(([code, choice]) => [code, choiceToLanguages(choice)]),
    ),
    tenants: Object.fromEntries(
      Object.entries(tenants)
        .filter(([, id]) => id !== '')
        .map(([code, id]) => [code, Number(id)]),
    ),
  });

  return {
    skipped,
    decisions,
    languages,
    tenants,
    needsTenant,
    isApplied,
    isSplit,
    toggle,
    setLanguage,
    setTenant,
    decide,
    undecidedCount,
    appliedCount,
    payload,
  };
}
