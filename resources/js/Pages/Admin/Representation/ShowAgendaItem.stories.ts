import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import {
  facultyConfirmation,
  handoffAtCentral,
  handoffCase,
  handoffFromFaculty,
  handoffMembers,
  handoffThreadRoutes,
  positionTexts,
} from '@/mocks/agendaHandoffFixtures';
import { openHandoffThread } from '@/mocks/agendaHandoffStory';
import {
  publicTemplate,
  staffEvaluationTemplate,
  studentRequestTemplate,
} from '@/mocks/agendaTemplates';
import { agendaItemComments } from '@/mocks/commentFixtures';
import { router } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { refuseSaves } from '@/mocks/refusedSave';
import { people, problems } from '@/Pages/Admin/recordPageFixtures';
import {
  isEditor,
  recordPageMeta,
  STORY_MEETING_ID,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { AgendaItemType, GoalStatus, MeetingType } from '@/Types/enums';
import type { MeetingRepresentative, RedactedAgendaItem } from '@/Types/MeetingPage';

import ShowAgendaItem from './ShowAgendaItem.vue';

const representatives = (count: number): MeetingRepresentative[] =>
  people(count).map((person) => ({
    ...person,
    email: null,
    phone: null,
    pronouns: null,
    show_pronouns: false,
  }));

type Outcome = 'positive' | 'negative' | 'neutral' | null;

const vote = (
  order: number,
  decision: Outcome,
  studentVote: Outcome,
  benefit: Outcome,
  overrides: Record<string, unknown> = {},
) => ({
  id: `vote-${order}`,
  is_main: order === 0,
  is_consensus: false,
  title: { lt: order === 0 ? '' : `Alternatyva ${order}`, en: '' },
  note: { lt: '', en: '' },
  decision,
  student_vote: studentVote,
  student_benefit: benefit,
  order,
  ...overrides,
});

interface Scenario {
  label: string;
  item?: Record<string, unknown>;
  page?: Record<string, unknown>;
}

const voting = (votes: unknown[], item: Record<string, unknown> = {}) => ({
  type: AgendaItemType.Voting,
  votes,
  ...item,
});
const filled = {
  description: {
    lt: 'Svarstomi pasirenkamųjų dalykų pakeitimai nuo kitų mokslo metų.\nPakeitimai apima tris programas.',
    en: '',
  },
  student_position: {
    lt: 'Atstovai palaiko pakeitimus, jei studentai apie juos sužinos iki registracijos pradžios.',
    en: '',
  },
  start_time: '13:30',
  end_time: '14:00',
  brought_by_students: true,
};
const goals = [
  {
    id: 'goal-1',
    title: 'Skaidresnis pasirenkamųjų dalykų sąrašas',
    status: GoalStatus.InProgress,
    tenant: 'VU SA',
    can_update: true,
  },
];
const siblings = (count: number) =>
  Array.from({ length: count }, (_, index) => ({
    id: `item-${index + 1}`,
    title: index === 1 ? 'Dėl studijų programos pakeitimų' : `Klausimas ${index + 1}`,
    order: index + 1,
    brought_by_students: false,
    start_time: null,
    end_time: index === 0 ? '13:30' : null,
    missing:
      index === 2
        ? {
            type: 'agenda_item_type_missing',
            agenda_item_id: 'item-3',
            title: 'Klausimas 3',
            position: 3,
          }
        : null,
  }));

/** The staff evaluation both commissions consider: the central one starts with the person only. */
const evaluation = (
  institution: { id: string; name: string },
  startTime: string,
  votes: unknown[],
  position: Partial<typeof positionTexts>,
  handoff: object,
  page: Record<string, unknown> = {},
): Omit<Scenario, 'label'> => {
  const meeting = {
    id: STORY_MEETING_ID,
    title: 'Posėdis',
    start_time: startTime,
    institutions: [institution],
  };

  return {
    item: voting(votes, {
      title: { lt: handoffCase.title, en: '' },
      is_private: true,
      template: staffEvaluationTemplate.key,
      template_data: { ...handoffCase.data, ...position },
      template_schema: staffEvaluationTemplate,
      meeting,
    }),
    page: {
      meetingContext: meeting,
      meetingAgendaTemplateSchemas: [staffEvaluationTemplate],
      handoff,
      ...page,
    },
  };
};
const atFaculty = (state: 'waiting' | 'decided') =>
  evaluation(
    handoffCase.faculty,
    handoffCase.facultyMeeting,
    [vote(0, 'positive', 'positive', 'positive')],
    positionTexts,
    handoffFromFaculty(state),
    { confirmation: facultyConfirmation(true) },
  );

const scenarios = {
  unset: { label: 'No type' },
  informational: { label: 'Informational', item: { type: AgendaItemType.Informational } },
  deferred: { label: 'Deferred', item: { type: AgendaItemType.Deferred } },
  break: {
    label: 'Break',
    item: {
      type: AgendaItemType.Break,
      title: { lt: 'Pertrauka', en: '' },
      start_time: '14:00',
      end_time: '14:15',
    },
  },
  withdrawn: { label: 'Withdrawn', item: { type: AgendaItemType.Withdrawn } },
  not_voted: { label: 'Voting: nothing answered', item: voting([vote(0, null, null, null)]) },
  partly: { label: 'Voting: partly answered', item: voting([vote(0, 'positive', null, null)]) },
  without_benefit: {
    label: 'Voting: student benefit not assessed',
    item: voting([vote(0, 'positive', 'positive', null)]),
  },
  voting: {
    label: 'Voting: students agree',
    item: voting([vote(0, 'positive', 'positive', 'positive')], filled),
  },
  misaligned: {
    label: 'Voting: against the students',
    item: voting([vote(0, 'positive', 'negative', 'negative')]),
  },
  rejected: {
    label: 'Voting: rejected',
    item: voting([vote(0, 'negative', 'negative', 'positive')]),
  },
  neutral: { label: 'Voting: neutral', item: voting([vote(0, 'neutral', 'neutral', 'neutral')]) },
  consensus: {
    label: 'Voting: consensus',
    item: voting([vote(0, 'positive', 'positive', 'positive', { is_consensus: true })]),
  },
  vote_note: {
    label: 'Voting: vote with a question and a note',
    item: voting([
      vote(0, 'positive', 'negative', 'negative', {
        title: { lt: 'Ar tvirtinti programą nuo rudens?', en: '' },
        note: { lt: 'Balsuota slaptai: 9 už, 4 prieš, 1 susilaikė.', en: '' },
      }),
    ]),
  },
  discussion_only: {
    label: 'Voting: only the discussion written',
    item: voting([vote(0, 'positive', 'positive', 'positive')], {
      description: {
        lt: 'Pristatyti programos pakeitimai. Diskutuota dėl praktikos trukmės.',
        en: '',
      },
    }),
  },
  several: {
    label: 'Voting: several votes',
    item: voting([
      vote(0, 'positive', 'positive', 'positive'),
      vote(1, 'negative', 'positive', 'negative'),
      vote(2, null, null, null),
    ]),
  },
  mixed: {
    label: 'Voting: mixed outcomes',
    item: voting([
      vote(0, 'positive', 'positive', 'positive', { is_main: false }),
      vote(1, 'positive', 'negative', 'negative'),
    ]),
  },
  internal: {
    label: 'Internal body: accepted',
    item: voting([vote(0, 'positive', null, null)]),
    page: { requiresStudentPerspective: false },
  },
  internal_rejected: {
    label: 'Internal body: rejected',
    item: voting([vote(0, 'negative', null, null)]),
    page: { requiresStudentPerspective: false },
  },
  filled: {
    label: 'Everything filled',
    item: voting([vote(0, 'positive', 'positive', 'positive')], filled),
    page: {
      commentsCount: 2,
      problems: problems.slice(0, 2),
      goalsExperiment: true,
      goalLinks: { goals, options: [] },
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.lt' },
    },
  },
  time: {
    label: 'Time span (< 1 h)',
    item: { type: AgendaItemType.Informational, start_time: '13:30', end_time: '14:00' },
  },
  time_long: {
    label: 'Time span (≥ 1 h)',
    item: { type: AgendaItemType.Informational, start_time: '13:00', end_time: '15:00' },
  },
  time_start_only: {
    label: 'Start time only',
    item: { type: AgendaItemType.Informational, start_time: '13:30', end_time: null },
  },
  raised: {
    label: 'Raised by students',
    item: { type: AgendaItemType.Informational, brought_by_students: true },
  },
  one_person: {
    label: 'One representative',
    item: { type: AgendaItemType.Informational },
    page: { representatives: representatives(1) },
  },
  nobody: {
    label: 'No representatives',
    item: { type: AgendaItemType.Informational },
    page: { representatives: [] },
  },
  problems: {
    label: 'Linked problems',
    item: { type: AgendaItemType.Informational },
    page: { problems },
  },
  goals_empty: {
    label: 'Goals pilot: none linked',
    item: { type: AgendaItemType.Informational },
    page: { goalsExperiment: true, goalLinks: { goals: [], options: goals } },
  },
  goals: {
    label: 'Goals pilot: linked',
    item: { type: AgendaItemType.Informational },
    page: { goalsExperiment: true, goalLinks: { goals, options: [] } },
  },
  comments: {
    label: 'With comments',
    item: { type: AgendaItemType.Informational },
    page: { commentsCount: 2 },
  },
  public: {
    label: 'Public',
    item: { type: AgendaItemType.Informational },
    page: { publicVisibility: { mode: 'public_page', url: 'https://www.vusa.lt' } },
  },
  calendar_event: {
    label: 'Public through an event',
    item: { type: AgendaItemType.Informational },
    page: { publicVisibility: { mode: 'calendar_event', url: 'https://www.vusa.lt' } },
  },
  internal_item: {
    label: 'Internal item of a public meeting',
    item: { type: AgendaItemType.Informational, is_private: true },
    page: { publicVisibility: { mode: 'public_page', url: 'https://www.vusa.lt' } },
  },
  private: { label: 'Redacted' },
  first: {
    label: 'First item',
    item: { id: 'item-1', order: 1, title: { lt: 'Darbotvarkės tvirtinimas', en: '' } },
  },
  last: {
    label: 'Last item',
    item: { id: 'item-3', order: 3, title: { lt: 'Kiti klausimai', en: '' } },
  },
  only: {
    label: 'Only item',
    item: { id: 'item-1', order: 1 },
    page: { siblingAgendaItems: siblings(1) },
  },
  many: { label: 'Item 2 of 24', page: { siblingAgendaItems: siblings(24) } },
  suggested_template: {
    label: 'Ordinary, but its title fits a template',
    item: { title: { lt: 'Dėl užsienio kalbos dalyko įskaitymo', en: '' }, is_private: false },
    page: { meetingAgendaTemplateSchemas: [studentRequestTemplate] },
  },
  templated: {
    label: 'Filled in from a template',
    item: voting([vote(0, 'positive', 'negative', null)], {
      title: { lt: 'Minerva Makgonagal — profesorius (atestacija)', en: '' },
      is_private: true,
      template: staffEvaluationTemplate.key,
      description: { lt: 'Kandidatas dėsto tris dalykus.', en: '' },
      template_data: {
        procedure: 'attestation',
        position: 'Profesorius',
        full_name: 'Minerva Makgonagal',
        student_opinion: 'Studentai prašė daugiau grįžtamojo ryšio.',
        evaluation_form_notes: positionTexts.evaluation_form_notes,
      },
      template_schema: staffEvaluationTemplate,
    }),
    page: { meetingAgendaTemplateSchemas: [staffEvaluationTemplate, publicTemplate] },
  },
  ready_to_confirm: {
    label: 'Accepted, not confirmed yet',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'positive', 'positive')],
      positionTexts,
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: facultyConfirmation(false) },
    ),
  },
  ready_without_position: {
    label: 'Ready, student position empty',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'positive', 'positive')],
      {},
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: facultyConfirmation(false) },
    ),
  },
  half_written: {
    label: 'Student position half written',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'positive', null)],
      {
        student_opinion: positionTexts.student_opinion,
        evaluation_form_notes: positionTexts.evaluation_form_notes,
      },
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: facultyConfirmation(false) },
    ),
  },
  reasons_missing: {
    label: 'Students against, position empty',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'negative', 'negative')],
      {},
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: facultyConfirmation(false) },
    ),
  },
  ready_rejected: {
    label: 'Rejected, not confirmed yet',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'negative', 'negative', 'positive')],
      { student_opinion: 'Studentai prašė daugiau grįžtamojo ryšio.' },
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: { ...facultyConfirmation(false), passes_to: [], if_adopted: [] } },
    ),
  },
  ready_nobody_told: {
    label: 'Ready, nobody to notify, last item of the agenda',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'positive', 'positive')],
      positionTexts,
      { here: handoffMembers.faculty, from: null, to: [] },
      {
        confirmation: {
          ...facultyConfirmation(false),
          passes_to: [
            {
              institution: handoffCase.central.name,
              members: handoffMembers.central,
              recipients: [],
              already_notified: false,
            },
          ],
          completes_agenda: {
            recipients: facultyConfirmation(false).passes_to[0]!.recipients,
            followers: 3,
          },
        },
      },
    ),
  },
  ready_all_told: {
    label: 'Ready, every member of the next body will be notified',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, 'positive', 'positive', 'positive')],
      positionTexts,
      { here: handoffMembers.faculty, from: null, to: [] },
      {
        confirmation: {
          ...facultyConfirmation(false),
          passes_to: [
            {
              institution: handoffCase.central.name,
              members: handoffMembers.central,
              recipients: handoffMembers.central,
              already_notified: false,
            },
          ],
        },
      },
    ),
  },
  details_missing: {
    label: 'Next body known before the vote, details missing',
    ...evaluation(
      handoffCase.faculty,
      handoffCase.facultyMeeting,
      [vote(0, null, null, null)],
      {},
      { here: handoffMembers.faculty, from: null, to: [] },
      { confirmation: { ...facultyConfirmation(false), ready: false, passes_to: [] } },
    ),
  },
  unlikely_benefit: {
    label: 'Voting: against the students, benefit open',
    item: voting([vote(0, 'positive', 'negative', null)]),
  },
  passed_on: { label: 'Accepted, waiting at the next body', ...atFaculty('waiting') },
  passed_on_decided: { label: 'Accepted, decided by the next body', ...atFaculty('decided') },
  considered_before: {
    label: 'Considered by another body before',
    ...evaluation(
      handoffCase.central,
      handoffCase.centralMeeting,
      [vote(0, null, null, null)],
      {},
      handoffAtCentral,
      {
        confirmation: {
          ...facultyConfirmation(false),
          ready: false,
          passes_to: [],
          if_adopted: [],
        },
      },
    ),
  },
  context: {
    label: 'With former text, problems and goals',
    ...evaluation(
      handoffCase.central,
      handoffCase.centralMeeting,
      [vote(0, 'positive', 'positive', 'positive')],
      positionTexts,
      {
        here: handoffMembers.central,
        from: handoffAtCentral.from,
        to: handoffFromFaculty('waiting').to,
      },
      {
        problems: problems.slice(0, 2),
        goalsExperiment: true,
        goalLinks: { goals, options: [] },
        confirmation: facultyConfirmation(true),
      },
    ),
    item: {
      ...evaluation(
        handoffCase.central,
        handoffCase.centralMeeting,
        [vote(0, 'positive', 'positive', 'positive')],
        positionTexts,
        handoffAtCentral,
      ).item,
      description: { lt: 'Anksčiau įrašytas aprašymas prieš pasirenkant šabloną.', en: '' },
    },
  },
  cannot_delete: {
    label: 'May edit, not delete',
    item: { type: AgendaItemType.Informational },
    page: { abilities: { update: true, delete: false } },
  },
} satisfies Record<string, Scenario>;

