import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { refuseSaves } from '@/mocks/refusedSave';
import { at, dayAt, filesOf, people, tasksOf } from '@/Pages/Admin/recordPageFixtures';
import {
  isEditor,
  recordPageMeta,
  STORY_MEETING_ID,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { AgendaItemType, InstitutionScope, MeetingKind, MeetingType } from '@/Types/enums';
import type {
  AgendaListItem,
  FullAgendaItem,
  LinkedMeetingDocument,
  MeetingCompletion,
  MeetingInstitution,
  MeetingNavigation,
  MeetingRecord,
  MeetingRepresentative,
  MeetingVote,
  RedactedAgendaItem,
} from '@/Types/MeetingPage';
import { parseDate, todayIso } from '@/Utils/dateTime';

import ShowMeeting from './ShowMeeting.vue';

const openRows = async ({ canvasElement }: { canvasElement: HTMLElement }) => {
  if (inDocsFrame()) return;
  const canvas = within(canvasElement);
  // One by one: phones have no "expand all".
  for (const toggle of await canvas.findAllByRole('button', {
    name: /^Rodyti klausimo informaciją/,
  })) {
    await userEvent.click(toggle);
  }
  await waitFor(() =>
    expect(canvas.queryAllByRole('button', { name: /^Rodyti klausimo informaciją/ })).toHaveLength(
      0,
    ),
  );
};

const TITLES = [
  'Darbotvarkės tvirtinimas',
  'Dėl studijų programos pakeitimų',
  'Dėl stipendijų tvarkos',
  'Kiti klausimai',
];

const vote = (
  decision: string | null,
  studentVote: string | null,
  benefit: string | null,
  overrides: Partial<MeetingVote> = {},
): MeetingVote => ({
  is_main: true,
  is_consensus: false,
  student_vote: studentVote,
  decision,
  student_benefit: benefit,
  ...overrides,
});

const item = (index: number, overrides: Partial<FullAgendaItem> = {}): FullAgendaItem => ({
  id: `item-${index + 1}`,
  order: index + 1,
  title: TITLES[index] ?? `Klausimas ${index + 1}`,
  type: AgendaItemType.Informational,
  is_private: false,
  brought_by_students: index === 1,
  start_time: null,
  end_time: null,
  votes: [],
  comments_count: index === 0 ? 2 : 0,
  has_notes: index === 1,
  description:
    index < 2
      ? 'Pristatyti programos pakeitimai. Diskutuota dėl praktikos trukmės ir laiko mainams, sutarta praktikos netrumpinti, o tvarkaraštį peržiūrėti kitą semestrą.'
      : null,
  student_position:
    index === 1 ? 'Pritariame, nes liks laiko mainams. Apklausoje to prašė 38 studentai.' : null,
  can: { update: true, delete: true },
  ...overrides,
});

const voted = (index: number, ...votes: MeetingVote[]) =>
  item(index, { type: AgendaItemType.Voting, votes });

const redacted = (index: number): RedactedAgendaItem => ({
  id: `item-${index + 1}`,
  order: index + 1,
  is_private: true,
  is_redacted: true,
  title: 'Vidinis klausimas',
  can: { update: false, delete: false },
});

const complete = [item(0), voted(1, vote('positive', 'positive', 'positive')), item(2), item(3)];

const institution = (
  id: number,
  name: string,
  overrides: Partial<MeetingInstitution> = {},
): MeetingInstitution => ({
  id: `institution-${id}`,
  name,
  is_active: true,
  tenant_id: 1,
  tenant: { shortname: 'VU SA' },
  ...overrides,
});

const representatives = (count: number): MeetingRepresentative[] =>
  people(count).map((person) => ({
    ...person,
    email: null,
    phone: null,
    pronouns: null,
    show_pronouns: false,
  }));

const documents: LinkedMeetingDocument[] = [
  {
    id: 1,
    title: 'Nutarimas dėl studijų programos',
    name: 'nutarimas.pdf',
    content_type: 'Nutarimai',
    document_date: dayAt(-4),
    language_code: 'lt',
    anonymous_url: 'https://example.com/nutarimas',
    can_update: true,
  },
  {
    id: 2,
    title: 'Posėdžio protokolas Nr. 4',
    name: 'protokolas.pdf',
    content_type: 'Protokolai',
    document_date: dayAt(-2),
    language_code: 'lt',
    anonymous_url: null,
    can_update: true,
  },
];

const done: MeetingCompletion = { status: 'complete', missingActions: [] };
const noItems: MeetingCompletion = {
  status: 'no_items',
  missingActions: [{ type: 'agenda_missing' }],
};
const missingTypes: MeetingCompletion = {
  status: 'incomplete',
  missingActions: TITLES.map((title, index) => ({
    type: 'agenda_item_type_missing',
    agenda_item_id: `item-${index + 1}`,
    title,
    position: index + 1,
  })),
};
const missingVotes: MeetingCompletion = {
  status: 'incomplete',
  missingActions: [
    {
      type: 'agenda_item_vote_missing',
      agenda_item_id: 'item-2',
      title: TITLES[1]!,
      position: 2,
      missing_fields: ['decision', 'student_vote'],
    },
    {
      type: 'agenda_item_vote_missing',
      agenda_item_id: 'item-3',
      title: TITLES[2]!,
      position: 3,
      missing_fields: ['student_vote'],
    },
  ],
};

const unconfirmed = (index: number) => ({
  type: 'agenda_item_confirmation_missing' as const,
  agenda_item_id: `item-${index + 1}`,
  title: TITLES[index]!,
  position: index + 1,
});
const evaluated = [0, 1, 2].map((index) => ({
  ...voted(index, vote('positive', 'positive', 'positive')),
  is_private: true,
  title: [
    'Minerva Makgonagal — profesorius (atestacija)',
    'Pomona Stiebaitė — docentas (konkursas pareigoms eiti)',
    'Filijus Flitvikas — asistentas (atestacija)',
  ][index]!,
}));

interface Scenario {
  label: string;
  meeting?: Partial<MeetingRecord>;
  agenda?: AgendaListItem[];
  completion?: MeetingCompletion;
  representatives?: number;
  page?: Record<string, unknown>;
}

const PUBLIC = { mode: 'public_page', url: 'https://www.vusa.lt' };

const NAVIGATION: MeetingNavigation = {
  position: 19,
  total: 24,
  previousHref: '/previous',
  nextHref: '/next',
  previousDate: '2026-10-28T13:00:00Z',
  nextDate: '2026-12-16T13:00:00Z',
  previousType: MeetingType.Remote,
  nextType: MeetingType.Email,
};

const scenarios = {
  incomplete: {
    label: 'Types missing',
    agenda: TITLES.map((_, index) => item(index, { type: null })),
    completion: missingTypes,
  },
  missing_votes: {
    label: 'Votes missing',
    agenda: [
      item(0),
      voted(1, vote(null, null, null)),
      voted(2, vote('positive', null, null)),
      item(3),
    ],
    completion: missingVotes,
  },
  confirmed: {
    label: 'All confirmed',
    agenda: evaluated.map((entry) => ({
      ...entry,
      confirmed: true,
      position_progress: { written: 3, total: 4 },
      description: null,
      student_position: null,
    })),
  },
  unconfirmed: {
    label: 'Only confirmations left',
    agenda: evaluated,
    completion: { status: 'incomplete', missingActions: [0, 1, 2].map(unconfirmed) },
  },
  partly_unconfirmed: {
    label: 'Some to confirm, one to fill in',
    agenda: [
      evaluated[0]!,
      evaluated[1]!,
      { ...evaluated[2]!, votes: [vote('positive', null, null)] },
    ],
    completion: {
      status: 'incomplete',
      missingActions: [
        unconfirmed(0),
        unconfirmed(1),
        {
          type: 'agenda_item_vote_missing',
          agenda_item_id: 'item-3',
          title: TITLES[2]!,
          position: 3,
          missing_fields: ['student_vote'],
        },
      ],
    },
  },
  complete: {
    label: 'Complete',
    page: { publicVisibility: PUBLIC, files: filesOf({ type: 'Meeting', id: STORY_MEETING_ID }) },
  },
  mixed: {
    label: 'Every outcome',
    agenda: [
      voted(0, vote('positive', 'positive', 'positive')),
      voted(1, vote('positive', 'negative', 'negative')),
      voted(2, vote('positive', 'positive', 'positive', { is_consensus: true })),
      voted(3, vote('neutral', 'neutral', 'neutral')),
      voted(
        4,
        vote('positive', 'positive', 'positive', { is_main: false }),
        vote('positive', 'negative', 'negative', { is_main: false }),
      ),
      item(5, { type: AgendaItemType.Deferred }),
      item(6, { type: AgendaItemType.Break, title: 'Pertrauka' }),
      item(7, { type: AgendaItemType.Withdrawn }),
    ],
  },
  long_agenda: {
    label: 'Long agenda',
    agenda: Array.from({ length: 24 }, (_, index) => item(index)),
  },
  timed: {
    label: 'Timed agenda',
    meeting: { start_time: `${dayAt(-4)}T11:00:00Z` },
    agenda: complete.map((entry, index) => ({
      ...entry,
      start_time: `${13 + index}:00`,
      end_time: `${13 + index}:45`,
    })),
  },
  redacted: {
    label: 'Redacted items',
    agenda: [item(0), redacted(1), item(2), redacted(3)],
    page: { publicVisibility: PUBLIC },
  },
  no_agenda: { label: 'No agenda', agenda: [], completion: noItems },
  upcoming: {
    label: 'Upcoming, no agenda',
    meeting: { start_time: at(7) },
    agenda: [],
    completion: noItems,
  },
  upcoming_ready: {
    label: 'Upcoming, agenda ready',
    meeting: { start_time: at(7) },
    agenda: TITLES.map((_, index) => item(index, { type: null })),
    completion: { status: null, missingActions: [] },
  },
  today: {
    label: 'Today',
    agenda: TITLES.map((_, index) => item(index, { type: null })),
    completion: { status: null, missingActions: [] },
  },
  email: {
    label: 'By email',
    meeting: {
      type: MeetingType.Email,
      type_label: 'El. paštu',
      start_time: `${dayAt(-4)}T21:59:00Z`,
    },
  },
  in_person: {
    label: 'In person',
    meeting: { type: MeetingType.InPerson, type_label: 'Gyvas posėdis' },
  },
  untyped: { label: 'No meeting type', meeting: { type: null, type_label: null } },
  files: {
    label: 'With files',
    page: { files: filesOf({ type: 'Meeting', id: STORY_MEETING_ID }) },
  },
  far: { label: 'Long past', meeting: { start_time: at(-200) } },
  first: {
    label: 'First in the series',
    page: {
      recordNavigation: {
        ...NAVIGATION,
        position: 1,
        previousHref: null,
        previousDate: null,
        previousType: null,
      },
    },
  },
  only: { label: 'The only meeting', page: { recordNavigation: null } },
  inactive: {
    label: 'Inactive institution',
    meeting: {
      institutions: [institution(1, 'VU Senato Studijų komitetas', { is_active: false })],
    },
  },
  no_folder: { label: 'No upload folder', meeting: { sharepointPath: null } },
  internal: { label: 'VU SA body', page: { governanceScope: InstitutionScope.Vusa, documents } },
  internal_draft: {
    label: 'VU SA body: draft event',
    meeting: { has_calendar_event: true },
    page: {
      governanceScope: InstitutionScope.Vusa,
      publicVisibility: { mode: 'calendar_draft', url: null },
    },
  },
  internal_event: {
    label: 'VU SA body: published event',
    meeting: { has_calendar_event: true },
    page: {
      governanceScope: InstitutionScope.Vusa,
      publicVisibility: { mode: 'calendar_event', url: 'https://www.vusa.lt' },
      documents,
    },
  },
  joint: {
    label: 'Joint, one inactive',
    meeting: {
      title_noun: 'jungtinis posėdis',
      institutions: [
        institution(1, 'VU Senato Studijų komitetas'),
        institution(2, 'VU FsF Taryba', { is_active: false }),
      ],
    },
  },
  no_institution: { label: 'No institution', meeting: { institutions: [] } },
  nobody: { label: 'No representatives', representatives: 0 },
  one_person: { label: 'One representative', representatives: 1 },
  many_people: { label: 'Twelve representatives', representatives: 12 },
  discard: {
    label: 'Just created, empty',
    meeting: { created_at: at(0) },
    agenda: [],
    completion: noItems,
    page: { discard: true },
  },
} satisfies Record<string, Scenario>;

/**
 * Representatives open this admin record to prepare an agenda, record outcomes and review a meeting's files or tasks.
 * Public readers use the published meeting page.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowMeeting, {
    states: Object.fromEntries(Object.entries(scenarios).map(([key, { label }]) => [key, label])),
    tabs: ['documents', 'files', 'tasks'],
    props: (args, title) => {
      const scenario: Scenario = scenarios[args.state as keyof typeof scenarios];
      const editor = args.state !== 'redacted' && isEditor(args);
      const { discard = false, recordNavigation = NAVIGATION, ...page } = scenario.page ?? {};
      const taskable = { id: STORY_MEETING_ID, name: 'Posėdis', type: 'App\\Models\\Meeting' };
      const agenda = scenario.agenda ?? complete;

      const meeting: MeetingRecord = {
        id: STORY_MEETING_ID,
        title: 'Posėdis',
        meeting_kind: null,
        inherited_meeting_kind: MeetingKind.Sitting,
        title_noun: 'posėdis',
        agenda_template_schemas: [],
        type: MeetingType.Remote,
        type_label: 'Nuotolinis posėdis',
        description: { lt: '', en: '' },
        start_time:
          args.state === 'today' ? parseDate(`${todayIso()} 12:00`)!.toISOString() : at(-4),
        end_time: null,
        created_at: at(-20),
        updated_at: at(-4),
        sharepointPath: editor ? '/Posedziai/1' : null,
        sharepointFolderUrl: null,
        has_calendar_event: false,
        institutions: [institution(1, title('VU Senato Studijų komitetas'))],
        ...scenario.meeting,
        agenda_items: agenda.map((entry) => ({
          ...entry,
          can: editor ? entry.can : { update: false, delete: false },
        })),
      };

      const completion =
        !editor && agenda.some((entry) => entry.is_private)
          ? { status: null, missingActions: [] }
          : (scenario.completion ?? done);

      return {
        meeting,
        representatives: representatives(scenario.representatives ?? 3),
        abilities: {
          update: editor,
          delete: editor,
          discard: editor && discard,
          createAgendaItems: editor,
          reorderAgendaItems: editor,
          attachInstitution: editor,
          linkDocuments: editor,
          pickDocuments: editor,
        },
        // The server lists only what this viewer may fill in.
        completion: editor ? completion : { ...completion, missingActions: [] },
        publicVisibility: editor ? { mode: 'internal', url: null } : PUBLIC,
        files: [],
        filesCount: editor ? ((page.files as unknown[] | undefined)?.length ?? 0) : 0,
        tasks: editor && args.tab === 'tasks' ? tasksOf(taskable) : [],
        documents: [],
        pendingDocuments: [],
        availableInstitutionsForAttach: [],
        incompleteTasksCount: editor ? 3 : 0,
        readOnly: !editor,
        ...page,
        recordNavigation: editor ? recordNavigation : null,
        ...(!editor ? { files: [], filesCount: 0, documents: [], pendingDocuments: [] } : {}),
      };
    },
  }),
  title: 'Admin/Meetings/Meeting',
  component: ShowMeeting,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Incomplete = meta.story();

export const IncompletePhone = meta.story({ ...phoneStory });

export const VotesMissing = meta.story({ tags: ['variant'], args: { state: 'missing_votes' } });

/** The first item to record starts open; its type and votes are marked without leaving the meeting. */
export const RecordingInTheRow = meta.story({
  tags: ['variant'],
  args: { state: 'incomplete' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('agenda-item-type-voting'));
    await waitFor(() => expect(canvas.getByTestId('vote-decision-positive')).toHaveFocus());
    await userEvent.click(canvas.getByTestId('vote-decision-positive'));
    await userEvent.click(canvas.getByTestId('vote-student_vote-positive'));
    await waitFor(() => expect(canvas.getByTestId('agenda-row-change-votes')).toHaveFocus());
    await waitFor(() => expect(canvasElement.getAnimations({ subtree: true })).toHaveLength(0));
  },
});

