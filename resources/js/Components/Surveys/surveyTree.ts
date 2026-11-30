import { SurveyQuestionType } from '@/Types/enums';

import {
  emptyLocalizedText,
  generateAnswerCode,
  generateQuestionCode,
  generateRowCode,
  normalizeAnswerCodesForType,
} from './questionCodes';
import type {
  AnswerOption,
  EditorDestination,
  EditorQuestion,
  EditorSection,
  EditorVisibilityRule,
  LocalizedText,
  PayloadDestination,
  QuestionDraft,
  QuestionTypeOption,
  RuleValue,
  SerializedSurveyQuestion,
  SerializedSurveySection,
  ServerDestination,
  SurveyQuestion,
  SurveyScaleOptions,
  SurveySection,
  TemplateEdit,
} from './types';

export {
  cleanDependentsAfterTypeChange,
  cleanOptionDependents,
  cleanRowDependents,
  clearDeciderForQuestion,
  removeQuestionAndCleanDeps,
  removeSectionAndCleanDeps,
} from './surveyCleanup';

let sectionCounter = 0;
let questionCounter = 0;

export const nextSectionKey = (): string => `sec-${sectionCounter += 1}`;
export const nextQuestionKey = (): string => `q-${questionCounter += 1}`;

const CHOICE_TYPES = new Set<SurveyQuestionType>([
  SurveyQuestionType.SingleChoice,
  SurveyQuestionType.Dropdown,
  SurveyQuestionType.MultipleChoice,
]);

const SCALE_TYPES = new Set<SurveyQuestionType>([
  SurveyQuestionType.Likert,
  SurveyQuestionType.LikertMatrix,
]);

export interface SavedKeyLayout {
  sections: { localKey: string; questionKeys: string[] }[];
}

function cloneOptions(list: readonly AnswerOption[] | null | undefined): AnswerOption[] {
  return (list ?? []).map(item => ({ code: item.code ?? '', label: emptyLocalizedText(item.label) }));
}

function normalizeRuleValue(operator: EditorVisibilityRule['operator'], raw: string | number | string[] | null): RuleValue {
  if (operator === 'answered' || operator === 'not_answered') {
    return null;
  }
  if (operator === 'any_of') {
    return Array.isArray(raw) ? raw.map(String) : (raw === null || raw === '' ? [] : [String(raw)]);
  }
  if (Array.isArray(raw)) {
    return raw[0] !== undefined ? String(raw[0]) : '';
  }
  return raw === null || raw === undefined ? '' : String(raw);
}

function parseNullableNumber(value: number | string | null | undefined): number | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }
  const num = Number(value);
  return Number.isFinite(num) ? num : null;
}

function mapDestination(type: string, targetId: string | null | undefined, map: Map<string, string>): EditorDestination {
  if (type === 'section' && targetId) {
    const key = map.get(targetId);
    if (key) {
      return { type: 'section', sectionKey: key };
    }
  }
  return { type: type === 'end' ? 'end' : 'next', sectionKey: null };
}

export function serializeDestination(dest: EditorDestination): PayloadDestination {
  if (dest.type === 'section' && dest.sectionKey) {
    return { type: 'section', key: dest.sectionKey };
  }
  return { type: dest.type === 'end' ? 'end' : 'next' };
}

function hydrateQuestion(
  q: SurveyQuestion | SerializedSurveyQuestion,
  localKey: string,
  qKeyMap: Map<string, string>,
): EditorQuestion {
  return {
    id: q.id ?? null,
    localKey,
    survey_question_template_id: q.survey_question_template_id ?? null,
    title: q.title ?? '',
    type: q.type,
    question: emptyLocalizedText(q.question),
    help: emptyLocalizedText(q.help),
    options: cloneOptions(q.options),
    rows: cloneOptions(q.rows),
    has_other: Boolean(q.has_other),
    number_min: parseNullableNumber(q.number_min),
    number_max: parseNullableNumber(q.number_max),
    is_integer: Boolean(q.is_integer),
    is_required: Boolean(q.is_required),
    visible_if: q.visible_if
      ? {
          match: q.visible_if.match,
          rules: q.visible_if.rules
            .map((rule) => {
              const refId = 'question_id' in rule ? rule.question_id : rule.question;
              return {
                questionKey: qKeyMap.get(refId) ?? '',
                row: rule.row ?? null,
                operator: rule.operator,
                value: normalizeRuleValue(rule.operator, rule.value),
              };
            })
            .filter(rule => rule.questionKey !== ''),
        }
      : null,
  };
}

