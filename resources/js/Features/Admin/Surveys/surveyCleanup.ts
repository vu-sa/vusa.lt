import { SurveyQuestionType } from '@/Types/enums';

import {
  answerCodesForQuestion,
  findQuestionByKey,
  operatorsForQuestion,
  summarizeRule,
  type Translator,
} from './surveyFlow';
import { convertQuestionType, keepsAnswers } from './surveyTree';
import type {
  DependencyNotice,
  EditorQuestion,
  EditorSection,
  EditorVisibilityRule,
  QuestionTypeOption,
  SurveyLocale,
  SurveyScaleOptions,
} from './types';

function filterQuestionRules(
  question: EditorQuestion,
  keep: (rule: EditorVisibilityRule) => boolean,
): void {
  if (!question.visible_if) {
    return;
  }
  const remaining = question.visible_if.rules.filter(keep);
  question.visible_if =
    remaining.length > 0 ? { match: question.visible_if.match, rules: remaining } : null;
}

export function clearDeciderForQuestion(sections: EditorSection[], questionKey: string): void {
  for (const section of sections) {
    if (section.decidesByKey === questionKey) {
      section.decidesByKey = null;
      section.branches = [];
    }
  }
}

export function removeQuestionAndCleanDeps(
  sections: EditorSection[],
  sectionIndex: number,
  questionIndex: number,
): EditorQuestion | null {
  const section = sections[sectionIndex];
  if (!section) {
    return null;
  }
  const [removed] = section.questions.splice(questionIndex, 1);
  if (!removed) {
    return null;
  }

  clearDeciderForQuestion(sections, removed.localKey);
  for (const sec of sections) {
    for (const question of sec.questions) {
      filterQuestionRules(question, (rule) => rule.questionKey !== removed.localKey);
    }
  }

  return removed;
}

export function removeSectionAndCleanDeps(
  sections: EditorSection[],
  sectionIndex: number,
): EditorSection | null {
  const [removed] = sections.splice(sectionIndex, 1);
  if (!removed) {
    return null;
  }

  const removedQuestionKeys = new Set(removed.questions.map((question) => question.localKey));

  for (const section of sections) {
    if (section.next.type === 'section' && section.next.sectionKey === removed.localKey) {
      section.next = { type: 'next', sectionKey: null };
    }
    section.branches = section.branches.filter(
      (branch) => !(branch.to.type === 'section' && branch.to.sectionKey === removed.localKey),
    );
    for (const question of section.questions) {
      filterQuestionRules(question, (rule) => !removedQuestionKeys.has(rule.questionKey));
    }
  }

  return removed;
}

export function cleanOptionDependents(
  sections: EditorSection[],
  questionKey: string,
  optionCode: string,
): void {
  for (const section of sections) {
    if (section.decidesByKey === questionKey) {
      section.branches = section.branches.filter((branch) => branch.code !== optionCode);
    }
    for (const question of section.questions) {
      if (!question.visible_if) {
        continue;
      }
      const nextRules: EditorVisibilityRule[] = [];
      for (const rule of question.visible_if.rules) {
        if (rule.questionKey !== questionKey) {
          nextRules.push(rule);
          continue;
        }
        if (Array.isArray(rule.value)) {
          const kept = rule.value.filter((code) => code !== optionCode);
          if (kept.length > 0) {
            nextRules.push({ ...rule, value: kept });
          }
          continue;
        }
        if (rule.value !== optionCode) {
          nextRules.push(rule);
        }
      }
      question.visible_if =
        nextRules.length > 0 ? { match: question.visible_if.match, rules: nextRules } : null;
    }
  }
}

export function cleanRowDependents(
  sections: EditorSection[],
  questionKey: string,
  rowCode: string,
): void {
  for (const section of sections) {
    for (const question of section.questions) {
      filterQuestionRules(
        question,
        (rule) => !(rule.questionKey === questionKey && rule.row === rowCode),
      );
    }
  }
}

export function ruleValidForQuestion(
  rule: EditorVisibilityRule,
  source: Pick<EditorQuestion, 'type' | 'options' | 'rows' | 'has_other'>,
  typeMap: Record<string, QuestionTypeOption>,
): boolean {
  const info = typeMap[source.type];
  if (!operatorsForQuestion(source, typeMap).includes(rule.operator)) {
    return false;
  }
  if (info?.hasRows) {
    if (!rule.row || !source.rows.some((row) => row.code === rule.row)) {
      return false;
    }
  } else if (rule.row !== null) {
    return false;
  }

  if (rule.operator === 'answered' || rule.operator === 'not_answered') {
    return true;
  }
  if (source.type === SurveyQuestionType.Number) {
    return (
      typeof rule.value === 'string' &&
      rule.value.trim() !== '' &&
      Number.isFinite(Number(rule.value))
    );
  }

  const allCodes = answerCodesForQuestion(source, typeMap);
  const validCodes =
    rule.operator === 'gte' || rule.operator === 'lte'
      ? allCodes.filter((code) => /^\d+$/.test(code))
      : allCodes;

  if (rule.operator === 'any_of') {
    return (
      Array.isArray(rule.value) &&
      rule.value.length > 0 &&
      rule.value.every((code) => validCodes.includes(code))
    );
  }
  return typeof rule.value === 'string' && validCodes.includes(rule.value);
}

function checksPresenceOnly(rule: EditorVisibilityRule): boolean {
  return rule.operator === 'answered' || rule.operator === 'not_answered';
}

