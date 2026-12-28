import type { FileableFileItem } from '@/Components/Files/types';

import type {
  DocumentStatus,
  KnowledgeItemKind,
  LearningImportance,
  LearningAudienceType,
  LearningStage,
  LearningStepArea,
  LearningStepKind,
} from './enums';

export interface LearningSource {
  type: 'document' | 'url';
  url: string | null;
  documentId: number | null;
  documentStatus: DocumentStatus | null;
  title: string | null;
  /** Not on public vusa.lt; `url` opens it through the knowledge item instead. */
  private?: boolean;
  thumbnailUrl?: string | null;
}

export interface LearningStepData {
  id: string;
  key: string | null;
  isSystem: boolean;
  kind: LearningStepKind;
  audienceLabel: string;
  stage: LearningStage | null;
  importance: LearningImportance;
  title: string;
  description: string;
  actionUrl: string | null;
  actionLabel: string | null;
  /** The first-meeting step opens the meeting flow in Veiksmai. */
  recordsMeeting?: boolean;
  state: 'pending' | 'done' | 'skipped' | 'updated';
  autoCompleted: boolean;
  automaticallyTracked: boolean;
  completedAt: string | null;
  skippable: boolean;
  reviewedAt: string | null;
}

export interface LearningPathData {
  currentStage: LearningStage | null;
  /** Platform steps, kept apart from the term. */
  setup: LearningStepData[];
  stages: { stage: LearningStage; steps: LearningStepData[] }[];
  meetingPrep: { audience: { id: string; label: string }; steps: LearningStepData[] }[];
}

export type LearningCuratorFlag = 'expired_document' | 'updated_document' | 'broken_link';

export interface LearningLibraryStep {
  id: string;
  title: string;
  kind: LearningStepKind;
  area: LearningStepArea;
  audiences: {
    id: string;
    type: LearningAudienceType;
    label: string;
    importance: LearningImportance;
    stage: LearningStage | null;
  }[];
  audienceTypes: LearningAudienceType[];
  order: number;
  isActive: boolean;
  canUpdate: boolean;
}

export interface LearningDocumentSearchHit {
  id: number;
  title: string;
  status: DocumentStatus;
  date: string | null;
}

export interface LearningTypeOption {
  id: number;
  title: string;
  parent_id: number | null;
}

export interface LearningTenantOption {
  id: number;
  shortname: string;
  fullname?: string;
  type?: string | null;
}

export interface LearningStepEditData {
  id: string;
  key?: string | null;
  title: { lt: string; en: string };
  description: { lt: string; en: string };
  action_label?: { lt: string; en: string };
  action_url?: { lt: string; en: string };
  kind: LearningStepKind;
  area: LearningStepArea;
  audiences: LearningAudienceEditData[];
  order: number;
  is_active: boolean;
  is_system: boolean;
}

export interface LearningCoordinator {
  id: string;
  name: string;
  email: string | null;
  profile_photo_path: string | null;
  duty: string | null;
  pronouns: Record<string, string>;
  use_original_duty_name: boolean;
  institutions: string[];
}

export interface LearningAudienceEditData {
  id: string;
  type: LearningAudienceType;
  source_id: string | null;
  tenant_id: number | null;
  importance: LearningImportance;
  stage: LearningStage | null;
  order: number;
  label: string;
}

/** A Wiki section groups terms and material and can carry a date. */
export interface WikiSection {
  id: string;
  title: string;
  description: string;
  order: number;
}

export interface LearningReadingData {
  items: KnowledgeItemData[];
  /** Ticked as learned though not on the reader's path. */
  selfLearned: SelfLearnedItemData[];
}

export type SelfLearnedItemData = Omit<KnowledgeItemData, 'importance'> & { importance: null };

export interface KnowledgeItemData {
  id: string;
  kind: KnowledgeItemKind;
  title: string;
  abbreviation: string;
  /** Plain text; `summaryHtml` keeps its bold marks. */
  summary: string;
  summaryHtml: string;
  description: string;
  audienceLabel: string;
  importance: LearningImportance;
  section: { id: string; title: string } | null;
  source: LearningSource | null;
  state: 'pending' | 'done' | 'skipped' | 'updated';
  autoCompleted: false;
  completedAt: string | null;
  skippable: boolean;
  insightsCount: number;
  reviewedAt: string | null;
}

export interface KnowledgeItemEditData {
  id: string;
  kind: KnowledgeItemKind;
  title: { lt: string; en: string };
  abbreviation: { lt: string; en: string };
  summary: { lt: string; en: string };
  description: { lt: string; en: string };
  knowledge_section_id: string | null;
  tenant_id: number | null;
  structure: { graph: string; node: string | null }[];
  audiences: LearningAudienceEditData[];
  is_active: boolean;
  sources: Record<string, { document_id: number | null; url: string | null }>;
  source_documents: Record<string, LearningDocumentSearchHit>;
}

/** One graph an article sits in, and the articles its other nodes stand for. */
export interface WikiStructurePlacement {
  graph: string;
  node: string | null;
  links: Record<string, { title: string; url: string; summary: string }>;
}

export interface KnowledgeLibraryItem extends Omit<LearningLibraryStep, 'kind' | 'area'> {
  kind: KnowledgeItemKind;
  abbreviation: string;
  hasSource: boolean;
  linkBroken: boolean;
  section: { id: string; title: string } | null;
  flags: LearningCuratorFlag[];
}

/** A wiki article as a link target: popovers, related lists, search and the A–Ž index. */
export interface WikiPageSummary {
  id: string;
  kind: KnowledgeItemKind;
  title: string;
  abbreviation: string;
  summary: string;
  summaryHtml: string;
  url: string;
  /** The source document's first page, when there is one. */
  thumbnailUrl: string | null;
}

/** Material about a term, with the unit it belongs to; the viewer's own units come first. */
export interface WikiMaterial extends WikiPageSummary {
  tenant: string | null;
  mine: boolean;
}

export interface WikiIndexEntry extends WikiPageSummary {
  sectionId: string | null;
  order: number;
  updatedAt: string | null;
}

export type WikiSubjectType = 'institution' | 'institution_type' | 'duty_type' | 'knowledge_item';

export interface WikiSubject {
  id: string;
  type: WikiSubjectType;
  title: string;
  url: string | null;
}

export interface TrainingRow {
  id: string;
  title: string;
  date: string;
  tenant: string | null;
  filesCount: number;
  linksCount: number;
}

export interface TrainingLink {
  label: string;
  url: string;
}

export interface TrainingPage {
  id: string;
  title: string;
  description: string;
  date: string;
  tenant: string | null;
  links: TrainingLink[];
  files: FileableFileItem[];
}

export interface TrainingEditData {
  id: string;
  title: { lt?: string; en?: string };
  description: { lt?: string; en?: string };
  date: string;
  links: TrainingLink[];
  tenant_id: number | null;
  folderUrl: string | null;
}

/** Where the user may place a training. */
export interface TrainingScope {
  canTargetEverywhere: boolean;
  tenants: LearningTenantOption[];
}
