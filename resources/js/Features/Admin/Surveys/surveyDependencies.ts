import { findQuestionByKey, summarizeRule, type Translator } from './surveyFlow';
import type {
  DependencyNotice,
  EditorSection,
  MoveCheck,
  QuestionTypeOption,
  SurveyLocale,
} from './types';

export function dependentsOfQuestion(
  sections: readonly EditorSection[],
  questionKey: string,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): DependencyNotice[] {
  const notices: DependencyNotice[] = [];
  const source = findQuestionByKey(sections, questionKey);

  sections.forEach((section, si) => {
    if (section.decidesByKey === questionKey) {
      notices.push({
        kind: 'branch',
        label: t('surveys.flow.dep_section_decider', {
          section: String(si + 1),
          code: source?.title ?? '',
        }),
      });
    }
    for (const question of section.questions) {
      if (question.localKey === questionKey || !question.visible_if) {
        continue;
      }
      for (const rule of question.visible_if.rules) {
        if (rule.questionKey === questionKey) {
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

export function dependentsOfOption(
  sections: readonly EditorSection[],
  questionKey: string,
  optionCode: string,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): DependencyNotice[] {
  const notices: DependencyNotice[] = [];
  const source = findQuestionByKey(sections, questionKey);

  sections.forEach((section, si) => {
    if (
      section.decidesByKey === questionKey &&
      section.branches.some((branch) => branch.code === optionCode)
    ) {
      notices.push({
        kind: 'branch',
        label: t('surveys.flow.dep_section_decider', {
          section: String(si + 1),
          code: source?.title ?? '',
        }),
      });
    }
    for (const question of section.questions) {
      for (const rule of question.visible_if?.rules ?? []) {
        if (rule.questionKey !== questionKey) {
          continue;
        }
        const matches = Array.isArray(rule.value)
          ? rule.value.includes(optionCode)
          : rule.value === optionCode;
        if (matches) {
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

export function dependentsOfRow(
  sections: readonly EditorSection[],
  questionKey: string,
  rowCode: string,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): DependencyNotice[] {
  const notices: DependencyNotice[] = [];
  for (const section of sections) {
    for (const question of section.questions) {
      for (const rule of question.visible_if?.rules ?? []) {
        if (rule.questionKey === questionKey && rule.row === rowCode) {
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
  }
  return notices;
}

export function dependentsOfSection(
  sections: readonly EditorSection[],
  sectionKey: string,
  locale: SurveyLocale,
  typeMap: Record<string, QuestionTypeOption>,
  t: Translator,
): DependencyNotice[] {
  const notices: DependencyNotice[] = [];
  const targetSection = sections.find((section) => section.localKey === sectionKey);
  const ownedKeys = new Set(targetSection?.questions.map((question) => question.localKey) ?? []);

  sections.forEach((section, si) => {
    if (section.localKey === sectionKey) {
      return;
    }
    const routesHere =
      (section.next.type === 'section' && section.next.sectionKey === sectionKey) ||
      section.branches.some(
        (branch) => branch.to.type === 'section' && branch.to.sectionKey === sectionKey,
      );
    if (routesHere) {
      notices.push({
        kind: 'destination',
        label: t('surveys.flow.dep_section_destination', { section: String(si + 1) }),
      });
    }
    for (const question of section.questions) {
      for (const rule of question.visible_if?.rules ?? []) {
        if (ownedKeys.has(rule.questionKey)) {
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

export function canMoveQuestion(
  sections: readonly EditorSection[],
  sectionIndex: number,
  questionIndex: number,
  delta: -1 | 1,
  t: Translator,
): MoveCheck {
  const section = sections[sectionIndex];
  const question = section?.questions[questionIndex];
  if (!section || !question) {
    return { allowed: false, reason: null };
  }

  if (delta === -1) {
    if (questionIndex === 0 && sectionIndex === 0) {
      return { allowed: false, reason: null };
    }
    if (questionIndex > 0) {
      const prev = section.questions[questionIndex - 1]!;
      if (question.visible_if?.rules.some((rule) => rule.questionKey === prev.localKey)) {
        return {
          allowed: false,
          reason: t('surveys.flow.blocked_by_earlier', { code: prev.title }),
        };
      }
    } else if (section.decidesByKey === question.localKey) {
      return {
        allowed: false,
        reason: t('surveys.flow.blocked_by_decider', { section: String(sectionIndex + 1) }),
      };
    }
    return { allowed: true, reason: null };
  }

  const isLastInSection = questionIndex === section.questions.length - 1;
  if (isLastInSection && sectionIndex === sections.length - 1) {
    return { allowed: false, reason: null };
  }
  if (!isLastInSection) {
    const next = section.questions[questionIndex + 1]!;
    if (next.visible_if?.rules.some((rule) => rule.questionKey === question.localKey)) {
      return { allowed: false, reason: t('surveys.flow.blocked_by_later', { code: next.title }) };
    }
  } else if (section.decidesByKey === question.localKey) {
    return {
      allowed: false,
      reason: t('surveys.flow.blocked_by_decider', { section: String(sectionIndex + 1) }),
    };
  }
  return { allowed: true, reason: null };
}

export function canMoveSection(
  sections: readonly EditorSection[],
  sectionIndex: number,
  delta: -1 | 1,
  t: Translator,
): MoveCheck {
  const target = sectionIndex + delta;
  if (target < 0 || target >= sections.length) {
    return { allowed: false, reason: null };
  }

  const earlierIndex = Math.min(sectionIndex, target);
  const laterIndex = Math.max(sectionIndex, target);
  const earlier = sections[earlierIndex]!;
  const later = sections[laterIndex]!;

  const routesToLater =
    (earlier.next.type === 'section' && earlier.next.sectionKey === later.localKey) ||
    earlier.branches.some(
      (branch) => branch.to.type === 'section' && branch.to.sectionKey === later.localKey,
    );
  if (routesToLater) {
    return {
      allowed: false,
      reason: t('surveys.flow.blocked_section_route', {
        from: String(earlierIndex + 1),
        to: String(laterIndex + 1),
      }),
    };
  }

  const earlierQuestionKeys = new Set(earlier.questions.map((question) => question.localKey));
  const hasCrossRule = later.questions.some((question) =>
    question.visible_if?.rules.some((rule) => earlierQuestionKeys.has(rule.questionKey)),
  );
  if (hasCrossRule) {
    return {
      allowed: false,
      reason: t('surveys.flow.blocked_section_rule', {
        from: String(earlierIndex + 1),
        to: String(laterIndex + 1),
      }),
    };
  }

  return { allowed: true, reason: null };
}