const JOINT = 'joint';

/**
 * Representatives open this admin record to work on one agenda item, record its outcome or follow a handoff.
 * Use the meeting record to review the agenda as a whole.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowAgendaItem, {
    states: {
      ...Object.fromEntries(Object.entries(scenarios).map(([key, { label }]) => [key, label])),
      [JOINT]: 'Joint meeting',
    },
    apiRoutes: { ...handoffThreadRoutes, ...agendaItemComments },
    props: (args, title) => {
      const scenario: Scenario = scenarios[args.state as keyof typeof scenarios] ?? { label: '' };
      const editor = isEditor(args);
      const meeting = {
        id: STORY_MEETING_ID,
        title: 'Posėdis',
        start_time: '2026-11-27T11:00:00Z',
        institutions: [
          { id: 'institution-1', name: 'VU Senato Studijų komitetas' },
          ...(args.state === JOINT
            ? [{ id: 'institution-2', name: 'VU Matematikos ir informatikos fakulteto taryba' }]
            : []),
        ],
      };

      if (args.state === 'private') {
        const agendaItem = {
          id: 'item-2',
          order: 2,
          is_private: true,
          is_redacted: true,
          title: 'Vidinis klausimas',
        } satisfies Omit<RedactedAgendaItem, 'can'>;
        const publicSiblings = siblings(3).map(
          ({ id, order, title, brought_by_students, start_time, end_time }) => ({
            id,
            order,
            title,
            brought_by_students,
            start_time,
            end_time,
            meeting_id: meeting.id,
            type: AgendaItemType.Informational,
            is_private: false,
            description: null,
            student_position: null,
            main_vote: null,
            votes: [],
          }),
        );

        return {
          agendaItem,
          siblingAgendaItems: [publicSiblings[0]!, agendaItem, publicSiblings[2]!],
          meetingContext: {
            id: meeting.id,
            title: meeting.title,
            start_time: meeting.start_time,
            type: MeetingType.Remote,
          },
          readOnly: true,
          isRedacted: true,
          abilities: { update: false, delete: false },
        };
      }

      return {
        agendaItem: {
          id: 'item-2',
          meeting_id: meeting.id,
          title: { lt: title('Dėl studijų programos pakeitimų'), en: '' },
          order: 2,
          brought_by_students: false,
          is_private: false,
          type: null,
          description: { lt: '', en: '' },
          student_position: { lt: '', en: '' },
          public_title: { lt: '', en: '' },
          start_time: null,
          end_time: null,
          votes: [],
          created_at: '2026-11-20T09:00:00Z',
          updated_at: '2026-11-27T15:00:00Z',
          meeting,
          ...scenario.item,
        },
        siblingAgendaItems: siblings(3),
        representatives: representatives(4),
        publicVisibility: { mode: 'internal', url: null },
        problems: [],
        readOnly: !editor,
        isRedacted: false,
        meetingContext: meeting,
        ...scenario.page,
        abilities: editor
          ? (scenario.page?.abilities ?? { update: true, delete: true })
          : { update: false, delete: false },
      };
    },
  }),
  title: 'Admin/Meetings/Agenda item',
  component: ShowAgendaItem,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

/** The type is missing, so the page starts by asking for it. */
export const WithoutType = meta.story();

