import {
  emptyLocalizedText,
  generateQuestionCode,
  normalizeAnswerCodesForType,
} from './questionCodes';
import {
  cloneOptions,
  nextQuestionKey,
  nextSectionKey,
  parseNullableNumber,
} from './surveyQuestionFactory';
import { mapDestination, normalizeRuleValue } from './surveyTree';
import type {
  EditorQuestion,
  EditorSection,
  NodeTemplateLink,
  QuestionTypeOption,
  SurveyTemplateChoice,
  SurveyTemplateVersionPayload,
  SurveyTreeData,
  SurveyTreeQuestion,
  SurveyTreeSection,
} from './types';

function makeLink(versionId: string, key: string, name: string, number: number): NodeTemplateLink {
  return { version_id: versionId, key, name, number };
}

function hydrateTreeQuestion(
  source: SurveyTreeQuestion,
  localKey: string,
  qKeyMap: Map<string, string>,
  title: string,
  typeMap?: Record<string, QuestionTypeOption>,
  link: NodeTemplateLink | null = null,
): EditorQuestion {
  const info = typeMap?.[source.type];
  const options = source.options
    ? typeMap && !info?.hasScale
      ? normalizeAnswerCodesForType(source.options, source.type)
      : cloneOptions(source.options)
    : [];

  const rules =
    source.visible_if?.rules
      .map((rule) => ({
        questionKey: qKeyMap.get(rule.question) ?? '',
        row: rule.row ?? null,
        operator: rule.operator,
        value: normalizeRuleValue(rule.operator, rule.value),
      }))
      .filter((rule) => rule.questionKey !== '') ?? [];

  return {
    id: null,
    localKey,
    template: link,
    title,
    type: source.type,
    question: emptyLocalizedText(source.question),
    help: emptyLocalizedText(source.help),
    options,
    rows: cloneOptions(source.rows),
    has_other: Boolean(source.has_other),
    number_min: parseNullableNumber(source.number_min),
    number_max: parseNullableNumber(source.number_max),
    is_integer: Boolean(source.is_integer),
    is_required: Boolean(source.is_required),
    visible_if:
      source.visible_if && rules.length > 0 ? { match: source.visible_if.match, rules } : null,
  };
}

/** Converts an API version tree (SurveyTree::toArray format) into read-only EditorSection objects. */
export function fromTemplateTree(tree: SurveyTreeData): EditorSection[] {
  const secKeyMap = new Map(tree.sections.map((sec) => [sec.key, nextSectionKey()]));
  const qKeyMap = new Map(
    tree.sections.flatMap((sec) => sec.questions.map((q) => [q.key, nextQuestionKey()])),
  );

  return tree.sections.map((sec) => ({
    id: sec.key,
    localKey: secKeyMap.get(sec.key)!,
    title: emptyLocalizedText(sec.title),
    intro: emptyLocalizedText(sec.intro),
    next: mapDestination(
      sec.next.type,
      sec.next.type === 'section' ? sec.next.key : null,
      secKeyMap,
    ),
    decidesByKey: sec.decides_by ? (qKeyMap.get(sec.decides_by) ?? null) : null,
    branches: (sec.branches ?? []).map((branch) => ({
      code: branch.code,
      to: mapDestination(
        branch.to.type,
        branch.to.type === 'section' ? branch.to.key : null,
        secKeyMap,
      ),
    })),
    template: null,
    questions: sec.questions.map((q) =>
      hydrateTreeQuestion(q, qKeyMap.get(q.key)!, qKeyMap, q.title),
    ),
  }));
}

/** Builds a standalone question from a question template without its wrapper section. */
export function buildQuestionFromTemplate(
  choice: Pick<SurveyTemplateChoice, 'name'>,
  version: SurveyTemplateVersionPayload,
  existingCodes: readonly string[],
  typeMap: Record<string, QuestionTypeOption>,
): EditorQuestion | null {
  const source = version.tree.sections[0]?.questions[0];
  if (!source) {
    return null;
  }

  const localKey = nextQuestionKey();
  const title = generateQuestionCode(existingCodes, source.title);
  const link = makeLink(version.id, source.key, choice.name, version.number);

  return {
    ...hydrateTreeQuestion(source, localKey, new Map(), title, typeMap, link),
    visible_if: null,
  };
}

/** Builds linked sections from a section (or multi-section) template with new local keys, unique codes and remapped links. */
export function buildSectionsFromTemplate(
  choice: Pick<SurveyTemplateChoice, 'name'>,
  version: SurveyTemplateVersionPayload,
  existingCodes: readonly string[],
  typeMap: Record<string, QuestionTypeOption>,
): EditorSection[] {
  const sourceSections: SurveyTreeSection[] = version.tree.sections;
  if (sourceSections.length === 0) {
    return [];
  }

  const secKeyMap = new Map(sourceSections.map((sec) => [sec.key, nextSectionKey()]));
  const qKeyMap = new Map(
    sourceSections.flatMap((sec) => sec.questions.map((q) => [q.key, nextQuestionKey()])),
  );
  const usedCodes = [...existingCodes];

  return sourceSections.map((sec) => {
    const questions = sec.questions.map((q) => {
      const code = generateQuestionCode(usedCodes, q.title);
      usedCodes.push(code);
      const link = makeLink(version.id, q.key, choice.name, version.number);
      return hydrateTreeQuestion(q, qKeyMap.get(q.key)!, qKeyMap, code, typeMap, link);
    });

    return {
      id: null,
      localKey: secKeyMap.get(sec.key)!,
      title: emptyLocalizedText(sec.title),
      intro: emptyLocalizedText(sec.intro),
      next: mapDestination(
        sec.next.type,
        sec.next.type === 'section' ? sec.next.key : null,
        secKeyMap,
      ),
      decidesByKey: sec.decides_by ? (qKeyMap.get(sec.decides_by) ?? null) : null,
      branches: (sec.branches ?? []).map((branch) => ({
        code: branch.code,
        to: mapDestination(
          branch.to.type,
          branch.to.type === 'section' ? branch.to.key : null,
          secKeyMap,
        ),
      })),
      template: makeLink(version.id, sec.key, choice.name, version.number),
      questions,
    };
  });
}
