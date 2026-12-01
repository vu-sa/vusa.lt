import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { GoalStatus } from '@/Types/enums';

import ShowGoal from './ShowGoal.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowGoal, {
    states: { planned: 'First status', last: 'Last status' },
    props: (args, title) => ({
      goal: {
        id: 'goal-1', title: { lt: title('Aiškesnė dalykų pasirinkimo tvarka'), en: '' }, description: { lt: 'Studentai tvarkaraščius mato prieš pasirinkdami dalykus.', en: '' }, expected_result: null, evaluation: null,
        status: args.state === 'last' ? Object.values(GoalStatus).at(-1) : Object.values(GoalStatus)[0], is_public: true, tenant: { id: 1, shortname: 'VU SA' }, cadence: { id: 'cadence-1', label: '2026–2027' },
        responsible_duty: { id: 'duty-1', name: 'Akademinių reikalų koordinatorius', holders: ['Ona Onaitė'] }, created_by: null, public_url: null,
      },
      steps: [], problems: [], problemOptions: [], can: { update: isEditor(args), delete: isEditor(args) },
    }),
  }),
  title: 'Record pages/Goal',
};

export default meta;

export const Default: RecordStory = { args: {} };

export const Reader: RecordStory = { args: { access: 'reader' } };
