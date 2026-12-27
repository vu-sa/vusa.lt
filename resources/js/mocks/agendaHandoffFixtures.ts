import type { Notification } from '@/Composables/useNotificationFormatting';
import { at, people } from '@/Pages/Admin/recordPageFixtures';
import type { AgendaItemConfirmation, AgendaItemHandoff, InstitutionPendingAgendaItems, PendingAgendaItem } from '@/Types/PendingAgendaItem';
import type { PassTemplateOption, RelationshipLinkRow } from '@/Components/Relationships/types';
import { InstitutionRelationKind } from '@/Types/enums';

import { staffEvaluationTemplate } from './agendaTemplates';

/** One made-up professor on the way from a faculty commission to the central one. Every handoff story reads from here. */
export const handoffCase = {
  faculty: { id: 'inst-mif-pak', name: 'VU MIF priėmimo-atestacijos komisija' },
  central: { id: 'inst-central-pak', name: 'VU Centrinė priėmimo komisija' },
  facultyItemId: 'item-faculty',
  centralItemId: 'item-central',
  title: 'Minerva Makgonagal — profesorius (atestacija)',
  facultyMeeting: at(-12),
  centralMeeting: at(-1),
  data: { full_name: 'Minerva Makgonagal', position: 'Profesorius', procedure: 'attestation' },
} as const;

const waiting = (id: string, name: string, origin: { id: string; name: string }, confirmedAt: string, url: string | null): PendingAgendaItem => ({
  id,
  title: `${name} — profesorius (atestacija)`,
  template: staffEvaluationTemplate.key,
  template_data: { ...handoffCase.data, full_name: name },
  origin,
  receiver: { ...handoffCase.central },
  confirmed_at: confirmedAt,
  url,
});

export const pendingItems: PendingAgendaItem[] = [
  waiting('item-gmc', 'Pomona Stiebaitė', { id: 'inst-gmc-pak', name: 'VU GMC priėmimo-atestacijos komisija' }, at(-20), null),
  waiting(handoffCase.facultyItemId, handoffCase.data.full_name, { ...handoffCase.faculty }, handoffCase.facultyMeeting, `/mano/agendaItems/${handoffCase.facultyItemId}`),
];

export const pendingForCentral = (overrides: Partial<InstitutionPendingAgendaItems> = {}): InstitutionPendingAgendaItems => ({
  items: pendingItems,
  schemas: [staffEvaluationTemplate],
  dismissed: [],
  can_handle: true,
  ...overrides,
});

/** The faculty item filled in, then confirmed, which is what passes it on. */
export const facultyConfirmation = (confirmed: boolean): AgendaItemConfirmation => (confirmed
  ? { ready: true, confirmed_at: handoffCase.facultyMeeting, confirmed_by: 'Luna Meilūnaitė', passes_to: [], if_adopted: [], completes_agenda: null }
  : { ready: true, confirmed_at: null, confirmed_by: null, passes_to: [{
      institution: handoffCase.central.name,
      recipients: people(2).map(({ id, name, profile_photo_path }) => ({ id: String(id), name, profile_photo_path: profile_photo_path ?? null })),
      already_notified: false,
    }], if_adopted: [handoffCase.central.name], completes_agenda: null });

/** The faculty item's page: first waiting, later with the central commission's decision. */
export const handoffFromFaculty = (state: 'waiting' | 'decided'): AgendaItemHandoff => ({
  from: null,
  to: [{
    institution: handoffCase.central.name,
    status: state === 'waiting' ? 'waiting' : 'listed',
    meeting_date: state === 'waiting' ? null : handoffCase.centralMeeting,
    decision: state === 'waiting' ? null : 'positive',
    url: state === 'waiting' ? null : `/mano/agendaItems/${handoffCase.centralItemId}`,
    notified_at: state === 'waiting' ? handoffCase.facultyMeeting : null,
  }],
});

export const handoffAtCentral: AgendaItemHandoff = {
  from: {
    institution: handoffCase.faculty.name,
    meeting_date: handoffCase.facultyMeeting,
    decision: 'positive',
    student_vote: 'positive',
    url: `/mano/agendaItems/${handoffCase.facultyItemId}`,
  },
  to: [],
};

const passTemplates: PassTemplateOption[] = [{
  key: staffEvaluationTemplate.key,
  label: staffEvaluationTemplate.label,
  filter: {
    key: 'position',
    label: 'Pareigos',
    options: [
      ['professor', 'Profesorius'],
      ['associate_professor', 'Docentas'],
      ['assistant', 'Asistentas'],
      ['chief_researcher', 'Vyriausiasis mokslo darbuotojas'],
      ['senior_researcher', 'Vyresnysis mokslo darbuotojas'],
    ].map(([value, label]) => ({ value: value!, label: label! })),
  },
}];

const link: RelationshipLinkRow = {
  id: 1,
  other: { ...handoffCase.faculty, is_active: true },
  direction: 'outgoing',
  kind: InstitutionRelationKind.Related,
  kind_label: 'Susijusi',
  mutual: false,
  passes: { [staffEvaluationTemplate.key]: { position: ['professor', 'chief_researcher'] } },
};

/** The relationship form on the central commission's page. */
export const relationshipSetUp = { recordId: handoffCase.central.id, recordName: handoffCase.central.name, link, passTemplates };

/** `AgendaItemsWaitingNotification` as stored: how many and from where, never who. */
export const waitingNotification: Notification = {
  id: 'notification-waiting',
  type: 'agenda_items_waiting',
  read_at: null,
  created_at: at(0),
  data: {
    category: 'meeting',
    title: `${handoffCase.faculty.name} perdavė 1 klausimą`,
    body: `Laukia svarstymo: ${handoffCase.central.name}`,
    url: `/mano/institutions/${handoffCase.central.id}`,
  },
};