/** The type moves above the title and the votes open in its place, with the first one ready to press. */
export const ChoosingType = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('agenda-item-type-voting'));
    await waitFor(() => expect(canvas.getByTestId('vote-decision-positive')).toHaveFocus());
    await expect(canvas.queryByTestId('agenda-item-type-voting')).toBeNull();
    await waitFor(() => expect(canvasElement.getAnimations({ subtree: true })).toHaveLength(0));
  },
});

/** Its body offers templates and this item uses one. */
export const Templated = meta.story({ tags: ['variant'], args: { state: 'templated' } });

export const ReadyToConfirm = meta.story({ args: { state: 'ready_to_confirm' } });

export const ReadyWithoutPosition = meta.story({
  tags: ['variant'],
  args: { state: 'ready_without_position' },
});

/** Two of four texts written; the empty ones stay listed. */
export const PositionHalfWritten = meta.story({ args: { state: 'half_written' } });

export const PositionHalfWrittenPhone = meta.story({
  args: { state: 'half_written' },
  ...phoneStory,
  tags: ['variant'],
});

/** One tap turns a field into a text area that saves by itself. */
export const WritingPosition = meta.story({
  tags: ['variant'],
  args: { state: 'half_written' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('position-edit-student_grounds'));
    const field = await canvas.findByRole('textbox', { name: 'Studentų argumentai' });
    await expect(field).toHaveFocus();
    await userEvent.type(field, 'Apklausoje 4,6 iš 5.');
    await expect(canvas.getByTestId('position-progress')).toHaveTextContent('3 / 4');
    await userEvent.click(canvas.getByTestId('position-done'));
    await expect(await canvas.findByTestId('position-edit-student_grounds')).toHaveFocus();
  },
});

