import preview from '#storybook/preview';
import {
  handoffAtCentral,
  handoffCase,
  handoffMembers,
  handoffThreadRoutes,
} from '@/mocks/agendaHandoffFixtures';
import { openHandoffThread } from '@/mocks/agendaHandoffStory';
import { staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { phoneStory } from '@/mocks/phoneStory';
import { dayAt } from '@/Pages/Admin/recordPageFixtures';
import {
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { InstitutionScope } from '@/Types/enums';

import ShowPendingAgendaItem from './ShowPendingAgendaItem.vue';

const from = handoffAtCentral.from!;
const waiting = {
  id: handoffCase.facultyItemId,
  status: 'waiting',
  title: handoffCase.title,
  template_schema: staffEvaluationTemplate,
  template_data: handoffCase.data,
  notified_at: handoffCase.facultyMeeting,
  from,
};

const scenarios: Record<string, { label: string; item?: object; upcomingMeeting?: object | null }> =
  {
    waiting: { label: 'Waiting, next meeting planned' },
    no_meeting: { label: 'Waiting, no meeting planned', upcomingMeeting: null },
    dismissed: { label: 'Not to be considered', item: { status: 'dismissed' } },
    revising: {
      label: 'Taken back by the sender',
      item: {
        status: 'revising',
        title: 'Vidinis klausimas',
        template_schema: null,
        template_data: {},
        from: { ...from, decision: null, student_vote: null, student_position: [] },
      },
    },
  };

/**
 * Representatives of the receiving institution open this page to see what was decided and what students think,
 * then add the item to a meeting. Once it is in a meeting, use the agenda item's own record.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowPendingAgendaItem, {
    states: Object.fromEntries(Object.entries(scenarios).map(([key, { label }]) => [key, label])),
    apiRoutes: handoffThreadRoutes,
    props: ({ state }) => ({
      item: { ...waiting, ...scenarios[state]?.item },
      institution: {
        ...handoffCase.central,
        members: handoffMembers.central,
        governance_scope: InstitutionScope.University,
      },
      upcomingMeeting:
        scenarios[state]?.upcomingMeeting === null
          ? null
          : { id: 'meeting-next', start_time: dayAt(6) },
    }),
  }),
  title: 'Admin/Meetings/Waiting agenda item',
  component: ShowPendingAgendaItem,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Waiting = meta.story({ args: { state: 'waiting' } });

export const WaitingPhone = meta.story({ args: { state: 'waiting' }, ...phoneStory });

/** Without a planned meeting the item starts a new one. */
export const NoMeetingPlanned = meta.story({ tags: ['variant'], args: { state: 'no_meeting' } });

export const Conversation = meta.story({ args: { state: 'waiting' }, play: openHandoffThread });

export const Dismissed = meta.story({ args: { state: 'dismissed' } });

/** The sender is changing it: the conversation stays, the result and the name do not. */
export const BeingRevised = meta.story({ args: { state: 'revising' } });
