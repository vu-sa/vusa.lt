import type { AgendaTemplateData, AgendaTemplateSchema } from './AgendaTemplate';

/** `PendingAgendaItems` row: an item another body accepted, waiting for this one. `id` is the earlier item's. */
export interface PendingAgendaItem {
  id: string;
  title: string;
  template: string;
  template_data: AgendaTemplateData;
  origin: { id: string; name: string };
  receiver: { id: string; name: string };
  confirmed_at: string;
  /** The earlier item, for viewers who may open it. */
  url: string | null;
}

/** Waiting items with the templates that fill their rows, which the body itself need not offer. */
export interface PendingAgendaItems {
  items: PendingAgendaItem[];
  schemas: AgendaTemplateSchema[];
}

export interface InstitutionPendingAgendaItems extends PendingAgendaItems {
  dismissed: PendingAgendaItem[];
  can_handle: boolean;
}

/** Null on the page when the item's template asks for no confirmation. */
export interface AgendaItemConfirmation {
  ready: boolean;
  confirmed_at: string | null;
  confirmed_by: string | null;
  /** Bodies the item starts waiting at once confirmed. */
  passes_to: string[];
}

export interface AgendaItemHandoff {
  from: {
    institution: string;
    meeting_date: string;
    decision: string | null;
    student_vote: string | null;
    url: string | null;
  } | null;
  to: Array<{
    institution: string;
    status: 'waiting' | 'dismissed' | 'listed';
    meeting_date: string | null;
    decision: string | null;
    url: string | null;
  }>;
}
