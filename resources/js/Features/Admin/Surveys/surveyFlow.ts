import { SurveyQuestionType } from '@/Types/enums';

import { OTHER_ANSWER_CODE, OTHER_BOX_CODE } from './questionCodes';
import type {
  AnswerChoice,
  EditorDestination,
  EditorQuestion,
  EditorSection,
  EditorVisibilityRule,
  EditorVisibleIf,
  QuestionTypeOption,
  SurveyLocale,
  TreeProblems,
  VisibilityOperator,
} from './types';

export {
  canMoveQuestion,
  canMoveSection,
  dependentsOfOption,
  dependentsOfQuestion,
  dependentsOfRow,
  dependentsOfSection,
} from './surveyDependencies';

export type Translator = (key: string, params?: Record<string, string>) => string;

const NUMERIC_LABEL_TYPES = new Set<SurveyQuestionType>([
  SurveyQuestionType.Number,
  SurveyQuestionType.FivePoint,
]);

export function answerCodesForQuestion(
  question: Pick<EditorQuestion, 'type' | 'options' | 'has_other'>,
  typeMap: Record<string, QuestionTypeOption>,
): string[] {
  const info = typeMap[question.type];
  let codes: string[];

  if (question.type === SurveyQuestionType.YesNo) {
    codes = ['Y', 'N'];
  } else if (question.type === SurveyQuestionType.FivePoint) {
    codes = ['1', '2', '3', '4', '5'];
  } else if (info?.hasOptions) {
    codes = question.options.map((option) => option.code);
  } else {
    codes = [];
  }

  if (question.has_other && info?.allowsOther) {
    codes.push(
      question.type === SurveyQuestionType.MultipleChoice ? OTHER_BOX_CODE : OTHER_ANSWER_CODE,
    );
  }

  return codes;
}

export function answerChoicesForQuestion(
  question: Pick<EditorQuestion, 'type' | 'options' | 'has_other'>,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): AnswerChoice[] {
  const info = typeMap[question.type];
  let choices: AnswerChoice[];

  if (question.type === SurveyQuestionType.YesNo) {
    choices = [
      { code: 'Y', label: t('common.yes') },
      { code: 'N', label: t('common.no') },
    ];
  } else if (question.type === SurveyQuestionType.FivePoint) {
    choices = ['1', '2', '3', '4', '5'].map((code) => ({
      code,
      label: code,
      isNumericPoint: true,
    }));
  } else if (info?.hasOptions) {
    choices = question.options.map((option) => ({
      code: option.code,
      label: option.label[locale].trim() || option.label.lt.trim() || option.code,
      isNumericPoint: /^\d+$/.test(option.code),
    }));
  } else {
    choices = [];
  }

  if (question.has_other && info?.allowsOther) {
    choices.push({
      code:
        question.type === SurveyQuestionType.MultipleChoice ? OTHER_BOX_CODE : OTHER_ANSWER_CODE,
      label: t('analytics.kinds.other'),
    });
  }

  return choices;
}

export function operatorsForQuestion(
  question: Pick<EditorQuestion, 'type'>,
  typeMap: Record<string, QuestionTypeOption>,
): VisibilityOperator[] {
  return typeMap[question.type]?.operators ?? ['answered', 'not_answered'];
}

export function operatorLabel(
  operator: VisibilityOperator,
  questionType: SurveyQuestionType,
  t: Translator,
): string {
  if (NUMERIC_LABEL_TYPES.has(questionType)) {
    if (operator === 'is') {
      return t('surveys.flow.operators.eq');
    }
    if (operator === 'is_not') {
      return t('surveys.flow.operators.neq');
    }
  }
  return t(`surveys.flow.operators.${operator}`);
}

/** Mirrors App\Support\Surveys\SurveyFlow::reachableSections(). */
export function reachableSectionKeys(
  sections: readonly EditorSection[],
  typeMap: Record<string, QuestionTypeOption>,
): string[] {
  if (sections.length === 0) {
    return [];
  }

  const keys = sections.map((section) => section.localKey);
  const posByKey = new Map(keys.map((key, index) => [key, index]));
  const outgoing = new Map<string, (string | null)[]>();

  sections.forEach((section, position) => {
    const nextKey = keys[position + 1] ?? null;
    const resolveTarget = (dest: EditorDestination): string | null => {
      if (dest.type === 'end') {
        return null;
      }
      if (dest.type === 'section' && dest.sectionKey) {
        const targetPos = posByKey.get(dest.sectionKey);
        if (targetPos !== undefined && targetPos > position) {
          return dest.sectionKey;
        }
      }
      return nextKey;
    };

    const targets: (string | null)[] = [];
    const decider = section.decidesByKey
      ? (section.questions.find((question) => question.localKey === section.decidesByKey) ?? null)
      : null;
    const allCodes = decider ? answerCodesForQuestion(decider, typeMap) : [];
    const covered = new Set<string>();

    if (decider) {
      for (const branch of section.branches) {
        if (allCodes.includes(branch.code)) {
          covered.add(branch.code);
          targets.push(resolveTarget(branch.to));
        }
      }
    }

    if (!decider || covered.size === 0 || covered.size < allCodes.length) {
      targets.push(resolveTarget(section.next));
    }

    outgoing.set(section.localKey, targets);
  });

  const reachable = new Set<string>([keys[0]!]);
  for (const key of keys) {
    if (!reachable.has(key)) {
      continue;
    }
    for (const target of outgoing.get(key) ?? []) {
      if (target !== null) {
        reachable.add(target);
      }
    }
  }

  return keys.filter((key) => reachable.has(key));
}