export function toEditorSections(serverSections: readonly SurveySection[]): EditorSection[] {
  const secMap = new Map(serverSections.map(sec => [sec.id, nextSectionKey()]));
  const qMap = new Map(serverSections.flatMap(sec => sec.questions.map(q => [q.id, nextQuestionKey()])));

  return serverSections.map(sec => ({
    id: sec.id,
    localKey: secMap.get(sec.id)!,
    title: emptyLocalizedText(sec.title),
    intro: emptyLocalizedText(sec.intro),
    next: mapDestination(sec.next.type, (sec.next as ServerDestination).section_id, secMap),
    decidesByKey: sec.decides_by_question_id ? (qMap.get(sec.decides_by_question_id) ?? null) : null,
    branches: (sec.branches ?? []).map(b => ({ code: b.code, to: mapDestination(b.to.type, b.to.section_id, secMap) })),
    questions: sec.questions.map(q => hydrateQuestion(q, qMap.get(q.id)!, qMap)),
  }));
}

export function fromSerializedSections(serialized: readonly SerializedSurveySection[]): EditorSection[] {
  const secMap = new Map(serialized.map(sec => [sec.key, nextSectionKey()]));
  const qMap = new Map(serialized.flatMap(sec => sec.questions.map(q => [q.key, nextQuestionKey()])));

  return serialized.map(sec => ({
    id: sec.id ?? null,
    localKey: secMap.get(sec.key)!,
    title: emptyLocalizedText(sec.title),
    intro: emptyLocalizedText(sec.intro),
    next: mapDestination(sec.next.type, sec.next.type === 'section' ? sec.next.key : null, secMap),
    decidesByKey: sec.decides_by ? (qMap.get(sec.decides_by) ?? null) : null,
    branches: (sec.branches ?? []).map(b => ({
      code: b.code,
      to: mapDestination(b.to.type, b.to.type === 'section' ? b.to.key : null, secMap),
    })),
    questions: sec.questions.map(q => hydrateQuestion(q, qMap.get(q.key)!, qMap)),
  }));
}

function questionBody(
  q: EditorQuestion,
  typeMap: Record<string, QuestionTypeOption>,
  questionByKey: Map<string, EditorQuestion>,
  mapQuestionRef: (key: string) => unknown,
) {
  const info = typeMap[q.type];
  const isNumber = info?.isNumber ?? q.type === SurveyQuestionType.Number;
  const rules = q.visible_if?.rules ?? [];

  return {
    survey_question_template_id: q.survey_question_template_id,
    title: q.title,
    type: q.type,
    question: { lt: q.question.lt, en: q.question.en },
    help: { lt: q.help.lt, en: q.help.en },
    options: info?.hasOptions ? cloneOptions(q.options) : null,
    rows: info?.hasRows ? cloneOptions(q.rows) : null,
    has_other: Boolean(info?.allowsOther && q.has_other),
    number_min: isNumber ? parseNullableNumber(q.number_min) : null,
    number_max: isNumber ? parseNullableNumber(q.number_max) : null,
    is_integer: Boolean(isNumber && q.is_integer),
    is_required: q.is_required,
    visible_if: q.visible_if && rules.length > 0
      ? {
          match: q.visible_if.match,
          rules: rules.map((rule) => {
            const source = questionByKey.get(rule.questionKey);
            const sourceHasRows = source ? Boolean(typeMap[source.type]?.hasRows) : false;
            return {
              question: mapQuestionRef(rule.questionKey),
              row: sourceHasRows ? (rule.row || null) : null,
              operator: rule.operator,
              value: normalizeRuleValue(rule.operator, rule.value),
            };
          }),
        }
      : null,
  };
}

export function serializeSections(
  sections: readonly EditorSection[],
  typeMap: Record<string, QuestionTypeOption>,
): SerializedSurveySection[] {
  const qByKey = new Map(sections.flatMap(sec => sec.questions.map(q => [q.localKey, q])));
  return sections.map(sec => ({
    id: sec.id,
    key: sec.localKey,
    title: { lt: sec.title.lt, en: sec.title.en },
    intro: { lt: sec.intro.lt, en: sec.intro.en },
    next: serializeDestination(sec.next),
    decides_by: sec.decidesByKey,
    branches: sec.branches.map(b => ({ code: b.code, to: serializeDestination(b.to) })),
    questions: sec.questions.map(q => ({
      id: q.id,
      key: q.localKey,
      ...(questionBody(q, typeMap, qByKey, key => key) as Omit<SerializedSurveyQuestion, 'id' | 'key'>),
    })),
  }));
}

