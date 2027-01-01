import { SurveyQuestionType } from '@/Types/enums';

import { emptyLocalizedText } from './questionCodes';
import {
  cloneOptions,
  nextQuestionKey,
  nextSectionKey,
  parseNullableNumber,
} from './surveyQuestionFactory';
import type {
  EditorDestination,
  EditorQuestion,
  EditorSection,
  EditorVisibilityRule,
  NodeTemplateLink,
  PayloadDestination,
  PayloadTemplateLink,
  QuestionTypeOption,
  RuleValue,
  SerializedSurveyQuestion,
  SerializedSurveySection,
  ServerDestination,
  SurveyQuestion,
  SurveySection,
} from './types';

export {
  cleanDependentsAfterTypeChange,
  cleanOptionDependents,
  cleanRowDependents,
  clearDeciderForQuestion,
  removeQuestionAndCleanDeps,
  removeSectionAndCleanDeps,
} from './surveyCleanup';

export {
  cloneOptions,
  cloneSurveySettings,
  convertQuestionType,
  createDefaultSection,
  createEmptyQuestion,
  defaultScalePoints,
  emptySurveySettings,
  keepsAnswers,
  nextQuestionKey,
  nextSectionKey,
  parseNullableNumber,
  seedEmptyOptions,
  seedEmptyRows,
} from './surveyQuestionFactory';

export interface SavedKeyLayout {
  sections: { localKey: string; questionKeys: string[] }[];
}

export type TemplateMetaMap = Record<string, { name: string; number: number }>;

export function serializeTemplateLink(
  link: NodeTemplateLink | PayloadTemplateLink | null | undefined,
): PayloadTemplateLink | null {
  if (!link) {
    return null;
  }
  return { version_id: link.version_id, key: link.key };
}

export function hydrateTemplateLink(
  raw: NodeTemplateLink | PayloadTemplateLink | null | undefined,
  meta?: TemplateMetaMap,
): NodeTemplateLink | null {
  if (!raw) {
    return null;
  }
  const known = meta?.[raw.version_id];
  const name = 'name' in raw && raw.name ? raw.name : (known?.name ?? '');
  const number = 'number' in raw && raw.number ? raw.number : (known?.number ?? 0);
  return {
    version_id: raw.version_id,
    key: raw.key,
    name,
    number,
  };
}

export function formatTemplateLink(
  link: NodeTemplateLink | null | undefined,
  t: (key: string, params?: Record<string, string>) => string,
): string | null {
  if (!link) {
    return null;
  }
  if (link.name && link.number > 0) {
    return t('surveys.editor.from_template_version', {
      name: link.name,
      number: String(link.number),
    });
  }
  return t('surveys.editor.from_template');
}

export function normalizeRuleValue(
  operator: EditorVisibilityRule['operator'],
  raw: string | number | string[] | null,
): RuleValue {
  if (operator === 'answered' || operator === 'not_answered') {
    return null;
  }
  if (operator === 'any_of') {
    return Array.isArray(raw) ? raw.map(String) : raw === null || raw === '' ? [] : [String(raw)];
  }
  if (Array.isArray(raw)) {
    return raw[0] !== undefined ? String(raw[0]) : '';
  }
  return raw === null || raw === undefined ? '' : String(raw);
}

export function mapDestination(
  type: string,
  targetId: string | null | undefined,
  map: Map<string, string>,
): EditorDestination {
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
  templateMeta?: TemplateMetaMap,
): EditorQuestion {
  return {
    id: q.id ?? null,
    localKey,
    template: hydrateTemplateLink(q.template, templateMeta),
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
            .filter((rule) => rule.questionKey !== ''),
        }
      : null,
  };
}

export function toEditorSections(serverSections: readonly SurveySection[]): EditorSection[] {
  const secMap = new Map(serverSections.map((sec) => [sec.id, nextSectionKey()]));
  const qMap = new Map(
    serverSections.flatMap((sec) => sec.questions.map((q) => [q.id, nextQuestionKey()])),
  );

  return serverSections.map((sec) => ({
    id: sec.id,
    localKey: secMap.get(sec.id)!,
    title: emptyLocalizedText(sec.title),
    intro: emptyLocalizedText(sec.intro),
    next: mapDestination(sec.next.type, (sec.next as ServerDestination).section_id, secMap),
    decidesByKey: sec.decides_by_question_id
      ? (qMap.get(sec.decides_by_question_id) ?? null)
      : null,
    branches: (sec.branches ?? []).map((b) => ({
      code: b.code,
      to: mapDestination(b.to.type, b.to.section_id, secMap),
    })),
    template: hydrateTemplateLink(sec.template),
    questions: sec.questions.map((q) => hydrateQuestion(q, qMap.get(q.id)!, qMap)),
  }));
}

