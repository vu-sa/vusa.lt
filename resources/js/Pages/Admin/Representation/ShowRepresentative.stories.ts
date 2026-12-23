import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { InstitutionActivityStatus } from '@/Types/enums';

import ShowRepresentative from './ShowRepresentative.vue';

const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowRepresentative, {
    states: { attention: 'Needs attention', learning: 'Essential steps pending', fine: 'All good' },
    props: (args, title) => ({
      rep: {
        id: 'user-1',
        name: title('Ona Onaitė'),
        email: 'ona@vusa.lt',
        photo: null,
        termStart: '2026-07-01',
        incoming: false,
        activity: 'month',
        institutions: [{ id: 'institution-1', name: 'VU Senatas', tenant: 'VU SA', status: InstitutionActivityStatus.Healthy, lastMeetingAt: '2026-11-11', nextMeetingAt: null }],
        meetings: { recorded: 3, held: 4 },
        learning: { essentialDone: 2, essentialTotal: 5, allDone: 3, allTotal: 12 },
        attention: args.state === 'attention'
          ? { reason: 'institution_overdue', institution: 'VU Senatas' }
          : args.state === 'learning' ? { reason: 'essentials_not_started', institution: null } : null,
      },
      path: null,
      tasks: { tasks_count: 4, overdue_tasks_count: 1, due_soon_tasks_count: 1 },
      canViewMember: isEditor(args),
    }),
  }),
  title: 'Admin/Record pages/Representative',
  component: ShowRepresentative,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const NeedsAttention = meta.story();

export const EssentialStepsPending = meta.story({ args: { state: 'learning' } });

export const AllGood = meta.story({ args: { state: 'fine' } });