export function positionalSnapshot(
  sections: readonly EditorSection[],
  typeMap: Record<string, QuestionTypeOption>,
): string {
  const secPos = new Map(sections.map((sec, si) => [sec.localKey, si]));
  const qPos = new Map(sections.flatMap((sec, si) => sec.questions.map((q, qi) => [q.localKey, [si, qi] as const])));
  const qByKey = new Map(sections.flatMap(sec => sec.questions.map(q => [q.localKey, q])));
  const destPos = (dest: EditorDestination) => ({
    type: dest.type,
    target: dest.type === 'section' && dest.sectionKey ? (secPos.get(dest.sectionKey) ?? null) : null,
  });

  return JSON.stringify(sections.map(sec => ({
    title: { lt: sec.title.lt, en: sec.title.en },
    intro: { lt: sec.intro.lt, en: sec.intro.en },
    next: destPos(sec.next),
    decides_by: sec.decidesByKey ? (qPos.get(sec.decidesByKey) ?? null) : null,
    branches: sec.branches.map(b => ({ code: b.code, to: destPos(b.to) })),
    questions: sec.questions.map(q => questionBody(q, typeMap, qByKey, key => qPos.get(key) ?? null)),
  })));
}

export function serverTreeSignature(serverSections: readonly SurveySection[]): string {
  return JSON.stringify(serverSections);
}

export function buildSavedKeyLayout(sections: readonly EditorSection[]): SavedKeyLayout {
  return {
    sections: sections.map(sec => ({ localKey: sec.localKey, questionKeys: sec.questions.map(q => q.localKey) })),
  };
}

/** Adopts server-assigned ids by position in the saved payload without discarding edits typed mid-save. */
export function adoptServerIds(
  currentSections: EditorSection[],
  savedLayout: SavedKeyLayout,
  serverSections: readonly SurveySection[],
): void {
  const secIdByKey = new Map<string, string>();
  const qIdByKey = new Map<string, string>();

  savedLayout.sections.forEach((savedSec, si) => {
    const serverSec = serverSections[si];
    if (!serverSec) {
      return;
    }
    secIdByKey.set(savedSec.localKey, serverSec.id);
    savedSec.questionKeys.forEach((qKey, qi) => {
      if (serverSec.questions[qi]) {
        qIdByKey.set(qKey, serverSec.questions[qi]!.id);
      }
    });
  });

  for (const sec of currentSections) {
    if (secIdByKey.has(sec.localKey)) {
      sec.id = secIdByKey.get(sec.localKey)!;
    }
    for (const q of sec.questions) {
      if (qIdByKey.has(q.localKey)) {
        q.id = qIdByKey.get(q.localKey)!;
      }
    }
  }
}

export function createDefaultSection(title: LocalizedText = { lt: 'Klausimai', en: 'Questions' }): EditorSection {
  return {
    id: null,
    localKey: nextSectionKey(),
    title: emptyLocalizedText(title),
    intro: emptyLocalizedText(),
    next: { type: 'next', sectionKey: null },
    decidesByKey: null,
    branches: [],
    questions: [],
  };
}

export function defaultScalePoints(scales?: SurveyScaleOptions): AnswerOption[] {
  const firstPreset = scales?.scales[0]?.points;
  return firstPreset && firstPreset.length >= 2
    ? cloneOptions(firstPreset)
    : ['1', '2', '3', '4', '5'].map(code => ({ code, label: emptyLocalizedText() }));
}

export function seedEmptyRows(): AnswerOption[] {
  const first = generateRowCode([]);
  return [{ code: first, label: emptyLocalizedText() }, { code: generateRowCode([first]), label: emptyLocalizedText() }];
}

export function seedEmptyOptions(type: SurveyQuestionType): AnswerOption[] {
  const first = generateAnswerCode([], type);
  return [{ code: first, label: emptyLocalizedText() }, { code: generateAnswerCode([first], type), label: emptyLocalizedText() }];
}

export function createEmptyQuestion(existingCodes: readonly string[], defaultType = SurveyQuestionType.ShortText): EditorQuestion {
  return {
    id: null,
    localKey: nextQuestionKey(),
    survey_question_template_id: null,
    title: generateQuestionCode(existingCodes),
    type: defaultType,
    question: emptyLocalizedText(),
    help: emptyLocalizedText(),
    options: [],
    rows: [],
    has_other: false,
    number_min: null,
    number_max: null,
    is_integer: false,
    is_required: false,
    visible_if: null,
  };
}