/** Students voted against, so the page asks for their reasons. */
export const ReasonsMissing = meta.story({ tags: ['variant'], args: { state: 'reasons_missing' } });

/** A change would take the confirmation back, so it is asked first. */
export const ChangingConfirmed = meta.story({
  tags: ['variant'],
  args: { state: 'passed_on' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(
      await within(canvasElement).findByTestId('position-edit-student_opinion'),
    );
    const question = await screen.findByRole('alertdialog', {
      name: 'Pakeitus duomenis reikės patvirtinti iš naujo',
    });
    await waitFor(() => expect(question).toBeVisible());
  },
});

/** An answer changed on a confirmed item asks the same question; the focus then stays in its row. */
export const ChangingConfirmedVote = meta.story({
  tags: ['variant'],
  args: { state: 'passed_on' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('vote-decision-answer'));
    await expect(canvas.getByTestId('vote-decision-positive')).toHaveFocus();
    await userEvent.click(canvas.getByTestId('vote-decision-negative'));
    const question = await screen.findByRole('alertdialog', {
      name: 'Pakeitus duomenis reikės patvirtinti iš naujo',
    });
    await userEvent.click(within(question).getByRole('button', { name: 'Taisyti' }));
    await expect(await canvas.findByTestId('vote-decision-answer')).toHaveTextContent('Nepriimtas');
  },
});