export const RecordingInTheRowPhone = meta.story({
  args: { state: 'missing_votes' },
  ...phoneStory,
  tags: ['variant'],
});

/** A refused save keeps the answer in the row and offers another try. */
export const RowNotSaved = meta.story({
  args: { state: 'missing_votes' },
  ...phoneStory,
  tags: ['variant'],
  beforeEach: refuseSaves,
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click((await canvas.findAllByTestId('vote-student_vote-positive'))[0]!);
    await expect(await canvas.findByTestId('save-retry', {}, { timeout: 3000 })).toBeVisible();
    await expect(canvas.getByTestId('vote-student_vote-answer')).toBeVisible();
  },
});

/** Every row open: results, texts and what is missing, two lines each. */
export const RowsOpen = meta.story({
  tags: ['variant'],
  args: { state: 'complete' },
  play: openRows,
});

export const RowsOpenPhone = meta.story({
  args: { state: 'complete' },
  ...phoneStory,
  tags: ['variant'],
  play: openRows,
});

/** Every outcome, one item with two votes among them. */
export const RowsOpenEveryOutcome = meta.story({
  tags: ['variant'],
  args: { state: 'mixed' },
  play: openRows,
});

export const RowsOpenEveryOutcomePhone = meta.story({
  args: { state: 'mixed' },
  ...phoneStory,
  tags: ['variant'],
  play: openRows,
});

