import preview from '#storybook/preview';
import { people, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import ProblemForm from './ProblemForm.vue';

/** A problem students raised, and how it was solved. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Goals and problems/Problem form',
  component: ProblemForm,
  globals: { surface: 'admin' },
  args: {
    problem: {
      id: 'problem-1',
      title: text('Trūksta vietų bibliotekoje', 'Not enough library seats'),
      description: text('Per sesiją nebelieka laisvų vietų.'),
      solution: text(),
      steps_taken: text(),
      tenant_id: 3,
      responsible_user_id: 'user-1',
      occurred_at: '2026-10-05',
      resolved_at: null,
      status: 'open',
      categories: [{ id: 1, name: 'Infrastruktūra' }],
      institutions: [{ id: 'inst-1', name: 'MIF taryba' }],
      ...timestamps,
    },
    tenants: tenants as never,
    categories: [
      { id: 1, name: 'Infrastruktūra' },
      { id: 2, name: 'Studijų kokybė' },
    ] as never,
    initialResponsibleUser: people[0],
    institutions: [{ id: 'inst-1', name: 'MIF taryba' }] as never,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    problem: {
      title: text(),
      description: text(),
      solution: text(),
      steps_taken: text(),
      tenant_id: null,
      responsible_user_id: null,
      occurred_at: '',
      resolved_at: null,
      status: 'open',
      categories: [],
      institutions: [],
    },
    initialResponsibleUser: null,
    rememberKey: 'CreateProblem',
    enableDelete: false,
  },
});

export const Edit = meta.story();