/** The two texts of an ordinary item, each written in its own row with its hint under the field. */
export const WritingDiscussion = meta.story({
  tags: ['variant'],
  args: { state: 'not_voted' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('position-edit-description'));
    const field = await canvas.findByRole('textbox', { name: 'Svarstymo eiga' });
    await expect(field).toHaveFocus();
    await expect(field).toHaveAccessibleDescription(/Kas pristatyta/);
    await userEvent.type(field, 'Pristatyti pakeitimai.');
    await expect(canvas.getByTestId('position-edit-student_position')).toBeVisible();
  },
});

export const OnlyDiscussionWritten = meta.story({
  tags: ['variant'],
  args: { state: 'discussion_only' },
});

export const OnlyDiscussionWrittenReader = meta.story({
  tags: ['variant'],
  args: { state: 'discussion_only', access: 'reader' },
});

/** The vote's own question and note; both are edited in "Tvarkyti balsavimus". */
export const VoteWithNote = meta.story({ tags: ['variant'], args: { state: 'vote_note' } });

export const VoteWithNotePhone = meta.story({
  args: { state: 'vote_note' },
  ...phoneStory,
  tags: ['variant'],
});

export const VoteWithNoteReader = meta.story({
  tags: ['variant'],
  args: { state: 'vote_note', access: 'reader' },
});

