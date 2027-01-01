import type { SurveyQuestionType, SurveyStatus } from '@/Types/enums';

import type {
  AnswerOption,
  LocalizedText,
  PayloadBranch,
  PayloadDestination,
  PayloadVisibleIf,
  TrashAbilities,
} from './types';

export type SurveyTemplateKind = 'question' | 'section' | 'survey';

export const SURVEY_TEMPLATE_KIND_KEYS: Record<SurveyTemplateKind, string> = {
  question: 'rich-content.form_question',
  section: 'activity.block.section',
  survey: 'surveys.singular',
};

export type SurveyEditorKind =
  | 'survey'
  | 'template-survey'
  | 'template-section'
  | 'template-question';

export interface NodeTemplateLink {
  version_id: string;
  key: string;
  name: string;
  number: number;
}

export interface PayloadTemplateLink {
  version_id: string;
  key: string;
}

export interface SurveyOriginTemplate {
  version_id: string;
  template_id: string;
  name: string;
  number: number;
  latest_number: number;
  is_newer_available: boolean;
  can_view: boolean;
}

export interface SurveyTreeSettings {
  description: LocalizedText;
  welcome_text: LocalizedText;
  is_anonymous: boolean;
}

export interface SurveyTreeQuestion {
  key: string;
  title: string;
  type: SurveyQuestionType;
  question: LocalizedText;
  help: LocalizedText;
  is_required: boolean;
  options: AnswerOption[] | null;
  rows: AnswerOption[] | null;
  has_other: boolean;
  number_min: number | null;
  number_max: number | null;
  is_integer: boolean;
  visible_if: PayloadVisibleIf | null;
  origin?: PayloadTemplateLink | null;
}

export interface SurveyTreeSection {
  key: string;
  title: LocalizedText;
  intro: LocalizedText;
  next: PayloadDestination;
  decides_by: string | null;
  branches: PayloadBranch[];
  origin?: PayloadTemplateLink | null;
  questions: SurveyTreeQuestion[];
}

export interface SurveyTreeData {
  settings: SurveyTreeSettings | null;
  sections: SurveyTreeSection[];
}

export type SurveyTemplateAbilities = TrashAbilities & { view: boolean };

export interface SurveyTemplateRow {
  id: string;
  name: string;
  category: string | null;
  kind: SurveyTemplateKind;
  tenant_id: number | null;
  tenant: string | null;
  is_active: boolean;
  latest_version_number: number | null;
  created_at: string | null;
  updated_at: string | null;
  deleted_at: string | null;
  can: SurveyTemplateAbilities;
}

export interface SurveyTemplateMeta {
  id: string;
  kind: SurveyTemplateKind;
  name: LocalizedText;
  category: LocalizedText | null;
  tenant_id: number | null;
  tenant: { id: number; shortname: string } | null;
  is_active: boolean;
  created_at: string | null;
  author: string | null;
  updated_at: string | null;
}

export interface SurveyTemplateVersionSummary {
  id: string;
  number: number;
  created_at: string | null;
  author: string | null;
}

export interface SurveyTemplateVersionPayload {
  id: string;
  template_id: string;
  number: number;
  tree: SurveyTreeData;
}

export interface SurveyTemplateChoice {
  id: string;
  name: string;
  kind: SurveyTemplateKind;
  category: string | null;
  version_id: string;
  version_number: number;
  question_count: number;
  question?: LocalizedText | null;
  type?: SurveyQuestionType | null;
}

export interface SurveyTemplateUsageSurvey {
  id: string;
  name: string;
  tenant: string | null;
  status: SurveyStatus;
  version_number: number;
  kind: string;
  can_view: boolean;
}

export interface SurveyTemplateUsageTemplate {
  id: string;
  name: string;
  tenant: string | null;
  kind: SurveyTemplateKind;
  can_view: boolean;
}

export interface SurveyTemplateUsageData {
  surveys: SurveyTemplateUsageSurvey[];
  hidden_count: number;
  templates: SurveyTemplateUsageTemplate[];
  hidden_template_count: number;
}

export interface SurveyTemplateKindOption {
  value: SurveyTemplateKind;
  label: string;
}

export interface SurveyTemplatePickerContext {
  surveyId?: string;
  tenantId?: number | null;
}
