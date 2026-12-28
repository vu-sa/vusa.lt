import type { AgendaTemplateData, AgendaTemplateSchema } from './AgendaTemplate';

/** The conversation both bodies share; null until someone was told about the item or acted on it. */
export interface HandoffThread {
  id: number;
  comments_count: number;
}

/** `PendingAgendaItems` row: an item another body accepted, waiting for this one. `id` is the earlier item's. */
export interface PendingAgendaItem {
  id: string;
  title: string;
  /** Null for an ordinary item, which no rule passes on yet. */
  template: string | null;
  template_data: AgendaTemplateData;
  origin: { id: string; name: string };
  receiver: { id: string; name: string };
  confirmed_at: string;
  /** The earlier item, for viewers who may open it. */
  url: string | null;
  /** The viewer records the receiving body's meetings, so the item has a page for them. */
  can_handle: boolean;
  thread: HandoffThread | null;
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

export interface ConfirmationPerson {
  id: string;
  name: string;
  profile_photo_path: string | null;
}

/** Null on the page when the item's template asks for no confirmation. */
export interface AgendaItemConfirmation {
  ready: boolean;
  confirmed_at: string | null;
  confirmed_by: string | null;
  /** Bodies the item starts waiting at once confirmed, and who there gets the message. */
  passes_to: Array<{
    institution: string;
    members: ConfirmationPerson[];
    recipients: ConfirmationPerson[];
    already_notified: boolean;
  }>;
  /** Bodies that would consider it next, known before the vote; empty once it is refused or confirmed. */
  if_adopted: Array<{ institution: string; members: ConfirmationPerson[] }>;
  /** Who hears that the whole agenda is filled in, when only this item is left. */
  completes_agenda: { recipients: ConfirmationPerson[]; followers: number } | null;
}

export type SharedPosition = Array<{ label: string; value: string }>;

/** The institution that passed the item on; without a decision while it is changing the item. */
export interface HandoffSource {
  institution: string;
  /** Everyone holding a duty there today. */
  members: ConfirmationPerson[];
  meeting_date: string;
  decision: string | null;
  student_vote: string | null;
  /** What the students wrote there. */
  student_position: SharedPosition;
  url: string | null;
  thread: HandoffThread | null;
}

export interface AgendaItemHandoff {
  /** Members of the institutions whose meeting this is. */
  here: ConfirmationPerson[];
  from: HandoffSource | null;
  to: Array<{
    institution: string;
    members: ConfirmationPerson[];
    /** `revising`: told about, then the sender took the confirmation back. */
    status: 'waiting' | 'dismissed' | 'listed' | 'revising';
    meeting_date: string | null;
    decision: string | null;
    url: string | null;
    /** When the waiting body was told. */
    notified_at: string | null;
    thread: HandoffThread | null;
  }>;
}
