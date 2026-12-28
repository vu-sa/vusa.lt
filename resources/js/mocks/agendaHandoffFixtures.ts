import type { PassTemplateOption, RelationshipLinkRow } from '@/Components/Relationships/types';
import type { Notification } from '@/Composables/useNotificationFormatting';
import { at, people } from '@/Pages/Admin/recordPageFixtures';
import type { DiscussionMeta } from '@/Types/discussions';
import { InstitutionRelationKind } from '@/Types/enums';
import type {
  AgendaItemConfirmation,
  AgendaItemHandoff,
  ConfirmationPerson,
  InstitutionPendingAgendaItems,
  PendingAgendaItem,
} from '@/Types/PendingAgendaItem';

import { staffEvaluationTemplate } from './agendaTemplates';
import { comment } from './commentFixtures';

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

const persons = (from: number, to: number): ConfirmationPerson[] =>
  people(to)
    .slice(from)
    .map(({ id, name, profile_photo_path }) => ({
      id: String(id),
      name,
      profile_photo_path: profile_photo_path ?? null,
    }));
/** Who sits in each commission. */
export const handoffMembers = { faculty: persons(0, 3), central: persons(1, 6) };

/** What the students wrote: the first two go on to the next institution. */
export const positionTexts = {
  student_opinion: 'Studentai vertina aiškias paskaitas ir greitą grįžtamąjį ryšį.',
  student_grounds: 'Dalyko apklausoje 4,6 iš 5, atsakė 38 studentai. Skundų per kadenciją negauta.',
  evaluation_form_notes: 'Vertinimo formoje nenurodyta, kiek baigiamųjų darbų vadovauta.',
  other_members_arguments: 'Komisijos nariai pabrėžė publikacijas ir tarptautinį projektą.',
};
export const sharedPosition = [
  { label: 'Studentų nuomonė', value: positionTexts.student_opinion },
  { label: 'Studentų argumentai', value: positionTexts.student_grounds },
];

const waiting = (
  id: string,
  name: string,
  origin: { id: string; name: string },
  confirmedAt: string,
  url: string | null,
): PendingAgendaItem => ({
  id,
  title: `${name} — profesorius (atestacija)`,
  template: staffEvaluationTemplate.key,
  template_data: { ...handoffCase.data, full_name: name },
  origin,
  receiver: { ...handoffCase.central },
  confirmed_at: confirmedAt,
  url,
  can_handle: true,
  thread: { id: url ? 2 : 1, comments_count: url ? 2 : 0 },
});

export const pendingItems: PendingAgendaItem[] = [
  waiting(
    'item-gmc',
    'Pomona Stiebaitė',
    { id: 'inst-gmc-pak', name: 'VU GMC priėmimo-atestacijos komisija' },
    at(-20),
    null,
  ),
  waiting(
    handoffCase.facultyItemId,
    handoffCase.data.full_name,
    { ...handoffCase.faculty },
    handoffCase.facultyMeeting,
    `/mano/agendaItems/${handoffCase.facultyItemId}`,
  ),
];

export const pendingForCentral = (
  overrides: Partial<InstitutionPendingAgendaItems> = {},
): InstitutionPendingAgendaItems => ({
  items: pendingItems,
  schemas: [staffEvaluationTemplate],
  dismissed: [],
  can_handle: true,
  ...overrides,
});

/** The faculty item filled in, then confirmed, which is what passes it on. */
export const facultyConfirmation = (confirmed: boolean): AgendaItemConfirmation =>
  confirmed
    ? {
        ready: true,
        confirmed_at: handoffCase.facultyMeeting,
        confirmed_by: 'Luna Meilūnaitė',
        passes_to: [],
        if_adopted: [],
        completes_agenda: null,
      }
    : {
        ready: true,
        confirmed_at: null,
        confirmed_by: null,
        passes_to: [
          {
            institution: handoffCase.central.name,
            members: handoffMembers.central,
            recipients: handoffMembers.central.slice(0, 2),
            already_notified: false,
          },
        ],
        if_adopted: [{ institution: handoffCase.central.name, members: handoffMembers.central }],
        completes_agenda: null,
      };

/** The faculty item's page: first waiting, later with the central commission's decision. */
export const handoffFromFaculty = (state: 'waiting' | 'decided'): AgendaItemHandoff => ({
  here: handoffMembers.faculty,
  from: null,
  to: [
    {
      institution: handoffCase.central.name,
      members: handoffMembers.central,
      status: state === 'waiting' ? 'waiting' : 'listed',
      meeting_date: state === 'waiting' ? null : handoffCase.centralMeeting,
      decision: state === 'waiting' ? null : 'positive',
      url: state === 'waiting' ? null : `/mano/agendaItems/${handoffCase.centralItemId}`,
      notified_at: state === 'waiting' ? handoffCase.facultyMeeting : null,
      thread: state === 'waiting' ? { id: 3, comments_count: 0 } : { id: 2, comments_count: 2 },
    },
  ],
});

export const handoffAtCentral: AgendaItemHandoff = {
  here: handoffMembers.central,
  from: {
    institution: handoffCase.faculty.name,
    members: handoffMembers.faculty,
    meeting_date: handoffCase.facultyMeeting,
    decision: 'positive',
    student_vote: 'positive',
    student_position: sharedPosition,
    url: `/mano/agendaItems/${handoffCase.facultyItemId}`,
    thread: { id: 2, comments_count: 2 },
  },
  to: [],
};

const passTemplates: PassTemplateOption[] = [
  {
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
  },
];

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
export const relationshipSetUp = {
  recordId: handoffCase.central.id,
  recordName: handoffCase.central.name,
  link,
  passTemplates,
};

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
    url: `/mano/institutions/${handoffCase.central.id}/pending-agenda-items/${handoffCase.facultyItemId}`,
  },
};

/** As the server answers for a hand-off: no topics, no polls. */
const threadMeta: DiscussionMeta = {
  capabilities: { layout: 'conversation', topics: false, polls: false, images: true },
  me: { duties: [], default_dutiable_id: null, can_moderate: false, can_comment: true },
};

/** What the two commissions wrote to each other, answered to the thread's own requests. */
export const handoffThreadRoutes = {
  'comments.index?commentableType=agendaItemHandoff&commentableId=2': {
    data: [
      comment(1, 'Ar svarstysite šį mėnesį? Studentų nuomonę galime atsiųsti.', at(-6)),
      comment(3, 'Taip, posėdis kitą antradienį. Atsiųsk, labai praverstų.', at(-5)),
    ],
    meta: threadMeta,
  },
  'comments.index?commentableType=agendaItemHandoff&commentableId=3': {
    data: [],
    meta: threadMeta,
  },
};
