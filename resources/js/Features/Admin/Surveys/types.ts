import type { ApprovalDecision, SurveyQuestionType, SurveyStatus, TenantType } from '@/Types/enums';

import type {
  NodeTemplateLink,
  PayloadTemplateLink,
  SurveyOriginTemplate,
  SurveyTreeSettings,
} from './templateTypes';

export type * from './templateTypes';

export type SurveyLocale = 'lt' | 'en';

export type VisibilityOperator =
  | 'is'
  | 'is_not'
  | 'any_of'
  | 'includes'
  | 'excludes'
  | 'gte'
  | 'lte'
  | 'answered'
  | 'not_answered';

export type SectionDestinationType = 'next' | 'section' | 'end';

export type RuleMatch = 'all' | 'any';

export type RuleValue = string | string[] | null;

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
  hasRows: boolean;
  hasScale: boolean;
  allowsOther: boolean;
  canDecide: boolean;
  isNumber: boolean;
  operators: VisibilityOperator[];
}

export interface LocalizedText {
  lt: string;
  en: string;
}

export interface AnswerOption {
  code: string;
  label: LocalizedText;
}

export interface ScalePreset {
  value: string;
  label: string;
  points: AnswerOption[];
}

export interface SurveyScaleOptions {
  scales: ScalePreset[];
  no_opinion: AnswerOption;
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
  updated_at: string | null;
  deleted_at: string | null;
  can: TrashAbilities & { view: boolean };
}

export interface SurveyEdit {
  content_revision: number;
  id: string;
  tenant_id: number;
  name: LocalizedText;
  description: LocalizedText;
  welcome_text: LocalizedText;
  starts_at: string | null;
  ends_at: string | null;
  is_anonymous: boolean;
  is_listed: boolean;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface ServerDestination {
  type: SectionDestinationType;
  section_id: string | null;
}

export interface ServerBranch {
  code: string;
  to: ServerDestination;
}

export interface ServerVisibilityRule {
  question_id: string;
  row: string | null;
  operator: VisibilityOperator;
  value: string | number | string[] | null;
}

export interface ServerVisibleIf {
  match: RuleMatch;
  rules: ServerVisibilityRule[];
}

export interface QuestionAnswerFields {
  options: AnswerOption[] | null;
  rows: AnswerOption[] | null;
  has_other: boolean;
  number_min: number | null;
  number_max: number | null;
  is_integer: boolean;
}

export interface QuestionFields extends QuestionAnswerFields {
  id: string;
  title: string;
  type: SurveyQuestionType;
  question: LocalizedText;
  help: LocalizedText;
  is_required: boolean;
  order: number;
}

export interface SurveyQuestion extends QuestionFields {
  template: NodeTemplateLink | null;
  visible_if: ServerVisibleIf | null;
}

export interface SurveySection {
  id: string;
  title: LocalizedText;
  intro: LocalizedText;
  order: number;
  next: ServerDestination;
  decides_by_question_id: string | null;
  branches: ServerBranch[];
  template: NodeTemplateLink | null;
  questions: SurveyQuestion[];
}

export interface SurveyTemplateDraft {
  settings: SurveyTreeSettings | null;
  sections: SurveySection[];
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
  content_revision: number;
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
  template: SurveyOriginTemplate | null;
  sections: SurveySection[];
  approvals: SurveyApproval[];
  can: {
    update: boolean;
    delete: boolean;
    requestApproval: boolean;
    resync: boolean;
    viewResults: boolean;
  };
}

export interface EditorDestination {
  type: SectionDestinationType;
  sectionKey: string | null;
}

export interface EditorBranch {
  code: string;
  to: EditorDestination;
}

export interface EditorVisibilityRule {
  questionKey: string;
  row: string | null;
  operator: VisibilityOperator;
  value: RuleValue;
}

export interface EditorVisibleIf {
  match: RuleMatch;
  rules: EditorVisibilityRule[];
}

export interface QuestionDraft {
  title: string;
  type: SurveyQuestionType;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[];
  rows: AnswerOption[];
  has_other: boolean;
  number_min: number | null;
  number_max: number | null;
  is_integer: boolean;
  is_required: boolean;
  visible_if?: EditorVisibleIf | null;
  template?: NodeTemplateLink | null;
}

export interface EditorQuestion extends QuestionDraft {
  id: string | null;
  localKey: string;
  template: NodeTemplateLink | null;
  visible_if: EditorVisibleIf | null;
}

export interface EditorSection {
  id: string | null;
  localKey: string;
  title: LocalizedText;
  intro: LocalizedText;
  next: EditorDestination;
  decidesByKey: string | null;
  branches: EditorBranch[];
  template: NodeTemplateLink | null;
  questions: EditorQuestion[];
}

export type PayloadDestination =
  | { type: 'next' }
  | { type: 'end' }
  | { type: 'section'; key: string };

export interface PayloadBranch {
  code: string;
  to: PayloadDestination;
}

export interface PayloadVisibilityRule {
  question: string;
  row: string | null;
  operator: VisibilityOperator;
  value: RuleValue;
}

export interface PayloadVisibleIf {
  match: RuleMatch;
  rules: PayloadVisibilityRule[];
}

export interface SerializedSurveyQuestion {
  id: string | null;
  key: string;
  title: string;
  type: SurveyQuestionType;
  question: LocalizedText;
  help: LocalizedText;
  options: AnswerOption[] | null;
  rows: AnswerOption[] | null;
  has_other: boolean;
  number_min: number | null;
  number_max: number | null;
  is_integer: boolean;
  is_required: boolean;
  template: PayloadTemplateLink | null;
  visible_if: PayloadVisibleIf | null;
}

export interface SerializedSurveySection {
  id: string | null;
  key: string;
  title: LocalizedText;
  intro: LocalizedText;
  next: PayloadDestination;
  decides_by: string | null;
  branches: PayloadBranch[];
  template: PayloadTemplateLink | null;
  questions: SerializedSurveyQuestion[];
}

export interface AnswerChoice {
  code: string;
  label: string;
  isNumericPoint?: boolean;
}

export interface DependencyNotice {
  kind: 'rule' | 'branch' | 'destination';
  label: string;
}

export interface MoveCheck {
  allowed: boolean;
  reason: string | null;
}

export interface TreeProblems {
  unreachableSectionKeys: string[];
  emptySectionKeys: string[];
}

export interface PendingConfirmAction {
  title: string;
  description: string;
  confirmLabel: string;
  items: string[];
  run: () => void;
}
