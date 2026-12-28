import preview from '#storybook/preview';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { GoalStatus } from '@/Types/enums';

import ShowGoal from './ShowGoal.vue';

/**
 * Representatives open this admin record to see who is responsible for a goal, work through its steps and review linked problems.
 * Public readers follow the public goal page.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowGoal, {
    states: {
      planned: 'First status',
      last: 'Last status',
      multiple: 'Multiple responsible members',
    },
    props: (args, title) => ({
      goal: {
        id: 'goal-1',
        title: { lt: title('Aiškesnė dalykų pasirinkimo tvarka'), en: '' },
        description: { lt: 'Studentai tvarkaraščius mato prieš pasirinkdami dalykus.', en: '' },
        expected_result: null,
        evaluation: null,
        status:
          args.state === 'last' ? Object.values(GoalStatus).at(-1) : Object.values(GoalStatus)[0],
        is_public: true,
        tenant: { id: 1, shortname: 'VU SA' },
        cadence: { id: 'cadence-1', label: '2026–2027' },
        responsible_duty: {
          id: 'duty-1',
          name: 'Akademinių reikalų koordinatorius',
          holders:
            args.state === 'multiple'
              ? ['Ona Onaitė', 'Jonas Jonaitis', 'Gabija Petraitė']
              : ['Ona Onaitė'],
        },
        created_by: null,
        public_url: null,
      },
      steps: [],
      problems: [],
      problemOptions: [],
      can: { update: isEditor(args), delete: isEditor(args) },
    }),
  }),
  title: 'Admin/Goals and problems/Goal',
  component: ShowGoal,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Default = meta.story();

export const Reader = meta.story({ args: { access: 'reader' } });

export const MultipleHolders = meta.story({
  tags: ['variant'],
  args: { state: 'multiple', longTitle: true },
});
