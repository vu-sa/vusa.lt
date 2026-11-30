import type { TemplateMetaMap } from './surveyTree';
import type { SerializedSurveySection, SurveyTreeSettings } from './types';

export interface StoredSurveyDraft {
  version: 3;
  baseServerSignature: string;
  sections: SerializedSurveySection[];
  settings?: SurveyTreeSettings | null;
  templateMeta?: TemplateMetaMap;
}

export function surveyDraftKey(draftKey: string): string {
  return `survey-editor-draft:v3:${draftKey}`;
}

export function readStoredDraft(draftKey: string): StoredSurveyDraft | null {
  try {
    const raw = window.sessionStorage.getItem(surveyDraftKey(draftKey));
    if (!raw) {
      return null;
    }

    const parsed = JSON.parse(raw) as Partial<StoredSurveyDraft> | null;
    if (
      !parsed
      || parsed.version !== 3
      || typeof parsed.baseServerSignature !== 'string'
      || !Array.isArray(parsed.sections)
    ) {
      return null;
    }

    return {
      version: 3,
      baseServerSignature: parsed.baseServerSignature,
      sections: parsed.sections as SerializedSurveySection[],
      settings: parsed.settings ?? null,
      templateMeta: parsed.templateMeta,
    };
  }
  catch {
    return null;
  }
}

export function writeStoredDraft(draftKey: string, draft: StoredSurveyDraft): void {
  try {
    window.sessionStorage.setItem(surveyDraftKey(draftKey), JSON.stringify(draft));
  }
  catch {
    // Storage may be unavailable or full; editing continues in memory.
  }
}

export function clearStoredDraft(draftKey: string): void {
  try {
    window.sessionStorage.removeItem(surveyDraftKey(draftKey));
  }
  catch {
    // Storage may be unavailable in restricted contexts.
  }
}