export const RowsOpenReader = meta.story({
  tags: ['variant'],
  args: { state: 'mixed', access: 'reader' },
  play: openRows,
});

/** A confirmed outcome is changed on the item's own page. */
export const RowsOpenConfirmed = meta.story({
  tags: ['variant'],
  args: { state: 'confirmed' },
  play: openRows,
});

export const Unconfirmed = meta.story({ tags: ['variant'], args: { state: 'unconfirmed' } });

export const PartlyUnconfirmed = meta.story({
  tags: ['variant'],
  args: { state: 'partly_unconfirmed' },
});

export const PartlyUnconfirmedPhone = meta.story({
  args: { state: 'partly_unconfirmed' },
  ...phoneStory,
  tags: ['variant'],
});

export const Complete = meta.story({ args: { state: 'complete' } });

export const CompletePhone = meta.story({
  args: { state: 'complete' },
  ...phoneStory,
  tags: ['variant'],
});

export const EveryOutcome = meta.story({ tags: ['variant'], args: { state: 'mixed' } });

export const LongAgenda = meta.story({ tags: ['variant'], args: { state: 'long_agenda' } });

export const TimedAgenda = meta.story({ tags: ['variant'], args: { state: 'timed' } });

/** Internal items as a viewer outside the institution lists them. */
export const RedactedItems = meta.story({
  tags: ['variant'],
  args: { state: 'redacted', access: 'reader' },
});