export const ManagingVotes = meta.story({
  tags: ['variant'],
  args: { state: 'vote_note' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(await within(canvasElement).findByTestId('agenda-item-votes-menu'));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Tvarkyti balsavimus' }));
    await expect(await screen.findByRole('textbox', { name: 'Pastaba' })).toHaveValue(
      'Balsuota slaptai: 9 už, 4 prieš, 1 susilaikė.',
    );
  },
});

/** Changing the type later offers every type as a full card. */
export const ChangingType = meta.story({
  tags: ['variant'],
  args: { state: 'voting' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(await within(canvasElement).findByTestId('agenda-item-change-type'));
    const dialog = await screen.findByRole('dialog', { name: 'Klausimo tipas' });
    await waitFor(() =>
      expect(within(dialog).getByTestId('agenda-item-type-voting')).toBeVisible(),
    );
    await expect(within(dialog).getByTestId('agenda-item-type-voting')).toHaveAttribute(
      'aria-pressed',
      'true',
    );
  },
});

/** The save was refused: the answer stays and can be sent again. */
export const NotSaved = meta.story({
  tags: ['variant'],
  args: { state: 'not_voted' },
  beforeEach: refuseSaves,
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('vote-decision-positive'));
    await expect(await canvas.findByTestId('save-retry', {}, { timeout: 4000 })).toBeVisible();
    await expect(canvas.getByTestId('vote-decision-answer')).toHaveTextContent('Priimtas');
  },
});

/** Leaving with an answer the server refused asks first. */
export const LeavingUnsaved = meta.story({
  tags: ['variant'],
  args: { state: 'not_voted' },
  beforeEach: refuseSaves,
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('vote-decision-positive'));
    await canvas.findByTestId('save-retry', {}, { timeout: 4000 });
    router.__triggerBefore({
      detail: { visit: { method: 'get', url: new URL('/mano', window.location.origin) } },
      preventDefault: () => {},
    });
    const question = await screen.findByRole('alertdialog', { name: 'Išeiti neišsaugojus?' });
    await waitFor(() =>
      expect(within(question).getByRole('button', { name: 'Likti' })).toBeVisible(),
    );
  },
});

