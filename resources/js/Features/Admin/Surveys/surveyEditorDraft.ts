import type { SurveyQuestionType } from '@/Types/enums';

import { clearStoredDraft, readStoredDraft } from './surveyDraftStorage';
import {
  cloneSurveySettings,
  createDefaultSection,
  createEmptyQuestion,
  emptySurveySettings,
} from './surveyQuestionFactory';
import {
  fromSerializedSections,
  positionalSnapshot,
  toEditorSections,
  type TemplateMetaMap,
} from './surveyTree';
import type {
  EditorSection,
  QuestionTypeOption,
  SurveyEditorKind,
  SurveySection,
  SurveyTreeSettings,
} from './types';

export function normalizeInitialSectionsForKind(
  serverSections: readonly SurveySection[],
  kind: SurveyEditorKind,
  defaultQuestionType: SurveyQuestionType,
): EditorSection[] {
  const hydrated = toEditorSections(serverSections);

  if (kind === 'template-section') {
    return hydrated.length > 0 ? [hydrated[0]!] : [createDefaultSection({ lt: '', en: '' })];
  }

  if (kind === 'template-question') {
    const wrapper = hydrated[0] ?? createDefaultSection({ lt: 'Klausimai', en: 'Questions' });
    if (wrapper.questions.length === 0) {
      wrapper.questions.push(createEmptyQuestion([], defaultQuestionType));
    }
    return [wrapper];
  }

  return hydrated;
}

export function normalizeInitialSettingsForKind(
  serverSettings: SurveyTreeSettings | null | undefined,
  kind: SurveyEditorKind,
): SurveyTreeSettings | null {
  if (kind !== 'template-survey') {
    return null;
  }
  return emptySurveySettings(serverSettings);
}

export function collectTemplateMeta(sections: readonly EditorSection[]): TemplateMetaMap {
  const meta: TemplateMetaMap = {};
  for (const sec of sections) {
    if (sec.template?.name) {
      meta[sec.template.version_id] = { name: sec.template.name, number: sec.template.number };
    }
    for (const q of sec.questions) {
      if (q.template?.name) {
        meta[q.template.version_id] = { name: q.template.name, number: q.template.number };
      }
    }
  }
  return meta;
}

export function editorSnapshot(
  sections: readonly EditorSection[],
  settings: SurveyTreeSettings | null,
  typeMap: Record<string, QuestionTypeOption>,
): string {
  const tree = positionalSnapshot(sections, typeMap);
  if (!settings) {
    return tree;
  }
  return JSON.stringify({
    tree,
    settings: {
      description: { lt: settings.description.lt, en: settings.description.en },
      welcome_text: { lt: settings.welcome_text.lt, en: settings.welcome_text.en },
      is_anonymous: Boolean(settings.is_anonymous),
    },
  });
}

export function serverStateSignature(
  serverSections: readonly SurveySection[],
  serverSettings: SurveyTreeSettings | null | undefined,
): string {
  // Without template names: renaming a template is no reason to drop someone's unsaved work.
  return JSON.stringify(
    { sections: serverSections, settings: serverSettings ?? null },
    (key, value) =>
      key === 'template' && value ? { version_id: value.version_id, key: value.key } : value,
  );
}

export function restoreEditorState(params: {
  editable: boolean;
  draftKey: string;
  initialSections: EditorSection[];
  initialSettings: SurveyTreeSettings | null;
  initialSavedSnapshot: string;
  initialServerSig: string;
  kind: SurveyEditorKind;
  typeMap: Record<string, QuestionTypeOption>;
}): { sections: EditorSection[]; settings: SurveyTreeSettings | null; restored: boolean } {
  const {
    editable,
    draftKey,
    initialSections,
    initialSettings,
    initialSavedSnapshot,
    initialServerSig,
    kind,
    typeMap,
  } = params;

  if (!editable) {
    return { sections: initialSections, settings: initialSettings, restored: false };
  }

  const stored = readStoredDraft(draftKey);
  if (!stored) {
    return { sections: initialSections, settings: initialSettings, restored: false };
  }

  if (stored.baseServerSignature !== initialServerSig) {
    clearStoredDraft(draftKey);
    return { sections: initialSections, settings: initialSettings, restored: false };
  }

  const restoredSections = fromSerializedSections(stored.sections, stored.templateMeta);
  const restoredSettings =
    kind === 'template-survey'
      ? emptySurveySettings(stored.settings ?? initialSettings)
      : cloneSurveySettings(initialSettings);

  if (editorSnapshot(restoredSections, restoredSettings, typeMap) !== initialSavedSnapshot) {
    return { sections: restoredSections, settings: restoredSettings, restored: true };
  }

  clearStoredDraft(draftKey);
  return { sections: initialSections, settings: initialSettings, restored: false };
}