/** Tuščia darbotvarkė turi savo rėmelį po skilčių juosta ir mygtuką klausimui pridėti. */
export const NoAgenda = meta.story({ tags: ['variant'], args: { state: 'no_agenda' } });

export const NoAgendaReader = meta.story({
  tags: ['variant'],
  args: { state: 'no_agenda', access: 'reader' },
});

export const Upcoming = meta.story({ args: { state: 'upcoming' } });

export const UpcomingWithAgenda = meta.story({
  tags: ['variant'],
  args: { state: 'upcoming_ready' },
});

export const Today = meta.story({ tags: ['variant'], args: { state: 'today' } });

/** The time is a placeholder, so only the day shows. */
export const ByEmail = meta.story({ tags: ['variant'], args: { state: 'email' } });

export const InPerson = meta.story({ tags: ['variant'], args: { state: 'in_person' } });

export const NoMeetingType = meta.story({ tags: ['variant'], args: { state: 'untyped' } });

export const LongPast = meta.story({ tags: ['variant'], args: { state: 'far' } });

export const FirstInSeries = meta.story({ tags: ['variant'], args: { state: 'first' } });

export const FirstInSeriesPhone = meta.story({
  args: { state: 'first' },
  ...phoneStory,
  tags: ['variant'],
});

export const OnlyMeeting = meta.story({ tags: ['variant'], args: { state: 'only' } });