/** The suggestion opens the form already filled in; closing it changes nothing. */
export const SuggestedTemplate = meta.story({
  tags: ['variant'],
  args: { state: 'suggested_template' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const suggestion = { name: 'Naudoti šabloną „Studento prašymas“' };
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', suggestion));
    const dialog = await screen.findByRole('dialog', { name: 'Redaguoti klausimą' });
    await waitFor(() => expect(within(dialog).getByLabelText(/Ko prašoma/)).toBeVisible());
    await expect(within(dialog).getByLabelText(/Ko prašoma/)).toHaveValue('course_credit');
    await expect(within(dialog).getByLabelText(/Kas įskaitoma/)).toHaveValue('');
    await expect(within(dialog).getByTestId('current-agenda-title')).toHaveTextContent(
      'Dėl užsienio kalbos dalyko įskaitymo',
    );
    await userEvent.click(within(dialog).getByRole('button', { name: 'Atšaukti' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    await expect(canvas.getByRole('button', suggestion)).toBeVisible();
  },
});

/** Another template, or none, can be chosen later. */
export const ChangingTemplate = meta.story({
  tags: ['variant'],
  args: { state: 'templated' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(
      await within(canvasElement).findByRole('button', { name: 'Daugiau veiksmų' }),
    );
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Keisti šabloną' }));
    const dialog = await screen.findByRole('dialog', { name: 'Keisti šabloną' });
    await waitFor(() => expect(within(dialog).getByTestId('agenda-template-budget')).toBeVisible());
    await expect(within(dialog).getByTestId('agenda-template-staff_evaluation')).toHaveAttribute(
      'aria-pressed',
      'true',
    );
  },
});

export const VotingHelp = meta.story({
  tags: ['variant'],
  args: { state: 'voting' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Pagalba' }));
    await waitFor(async () =>
      expect(
        await screen.findByRole('dialog', { name: 'Kaip pildyti balsavimo duomenis' }),
      ).toBeVisible(),
    );
  },
});

export const WithComments = meta.story({
  tags: ['variant'],
  args: { state: 'comments' },
  play: async ({ canvasElement }) => {
    await expect(
      await within(canvasElement).findByText('Ne, tik įstojusiems nuo kito rudens.'),
    ).toBeVisible();
  },
});

/** What vusa.lt shows of the item and what it does not. */
export const VisibilityExplained = meta.story({
  tags: ['variant'],
  args: { state: 'public' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(
      await within(canvasElement).findByTestId('agenda-item-visibility-explain'),
    );
    await waitFor(async () => expect(await screen.findByRole('dialog')).toBeVisible());
  },
});

export const NotesPhone = meta.story({
  args: { state: 'voting' },
  ...phoneStory,
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(await within(canvasElement).findByRole('button', { name: 'Pastabos' }));
    await waitFor(async () =>
      expect(await screen.findByRole('dialog', { name: 'Pastabos' })).toBeVisible(),
    );
  },
});

export const PositionReader = meta.story({
  tags: ['variant'],
  args: { state: 'half_written', access: 'reader' },
});

export const ReadyToConfirmPhone = meta.story({
  args: { state: 'ready_to_confirm' },
  ...phoneStory,
});

/** Nothing is passed on, but the recording still has to be confirmed. */
export const NobodyToNotify = meta.story({
  tags: ['variant'],
  args: { state: 'ready_nobody_told' },
});

/** The members already stand by the name, so the notice does not repeat them. */
export const AllMembersNotified = meta.story({
  tags: ['variant'],
  args: { state: 'ready_all_told' },
});

/** The next body is named before the vote, and each missing part links to its place. */
export const BeforeTheVote = meta.story({ tags: ['variant'], args: { state: 'details_missing' } });

/** Both commissions read and write this conversation; the item's own comments stay apart. */
export const SharedThread = meta.story({
  tags: ['variant'],
  args: { state: 'passed_on_decided' },
  play: openHandoffThread,
});

/** Nothing said yet: one tap opens the conversation. */
export const AskTheNextBody = meta.story({
  tags: ['variant'],
  args: { state: 'passed_on' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Pradėti pokalbį' }));
    await expect(await canvas.findByTestId('composer-launcher')).toBeVisible();
  },
});

/** "Palanku" goes against the result, so the first tap asks and the second one records it. */
export const UnlikelyBenefit = meta.story({
  tags: ['variant'],
  args: { state: 'unlikely_benefit' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('vote-student_benefit-positive'));
    await expect(canvas.queryByTestId('vote-student_benefit-answer')).toBeNull();
    await userEvent.click(canvas.getByTestId('vote-student_benefit-positive'));
    await expect(await canvas.findByTestId('vote-student_benefit-answer')).toBeVisible();
  },
});

export const RejectedReadyToConfirm = meta.story({
  tags: ['variant'],
  args: { state: 'ready_rejected' },
});

export const PassedOn = meta.story({ tags: ['variant'], args: { state: 'passed_on' } });

export const PassedOnDecided = meta.story({
  tags: ['variant'],
  args: { state: 'passed_on_decided' },
});

export const ConsideredBefore = meta.story({
  tags: ['variant'],
  args: { state: 'considered_before' },
});

export const ConsideredBeforePhone = meta.story({
  args: { state: 'considered_before' },
  ...phoneStory,
  tags: ['variant'],
});

/** Problems, goals and texts from before the template follow the item's own parts. */
export const RelatedParts = meta.story({ tags: ['variant'], args: { state: 'context' } });

export const WithoutTypePhone = meta.story({ ...phoneStory, tags: ['variant'] });

export const Informational = meta.story({ tags: ['variant'], args: { state: 'informational' } });

export const Deferred = meta.story({ tags: ['variant'], args: { state: 'deferred' } });

export const Break = meta.story({ tags: ['variant'], args: { state: 'break' } });

export const Withdrawn = meta.story({ tags: ['variant'], args: { state: 'withdrawn' } });

export const NotVoted = meta.story({ tags: ['variant'], args: { state: 'not_voted' } });

export const PartlyAnswered = meta.story({ tags: ['variant'], args: { state: 'partly' } });

/** Complete without the optional student benefit, which can be added and taken back. */
export const WithoutBenefit = meta.story({
  tags: ['variant'],
  args: { state: 'without_benefit' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const row = within(await within(canvasElement).findByTestId('vote-row-student_benefit'));
    await userEvent.click(row.getByRole('button', { name: 'Palanku' }));
    await userEvent.click(row.getByRole('button', { name: /Keisti/ }));
    await userEvent.click(row.getByRole('button', { name: 'Išvalyti' }));
    await expect(row.getByRole('button', { name: 'Palanku' })).toHaveAttribute(
      'aria-pressed',
      'false',
    );
  },
});

export const WithoutBenefitPhone = meta.story({
  args: { state: 'without_benefit' },
  ...phoneStory,
  tags: ['variant'],
});

/** A reader sees no row for a benefit nobody assessed. */
export const WithoutBenefitReader = meta.story({
  tags: ['variant'],
  args: { state: 'without_benefit', access: 'reader' },
});

export const Voting = meta.story({ tags: ['variant'], args: { state: 'voting' } });

export const AgainstTheStudents = meta.story({ tags: ['variant'], args: { state: 'misaligned' } });

export const Rejected = meta.story({ tags: ['variant'], args: { state: 'rejected' } });

export const Neutral = meta.story({ tags: ['variant'], args: { state: 'neutral' } });

export const Consensus = meta.story({ tags: ['variant'], args: { state: 'consensus' } });

export const SeveralVotes = meta.story({ tags: ['variant'], args: { state: 'several' } });

export const MixedOutcomes = meta.story({ tags: ['variant'], args: { state: 'mixed' } });

/** VU SA's own bodies record the outcome only, without a student position. */
export const InternalBody = meta.story({ tags: ['variant'], args: { state: 'internal' } });

export const InternalBodyRejected = meta.story({
  tags: ['variant'],
  args: { state: 'internal_rejected' },
});

/** Nothing left to add: only the type button stays in the row. */
export const EverythingFilled = meta.story({ args: { state: 'filled' } });

export const EverythingFilledPhone = meta.story({
  args: { state: 'filled' },
  ...phoneStory,
  tags: ['variant'],
});

export const TimeSet = meta.story({ tags: ['variant'], args: { state: 'time' } });

export const TimeSpanHours = meta.story({ tags: ['variant'], args: { state: 'time_long' } });

export const StartTimeOnly = meta.story({ tags: ['variant'], args: { state: 'time_start_only' } });

export const RaisedByStudents = meta.story({ tags: ['variant'], args: { state: 'raised' } });

export const OneRepresentative = meta.story({ tags: ['variant'], args: { state: 'one_person' } });

export const NoRepresentatives = meta.story({ tags: ['variant'], args: { state: 'nobody' } });

export const LinkedProblems = meta.story({ tags: ['variant'], args: { state: 'problems' } });

/** The most buttons the row can hold. */
export const GoalsPilotEmpty = meta.story({ tags: ['variant'], args: { state: 'goals_empty' } });

export const GoalsPilotLinked = meta.story({ tags: ['variant'], args: { state: 'goals' } });

export const Public = meta.story({ tags: ['variant'], args: { state: 'public' } });

export const PublicThroughEvent = meta.story({
  tags: ['variant'],
  args: { state: 'calendar_event' },
});

export const InternalItem = meta.story({ tags: ['variant'], args: { state: 'internal_item' } });

export const Redacted = meta.story({
  tags: ['variant'],
  args: { state: 'private', access: 'reader' },
});

export const JointMeeting = meta.story({ tags: ['variant'], args: { state: JOINT } });

export const FirstItem = meta.story({ tags: ['variant'], args: { state: 'first' } });

export const LastItem = meta.story({ tags: ['variant'], args: { state: 'last' } });

export const OnlyItem = meta.story({ tags: ['variant'], args: { state: 'only' } });

export const ManyItems = meta.story({ tags: ['variant'], args: { state: 'many' } });

export const CannotDelete = meta.story({ tags: ['variant'], args: { state: 'cannot_delete' } });

export const Reader = meta.story({ args: { state: 'voting', access: 'reader' } });

export const ReaderWithoutType = meta.story({ tags: ['variant'], args: { access: 'reader' } });

export const LongTitle = meta.story({ tags: ['variant'], args: { longTitle: true } });

export const LongTitlePhone = meta.story({
  args: { longTitle: true },
  ...phoneStory,
  tags: ['variant'],
});
