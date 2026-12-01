import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { InstitutionActivityStatus } from '@/Types/enums';

import ShowRepresentative from './ShowRepresentative.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowRepresentative, {
    states: { attention: 'Needs attention', fine: 'All good' },
    props: (args, title) => ({
      rep: {
        id: 'user-1', name: title('Ona Onaitė'), email: 'ona@vusa.lt', photo: null, termStart: '2026-07-01', incoming: false, activity: 'month',
        institutions: [{ id: 'institution-1', name: 'VU Senatas', tenant: 'VU SA', status: InstitutionActivityStatus.Healthy, lastMeetingAt: '2026-11-11', nextMeetingAt: null }],
        meetings: { recorded: 3, held: 4 }, learning: { essentialDone: 2, essentialTotal: 5, allDone: 3, allTotal: 12 },
        attention: args.state === 'attention' ? { reason: 'essentials_not_started', institution: 'VU Senatas' } : null,
      },
      path: null, tasks: { tasks_count: 4, overdue_tasks_count: 1, due_soon_tasks_count: 1 }, canViewMember: isEditor(args),
    }),
  }),
  title: 'Record pages/Representative',
};

export default meta;

export const NeedsAttention: RecordStory = { args: {} };

export const AllGood: RecordStory = { args: { state: 'fine' } };
