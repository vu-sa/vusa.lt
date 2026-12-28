import preview from '#storybook/preview';
import { cadences, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { GoalStatus } from '@/Types/enums';

import GoalForm from './GoalForm.vue';

const statuses = [
  { value: GoalStatus.Planned, label: 'Suplanuotas' },
  { value: GoalStatus.InProgress, label: 'Vykdomas' },
  { value: GoalStatus.Achieved, label: 'Pasiektas' },
  { value: GoalStatus.NotAchieved, label: 'Nepasiektas' },
  { value: GoalStatus.Dropped, label: 'Atsisakyta' },
];

/** A unit’s goal for a term. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Goals and problems/Goal form',
  component: GoalForm,
  globals: { surface: 'admin' },
  args: {
    goal: {
      id: 'goal-1',
      title: text('Daugiau vietų bibliotekoje', 'More library seats'),
      description: text('Per sesiją vietų neužtenka.'),
      expected_result: text('Papildoma skaitykla sesijos metu.'),
      evaluation: text(),
      tenant_id: 3,
      cadence_id: 'cadence-1',
      responsible_duty_id: 'duty-1',
      status: GoalStatus.InProgress,
      is_public: true,
      ...timestamps,
    },
    tenants,
    cadences,
    statuses,
    duties: [{ id: 'duty-1', name: 'Pirmininkas', institution: 'VU SA MIF', tenant_id: 3 }],
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    goal: null,
    enableDelete: false,
  },
});

export const Edit = meta.story();
