import type { ApprovalDecision, SurveyQuestionType, SurveyStatus, TenantType } from '@/Types/enums';

export type SurveyLocale = 'lt' | 'en';

export interface SurveyPage<T> {
  data: T[];
  meta: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
  };
}

export interface TenantOption {
  id: number;
  shortname: string;
  type: TenantType | null;
}

export interface QuestionTypeOption {
  value: SurveyQuestionType;
  label: string;
  hasOptions: boolean;
}

export interface LocalizedText {
  lt: string;
  en: string;
}

export interface AnswerOption {
  code: string;
  label: LocalizedText;
}

export interface TrashAbilities {
  update: boolean;
  delete: boolean;
  restore: boolean;
  forceDelete: boolean;
}

export interface SurveyRow {
  id: string;
  name: string;
  tenant_id: number;
  author: string | null;
  tenant: string | null;
  status: SurveyStatus;
  question_count: number;
  created_at: string | null;
  deleted_at: string | null;
  can: TrashAbilities & { view: boolean };
}

export interface SurveyEdit {
  id: string;
  tenant_id: number;
  name: LocalizedText;
  description: LocalizedText;
  welcome_text: LocalizedText;
  starts_at: string | null;
  ends_at: string | null;
  is_anonymous: boolean;
  is_listed: boolean;
}

export interface QuestionFields {
  id: string;
  title: string;
  type: SurveyQuestionType;
  group_name: LocalizedText;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[] | null;
  is_required: boolean;
  order: number;
}

export interface SurveyQuestion extends QuestionFields {
  survey_question_template_id: string | null;
}

export interface SurveyApproval {
  id: string;
  decision: ApprovalDecision;
  step: number;
  notes: string | null;
  created_at: string | null;
  reverted_at: string | null;
  reverted_by_id: string | null;
  reversion_notes: string | null;
  user: {
    id: string;
    name: string;
    profile_photo_path: string | null;
  } | null;
}

export interface SurveyDetail extends Omit<SurveyEdit, 'name' | 'description' | 'welcome_text'> {
  name: string;
  description: string;
  welcome_text: string;
  tenant: { id: number; shortname: string } | null;
  status: SurveyStatus;
  submission: number;
  author: { id: string; name: string; profile_photo_path: string | null } | null;
  created_by_id: string | null;
  submitted_by_id: string | null;
  is_editable: boolean;
  is_published: boolean;
  can_approve: boolean;
  /** Null once nobody decides any more. */
  approvers: { id: string; name: string; profile_photo_path: string | null }[] | null;
  limesurvey_survey_id: number | null;
  limesurvey_url: string | null;
  sync_status: string | null;
  sync_error_message: string | null;
  response_stats: { completed: number; incomplete: number; total: number } | null;
  stats_synced_at: string | null;
  questions: SurveyQuestion[];
  approvals: SurveyApproval[];
  can: {
    update: boolean;
    delete: boolean;
    requestApproval: boolean;
    resync: boolean;
  };
}

export interface TemplateEdit extends QuestionFields {
  tenant_id: number | null;
  is_active: boolean;
}

export interface TemplateRow {
  id: string;
  tenant_id: number | null;
  tenant: string | null;
  title: string;
  type: SurveyQuestionType;
  question: string;
  is_active: boolean;
  order: number;
  deleted_at: string | null;
  can: TrashAbilities;
}

export interface QuestionDraft {
  title: string;
  type: SurveyQuestionType;
  group_name: LocalizedText;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[];
  is_required: boolean;
}

export interface EditorQuestion extends QuestionDraft {
  localKey: string;
  survey_question_template_id: string | null;
}