export const InactiveInstitution = meta.story({ tags: ['variant'], args: { state: 'inactive' } });

export const NoUploadFolder = meta.story({
  tags: ['variant'],
  args: { state: 'no_folder', tab: 'files' },
});

/** VU SA's own bodies keep their documents on the meeting and may announce it in the calendar. */
export const VusaBody = meta.story({ tags: ['variant'], args: { state: 'internal' } });

export const VusaBodyDraftEvent = meta.story({
  tags: ['variant'],
  args: { state: 'internal_draft' },
});

export const VusaBodyPublishedEvent = meta.story({
  tags: ['variant'],
  args: { state: 'internal_event' },
});

export const JointWithInactive = meta.story({ tags: ['variant'], args: { state: 'joint' } });

export const NoInstitution = meta.story({ tags: ['variant'], args: { state: 'no_institution' } });

export const NoRepresentatives = meta.story({ tags: ['variant'], args: { state: 'nobody' } });

export const OneRepresentative = meta.story({ tags: ['variant'], args: { state: 'one_person' } });

export const ManyRepresentatives = meta.story({
  tags: ['variant'],
  args: { state: 'many_people' },
});

export const ManyRepresentativesPhone = meta.story({
  args: { state: 'many_people' },
  ...phoneStory,
  tags: ['variant'],
});

export const JustCreated = meta.story({ tags: ['variant'], args: { state: 'discard' } });

export const FilesTab = meta.story({ args: { state: 'files', tab: 'files' } });

export const EmptyFilesTab = meta.story({
  tags: ['variant'],
  args: { state: 'in_person', tab: 'files' },
});

export const TasksTab = meta.story({
  tags: ['variant'],
  args: { state: 'complete', tab: 'tasks' },
});

export const DocumentsTab = meta.story({
  tags: ['variant'],
  args: { state: 'internal', tab: 'documents' },
});

export const EmptyDocumentsTab = meta.story({
  tags: ['variant'],
  args: { state: 'internal_draft', tab: 'documents' },
});

export const Reader = meta.story({ args: { state: 'complete', access: 'reader' } });

export const ReaderIncomplete = meta.story({ tags: ['variant'], args: { access: 'reader' } });

export const LongTitle = meta.story({ tags: ['variant'], args: { longTitle: true } });

export const LongTitlePhone = meta.story({
  args: { longTitle: true },
  ...phoneStory,
  tags: ['variant'],
});

/** Pinned, so the accessibility check also reads a record over the winter sky. */
export const WinterBackground = meta.story({ tags: ['variant'], globals: { background: 'snow' } });