/** Every answer of the deciding question has its own path, so the default one is never taken. */
export function coversEveryAnswer(
  section: EditorSection,
  typeMap: Record<string, QuestionTypeOption>,
): boolean {
  const decider = section.questions.find((question) => question.localKey === section.decidesByKey);
  const codes = decider ? answerCodesForQuestion(decider, typeMap) : [];
  return (
    codes.length > 0 &&
    codes.every((code) => section.branches.some((branch) => branch.code === code))
  );
}

export function treeProblems(
  sections: readonly EditorSection[],
  typeMap: Record<string, QuestionTypeOption>,
): TreeProblems {
  const reachable = new Set(reachableSectionKeys(sections, typeMap));
  const unreachableSectionKeys =
    sections.length > 1
      ? sections
          .filter((section) => !reachable.has(section.localKey))
          .map((section) => section.localKey)
      : [];
  const emptySectionKeys = sections
    .filter((section) => section.questions.length === 0)
    .map((section) => section.localKey);

  return { unreachableSectionKeys, emptySectionKeys };
}

export function sectionDisplayTitle(
  section: EditorSection,
  locale: SurveyLocale,
  t: Translator,
): string {
  return (
    section.title[locale].trim() || section.title.lt.trim() || t('surveys.editor.untitled_section')
  );
}

export function summarizeDestination(
  dest: EditorDestination,
  sections: readonly EditorSection[],
  locale: SurveyLocale,
  t: Translator,
): string {
  if (dest.type === 'end') {
    return t('surveys.flow.survey_end');
  }
  if (dest.type === 'section' && dest.sectionKey) {
    const index = sections.findIndex((section) => section.localKey === dest.sectionKey);
    if (index !== -1) {
      return `${index + 1}. ${sectionDisplayTitle(sections[index]!, locale, t)}`;
    }
  }
  return t('surveys.flow.next_section');
}

function shortQuote(text: string): string {
  const trimmed = text.trim();
  if (!trimmed) {
    return '';
  }
  const clipped = trimmed.length > 36 ? `${trimmed.slice(0, 35)}…` : trimmed;
  return ` „${clipped}“`;
}

export function findQuestionByKey(
  sections: readonly EditorSection[],
  questionKey: string,
): EditorQuestion | null {
  for (const section of sections) {
    const found = section.questions.find((question) => question.localKey === questionKey);
    if (found) {
      return found;
    }
  }
  return null;
}

export function summarizeRule(
  rule: EditorVisibilityRule,
  sections: readonly EditorSection[],
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): string {
  const source = findQuestionByKey(sections, rule.questionKey);
  if (!source) {
    return '?';
  }
  const text = source.question[locale].trim() || source.question.lt.trim();
  const rowLabel = rule.row
    ? source.rows.find((row) => row.code === rule.row)?.label[locale].trim() ||
      source.rows.find((row) => row.code === rule.row)?.label.lt.trim() ||
      rule.row
    : null;
  const head = `${source.title}${shortQuote(text)}${rowLabel ? ` (${rowLabel})` : ''}`;

  if (rule.operator === 'answered' || rule.operator === 'not_answered') {
    return `${head} – ${operatorLabel(rule.operator, source.type, t)}`;
  }

  const choices = answerChoicesForQuestion(source, locale, typeMap, t);
  const labelFor = (code: string) => choices.find((choice) => choice.code === code)?.label ?? code;
  const valueText = Array.isArray(rule.value)
    ? rule.value.map(labelFor).join(', ')
    : labelFor(String(rule.value ?? ''));

  if (rule.operator === 'is' && !NUMERIC_LABEL_TYPES.has(source.type)) {
    return `${head} – ${valueText}`;
  }
  return `${head} ${operatorLabel(rule.operator, source.type, t)} ${valueText}`;
}

export function summarizeVisibility(
  visibleIf: EditorVisibleIf | null,
  sections: readonly EditorSection[],
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): string | null {
  if (!visibleIf || visibleIf.rules.length === 0) {
    return null;
  }
  const joiner =
    visibleIf.match === 'any' ? t('surveys.flow.join_any') : t('surveys.flow.join_all');
  const summary = visibleIf.rules
    .map((rule) => summarizeRule(rule, sections, locale, typeMap, t))
    .join(joiner);
  return t('surveys.flow.shown_when', { summary });
}

export function isQuestionDecider(
  sections: readonly EditorSection[],
  questionKey: string,
): boolean {
  return sections.some((section) => section.decidesByKey === questionKey);
}

export interface EarlierQuestionGroup {
  sectionIndex: number;
  sectionKey: string;
  sectionLabel: string;
  questions: EditorQuestion[];
}

export function earlierQuestionsFor(
  sections: readonly EditorSection[],
  sectionIndex: number,
  questionIndex: number,
  locale: SurveyLocale,
  t: Translator,
): EarlierQuestionGroup[] {
  const groups: EarlierQuestionGroup[] = [];
  for (let si = 0; si <= sectionIndex; si += 1) {
    const section = sections[si];
    if (!section) {
      continue;
    }
    const questions =
      si < sectionIndex ? section.questions : section.questions.slice(0, questionIndex);
    if (questions.length > 0) {
      groups.push({
        sectionIndex: si,
        sectionKey: section.localKey,
        sectionLabel: `${si + 1}. ${sectionDisplayTitle(section, locale, t)}`,
        questions,
      });
    }
  }
  return groups;
}