export function dependentsOfTypeChange(
  sections: readonly EditorSection[],
  questionKey: string,
  nextType: SurveyQuestionType,
  scales: SurveyScaleOptions | undefined,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): DependencyNotice[] {
  const source = findQuestionByKey(sections, questionKey);
  if (!source || source.type === nextType) {
    return [];
  }

  const simulated: EditorQuestion = {
    ...source,
    options: source.options.map((o) => ({ code: o.code, label: { ...o.label } })),
    rows: source.rows.map((r) => ({ code: r.code, label: { ...r.label } })),
  };
  convertQuestionType(simulated, nextType, scales);

  const kept = keepsAnswers(source.type, nextType);
  const nextCodes = answerCodesForQuestion(simulated, typeMap);
  const nextCanDecide = Boolean(typeMap[nextType]?.canDecide);
  const notices: DependencyNotice[] = [];

  sections.forEach((section, si) => {
    if (section.decidesByKey === questionKey) {
      const breaksBranch =
        !nextCanDecide ||
        (!kept && section.branches.length > 0) ||
        section.branches.some((branch) => !nextCodes.includes(branch.code));
      if (breaksBranch) {
        notices.push({
          kind: 'branch',
          label: t('surveys.flow.dep_section_decider', {
            section: String(si + 1),
            code: source.title,
          }),
        });
      }
    }
    for (const question of section.questions) {
      for (const rule of question.visible_if?.rules ?? []) {
        if (
          rule.questionKey === questionKey &&
          ((!kept && !checksPresenceOnly(rule)) || !ruleValidForQuestion(rule, simulated, typeMap))
        ) {
          notices.push({
            kind: 'rule',
            label: t('surveys.flow.dep_question_rule', {
              code: question.title,
              rule: summarizeRule(rule, sections, locale, typeMap, t),
            }),
          });
        }
      }
    }
  });

  return notices;
}

export function cleanDependentsAfterTypeChange(
  sections: EditorSection[],
  questionKey: string,
  previousType: SurveyQuestionType,
  typeMap: Record<string, QuestionTypeOption>,
): void {
  const updated = findQuestionByKey(sections, questionKey);
  if (!updated) {
    return;
  }

  const kept = keepsAnswers(previousType, updated.type);
  const nextCodes = kept ? answerCodesForQuestion(updated, typeMap) : [];
  const nextCanDecide = Boolean(typeMap[updated.type]?.canDecide);

  for (const section of sections) {
    if (section.decidesByKey === questionKey) {
      if (!nextCanDecide) {
        section.decidesByKey = null;
        section.branches = [];
      } else {
        section.branches = section.branches.filter((branch) => nextCodes.includes(branch.code));
      }
    }
    for (const question of section.questions) {
      filterQuestionRules(
        question,
        (rule) =>
          rule.questionKey !== questionKey ||
          ((kept || checksPresenceOnly(rule)) && ruleValidForQuestion(rule, updated, typeMap)),
      );
    }
  }
}

export function remapAnswerCodes(
  sections: EditorSection[],
  questionKey: string,
  codes: ReadonlyMap<string, string>,
): void {
  const remap = (code: string): string => codes.get(code) ?? code;

  for (const section of sections) {
    if (section.decidesByKey === questionKey) {
      for (const branch of section.branches) {
        branch.code = remap(branch.code);
      }
    }
    for (const rule of section.questions.flatMap((question) => question.visible_if?.rules ?? [])) {
      if (rule.questionKey === questionKey && rule.value !== null) {
        rule.value = Array.isArray(rule.value) ? rule.value.map(remap) : remap(String(rule.value));
      }
    }
  }
}

/** Drops whatever names a particular answer of the question; "answered" rules stay. */
export function cleanAnswerDependents(sections: EditorSection[], questionKey: string): void {
  for (const section of sections) {
    if (section.decidesByKey === questionKey) {
      section.branches = [];
    }
    for (const question of section.questions) {
      filterQuestionRules(
        question,
        (rule) => rule.questionKey !== questionKey || checksPresenceOnly(rule),
      );
    }
  }
}

export interface QuestionCodes {
  options: string[];
  rows: string[];
}

export function codesByQuestion(sections: readonly EditorSection[]): Map<string, QuestionCodes> {
  return new Map(
    sections.flatMap((section) =>
      section.questions.map(
        (question) =>
          [
            question.localKey,
            {
              options: question.options.map((option) => option.code),
              rows: question.rows.map((row) => row.code),
            },
          ] as const,
      ),
    ),
  );
}

/** Null unless exactly one code was retyped to one that is not taken. */
function renamedCode(
  before: readonly string[],
  after: readonly string[],
): { from: string; to: string } | null {
  if (before.length !== after.length) {
    return null;
  }
  const changed = before.flatMap((code, index) =>
    code === after[index] ? [] : [{ from: code, to: after[index]! }],
  );
  const [only] = changed;
  return changed.length === 1 && only && !before.includes(only.to) && !after.includes(only.from)
    ? only
    : null;
}

/** Rules and branches name answers by code, so they follow a code its author retypes. */
export function followRenamedCodes(
  sections: EditorSection[],
  before: ReadonlyMap<string, QuestionCodes>,
  after: ReadonlyMap<string, QuestionCodes>,
): void {
  for (const [questionKey, codes] of after) {
    const previous = before.get(questionKey);
    const option = previous ? renamedCode(previous.options, codes.options) : null;
    const row = previous ? renamedCode(previous.rows, codes.rows) : null;
    if (!option && !row) {
      continue;
    }
    if (option) {
      remapAnswerCodes(sections, questionKey, new Map([[option.from, option.to]]));
    }
    if (row) {
      const rules = sections.flatMap((section) =>
        section.questions.flatMap((question) => question.visible_if?.rules ?? []),
      );
      for (const rule of rules.filter(
        (item) => item.questionKey === questionKey && item.row === row.from,
      )) {
        rule.row = row.to;
      }
    }
  }
}
