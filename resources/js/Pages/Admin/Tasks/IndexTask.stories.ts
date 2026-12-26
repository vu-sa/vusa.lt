import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { actionWindowRoutes, completedTask, taskRows } from '@/mocks/adminToolFixtures';
import { people } from '@/mocks/formFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import IndexTask from './IndexTask.vue';

interface Args {
  scope: 'mine' | 'tenant';
  state: 'open' | 'empty';
}

const everyTask = [...taskRows, completedTask];

/** Answers the list's own requests the way `BuildTaskIndexQuery` narrows them. */
const listing = (state: Args['state']) => (_request: unknown, url: URL) => {
  const query = url.searchParams;
  const completion = query.get('completion') ?? 'pending';
  const wanted = (field: string) => [...query.getAll(field), ...query.getAll(`${field}[]`)];
  const isWanted = (field: string, value?: string | null) => wanted(field).length === 0 || wanted(field).includes(value ?? '');
  const search = (query.get('search') ?? '').toLocaleLowerCase('lt');
  const items = state === 'empty'
    ? []
    : everyTask.filter(task => (completion === 'all' || Boolean(task.completed_at) === (completion === 'completed'))
      && (query.get('overdue') !== '1' || task.is_overdue)
      && (query.get('auto') !== '1' || !task.can_be_manually_completed)
      && (query.get('assigned') !== 'me' || task.users?.[0]?.id === people[0]?.id)
      && isWanted('action_type', task.action_type)
      && isWanted('taskable_type', task.taskable_type)
      && task.name.toLocaleLowerCase('lt').includes(search));

  return { data: { items, total: items.length, current_page: 1, last_page: 1, per_page: 20 } };
};

/** One page for a person's own tasks and for every task of the units they look after. */
const meta = preview.type<{ args: Args }>().meta({
  ...adminPage({ routeName: 'tasks.index' }),
  title: 'Admin/Home and account/Task list',
  component: IndexTask as Component,
  globals: { surface: 'admin' },
  argTypes: {
    scope: { control: 'inline-radio', options: ['mine', 'tenant'] },
    state: { control: 'inline-radio', options: ['open', 'empty'] },
  },
  args: { scope: 'mine', state: 'open' },
  render: renderPage<Args>(IndexTask, {
    props: ({ scope, state }) => {
      const data = state === 'open' ? taskRows : [];

      return {
        scope,
        data,
        meta: { total: data.length, per_page: 20, current_page: 1, last_page: 1 },
        linkedTask: null,
        taskCounts: state === 'open'
          ? { pending: 5, overdue: 1, auto: 3, assigned: 2, completed: 1, past_terms: 0 }
          : { pending: 0, overdue: 0, auto: 0, assigned: 0, completed: 0, past_terms: 0 },
        canViewAllTasks: true,
        tenants: scope === 'tenant' ? [{ id: 1, shortname: 'VU SA' }, { id: 3, shortname: 'VU SA MIF' }] : [],
      };
    },
    apiRoutes: ({ state }) => ({ ...actionWindowRoutes, 'admin.tasks.index': listing(state) }),
  }),
});

export default meta;

export const Mine = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(await canvas.findByRole('searchbox'), 'protokol');
    await expect(await canvas.findByText('Įkelti protokolą')).toBeVisible();
  },
});

export const OfTheUnit = meta.story({ args: { scope: 'tenant' } });

export const Empty = meta.story({ args: { state: 'empty' } });

export const Phone = meta.story({ ...phoneStory });