export function createQuestionFromTemplate(
  template: TemplateEdit,
  existingCodes: readonly string[],
  typeMap: Record<string, QuestionTypeOption>,
): EditorQuestion {
  const info = typeMap[template.type];
  const copiedOptions = template.options
    ? (info?.hasScale ? cloneOptions(template.options) : normalizeAnswerCodesForType(template.options, template.type))
    : [];
  return {
    ...createEmptyQuestion(existingCodes, template.type),
    survey_question_template_id: template.id,
    title: generateQuestionCode(existingCodes, template.title),
    question: emptyLocalizedText(template.question),
    help: emptyLocalizedText(template.help),
    options: copiedOptions,
    rows: cloneOptions(template.rows),
    has_other: Boolean(template.has_other),
    number_min: parseNullableNumber(template.number_min),
    number_max: parseNullableNumber(template.number_max),
    is_integer: Boolean(template.is_integer),
    is_required: Boolean(template.is_required),
  };
}

/** Whether a question of the new type still offers the answers it had. */
export function keepsAnswers(previousType: SurveyQuestionType, nextType: SurveyQuestionType): boolean {
  return previousType === nextType
    || (CHOICE_TYPES.has(previousType) && CHOICE_TYPES.has(nextType))
    || (SCALE_TYPES.has(previousType) && SCALE_TYPES.has(nextType));
}

/** Keeps compatible data across choice types or across Likert types; otherwise starts clean. */
export function convertQuestionType<T extends QuestionDraft>(
  draft: T,
  nextType: SurveyQuestionType,
  scales?: SurveyScaleOptions,
): void {
  const prevType = draft.type;
  if (prevType === nextType) {
    return;
  }
  draft.type = nextType;
  draft.number_min = null;
  draft.number_max = null;
  draft.is_integer = false;

  if (CHOICE_TYPES.has(nextType)) {
    draft.options = CHOICE_TYPES.has(prevType) && draft.options.length > 0
      ? normalizeAnswerCodesForType(draft.options, nextType)
      : seedEmptyOptions(nextType);
    draft.rows = [];
    if (!CHOICE_TYPES.has(prevType)) {
      draft.has_other = false;
    }
    return;
  }

  draft.has_other = false;
  if (SCALE_TYPES.has(nextType)) {
    draft.options = SCALE_TYPES.has(prevType) && draft.options.length >= 2
      ? cloneOptions(draft.options)
      : defaultScalePoints(scales);
    draft.rows = nextType === SurveyQuestionType.LikertMatrix
      ? (draft.rows.length > 0 ? cloneOptions(draft.rows) : seedEmptyRows())
      : [];
    return;
  }

  draft.options = [];
  draft.rows = [];
}

export function moveQuestionStep(
  sections: EditorSection[],
  si: number,
  qi: number,
  delta: -1 | 1,
): { sectionIndex: number; questionIndex: number } | null {
  const sec = sections[si];
  if (!sec || !sec.questions[qi]) {
    return null;
  }
  if (delta === -1) {
    if (qi > 0) {
      sec.questions.splice(qi - 1, 0, sec.questions.splice(qi, 1)[0]!);
      return { sectionIndex: si, questionIndex: qi - 1 };
    }
    if (si > 0) {
      const prev = sections[si - 1]!;
      prev.questions.push(sec.questions.splice(qi, 1)[0]!);
      return { sectionIndex: si - 1, questionIndex: prev.questions.length - 1 };
    }
    return null;
  }
  if (qi < sec.questions.length - 1) {
    sec.questions.splice(qi + 1, 0, sec.questions.splice(qi, 1)[0]!);
    return { sectionIndex: si, questionIndex: qi + 1 };
  }
  if (si < sections.length - 1) {
    sections[si + 1]!.questions.unshift(sec.questions.splice(qi, 1)[0]!);
    return { sectionIndex: si + 1, questionIndex: 0 };
  }
  return null;
}

export function moveSectionStep(sections: EditorSection[], si: number, delta: -1 | 1): number | null {
  const target = si + delta;
  if (target < 0 || target >= sections.length) {
    return null;
  }
  sections.splice(target, 0, sections.splice(si, 1)[0]!);
  return target;
}