export function fromSerializedSections(
  serialized: readonly SerializedSurveySection[],
  templateMeta?: TemplateMetaMap,
): EditorSection[] {
  const secMap = new Map(serialized.map((sec) => [sec.key, nextSectionKey()]));
  const qMap = new Map(
    serialized.flatMap((sec) => sec.questions.map((q) => [q.key, nextQuestionKey()])),
  );

  return serialized.map((sec) => ({
    id: sec.id ?? null,
    localKey: secMap.get(sec.key)!,
    title: emptyLocalizedText(sec.title),
    intro: emptyLocalizedText(sec.intro),
    next: mapDestination(sec.next.type, sec.next.type === 'section' ? sec.next.key : null, secMap),
    decidesByKey: sec.decides_by ? (qMap.get(sec.decides_by) ?? null) : null,
    branches: (sec.branches ?? []).map((b) => ({
      code: b.code,
      to: mapDestination(b.to.type, b.to.type === 'section' ? b.to.key : null, secMap),
    })),
    template: hydrateTemplateLink(sec.template, templateMeta),
    questions: sec.questions.map((q) => hydrateQuestion(q, qMap.get(q.key)!, qMap, templateMeta)),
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
    template: serializeTemplateLink(q.template),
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
    visible_if:
      q.visible_if && rules.length > 0
        ? {
            match: q.visible_if.match,
            rules: rules.map((rule) => {
              const source = questionByKey.get(rule.questionKey);
              const sourceHasRows = source ? Boolean(typeMap[source.type]?.hasRows) : false;
              return {
                question: mapQuestionRef(rule.questionKey),
                row: sourceHasRows ? rule.row || null : null,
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
  const qByKey = new Map(sections.flatMap((sec) => sec.questions.map((q) => [q.localKey, q])));
  return sections.map((sec) => ({
    id: sec.id,
    key: sec.localKey,
    title: { lt: sec.title.lt, en: sec.title.en },
    intro: { lt: sec.intro.lt, en: sec.intro.en },
    next: serializeDestination(sec.next),
    decides_by: sec.decidesByKey,
    branches: sec.branches.map((b) => ({ code: b.code, to: serializeDestination(b.to) })),
    template: serializeTemplateLink(sec.template),
    questions: sec.questions.map((q) => ({
      id: q.id,
      key: q.localKey,
      ...(questionBody(q, typeMap, qByKey, (key) => key) as Omit<
        SerializedSurveyQuestion,
        'id' | 'key'
      >),
    })),
  }));
}

export function positionalSnapshot(
  sections: readonly EditorSection[],
  typeMap: Record<string, QuestionTypeOption>,
): string {
  const secPos = new Map(sections.map((sec, si) => [sec.localKey, si]));
  const qPos = new Map(
    sections.flatMap((sec, si) => sec.questions.map((q, qi) => [q.localKey, [si, qi] as const])),
  );
  const qByKey = new Map(sections.flatMap((sec) => sec.questions.map((q) => [q.localKey, q])));
  const destPos = (dest: EditorDestination) => ({
    type: dest.type,
    target:
      dest.type === 'section' && dest.sectionKey ? (secPos.get(dest.sectionKey) ?? null) : null,
  });

  return JSON.stringify(
    sections.map((sec) => ({
      title: { lt: sec.title.lt, en: sec.title.en },
      intro: { lt: sec.intro.lt, en: sec.intro.en },
      next: destPos(sec.next),
      decides_by: sec.decidesByKey ? (qPos.get(sec.decidesByKey) ?? null) : null,
      branches: sec.branches.map((b) => ({ code: b.code, to: destPos(b.to) })),
      template: serializeTemplateLink(sec.template),
      questions: sec.questions.map((q) =>
        questionBody(q, typeMap, qByKey, (key) => qPos.get(key) ?? null),
      ),
    })),
  );
}

export function serverTreeSignature(serverSections: readonly SurveySection[]): string {
  return JSON.stringify(serverSections);
}

export function buildSavedKeyLayout(sections: readonly EditorSection[]): SavedKeyLayout {
  return {
    sections: sections.map((sec) => ({
      localKey: sec.localKey,
      questionKeys: sec.questions.map((q) => q.localKey),
    })),
  };
}

/** Adopts server-assigned ids by position in the saved payload without discarding edits typed mid-save. */
export function adoptServerIds(
  currentSections: EditorSection[],
  savedLayout: SavedKeyLayout,
  serverSections: readonly SurveySection[],
): void {
  const secByKey = new Map<string, SurveySection>();
  const qByKey = new Map<string, SurveyQuestion>();

  savedLayout.sections.forEach((savedSec, si) => {
    const serverSec = serverSections[si];
    if (!serverSec) {
      return;
    }
    secByKey.set(savedSec.localKey, serverSec);
    savedSec.questionKeys.forEach((qKey, qi) => {
      if (serverSec.questions[qi]) {
        qByKey.set(qKey, serverSec.questions[qi]!);
      }
    });
  });

  for (const sec of currentSections) {
    const serverSec = secByKey.get(sec.localKey);
    if (serverSec) {
      sec.id = serverSec.id;
      if (serverSec.template) {
        sec.template = hydrateTemplateLink(serverSec.template);
      }
    }
    for (const q of sec.questions) {
      const serverQ = qByKey.get(q.localKey);
      if (serverQ) {
        q.id = serverQ.id;
        if (serverQ.template) {
          q.template = hydrateTemplateLink(serverQ.template);
        }
      }
    }
  }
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

export function moveSectionStep(
  sections: EditorSection[],
  si: number,
  delta: -1 | 1,
): number | null {
  const target = si + delta;
  if (target < 0 || target >= sections.length) {
    return null;
  }
  sections.splice(target, 0, sections.splice(si, 1)[0]!);
  return target;
}
