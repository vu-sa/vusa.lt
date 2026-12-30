import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { actionWindowRoutes, completedTask, laterTask, taskRows } from '@/mocks/adminToolFixtures';
import { people } from '@/mocks/formFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import IndexTask from './IndexTask.vue';

interface Args {
  scope: 'mine' | 'tenant';
  state: 'open' | 'empty' | 'onlyLater';
}

const openRowsFor = (scope: Args['scope']) =>
  scope === 'mine'
    ? taskRows.filter((task) => task.users?.some((user) => user.id === people[0]?.id))
    : taskRows;

const completedRowsFor = (scope: Args['scope']) =>
  scope === 'mine'
    ? [completedTask].filter((task) => task.users?.some((user) => user.id === people[0]?.id))
    : [completedTask];

/** Answers the list's own requests the way `BuildTaskIndexQuery` narrows them. */
const listing = (scope: Args['scope'], state: Args['state']) => (_request: unknown, url: URL) => {
  const query = url.searchParams;
  const completion = query.get('completion') ?? 'pending';
  const wanted = (field: string) => [...query.getAll(field), ...query.getAll(`${field}[]`)];
  const isWanted = (field: string, value?: string | null) =>
    wanted(field).length === 0 || wanted(field).includes(value ?? '');
  const search = (query.get('search') ?? '').toLocaleLowerCase('lt');
  const pool = [...openRowsFor(scope), ...completedRowsFor(scope)];
  const items =
    state !== 'open'
      ? state === 'onlyLater' && query.get('later') === '1'
        ? [laterTask]
        : []
      : pool.filter(
          (task) =>
            (completion === 'all' || Boolean(task.completed_at) === (completion === 'completed')) &&
            (query.get('overdue') !== '1' || task.is_overdue) &&
            (query.get('auto') !== '1' || !task.can_be_manually_completed) &&
            (query.get('assigned') !== 'me' || task.users?.[0]?.id === people[0]?.id) &&
            isWanted('action_type', task.action_type) &&
            isWanted('taskable_type', task.taskable_type) &&
            task.name.toLocaleLowerCase('lt').includes(search),
        );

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
    state: { control: 'inline-radio', options: ['open', 'empty', 'onlyLater'] },
  },
  args: { scope: 'mine', state: 'open' },
  render: renderPage<Args>(IndexTask, {
    props: ({ scope, state }) => {
      const data = state === 'open' ? openRowsFor(scope) : [];
      const completed = state === 'open' ? completedRowsFor(scope) : [];

      return {
        scope,
        data,
        meta: { total: data.length, per_page: 20, current_page: 1, last_page: 1 },
        linkedTask: null,
        taskCounts: {
          pending: data.length,
          overdue: data.filter((task) => task.is_overdue).length,
          auto: data.filter((task) => task.can_be_manually_completed === false).length,
          assigned: data.filter((task) => task.users?.some((user) => user.id === people[0]?.id))
            .length,
          completed: completed.length,
          past_terms: 0,
          later: state === 'onlyLater' ? 1 : 0,
        },
        canViewAllTasks: true,
        tenants:
          scope === 'tenant'
            ? [
                { id: 1, shortname: 'VU SA' },
                { id: 3, shortname: 'VU SA MIF' },
              ]
            : [],
      };
    },
    apiRoutes: ({ scope, state }) => ({
      ...actionWindowRoutes,
      'admin.tasks.index': listing(scope, state),
    }),
  }),
});

export default meta;

export const Mine = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const search = await canvas.findByRole('searchbox');
    await userEvent.type(search, 'protokol');
    await expect(await canvas.findByText('Įkelti protokolą')).toBeVisible();
    await userEvent.clear(search);
    await expect(await canvas.findByText('Užpildyti darbotvarkę')).toBeVisible();
  },
});

export const OfTheUnit = meta.story({ args: { scope: 'tenant' } });

export const Empty = meta.story({ args: { state: 'empty' } });

/** Nothing is due within two weeks; the later task waits behind its filter. */
export const OnlyLater = meta.story({
  args: { state: 'onlyLater' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /Vėlesnės/ }));
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-collection-key]')).toHaveTextContent(
        laterTask.name,
      ),
    );
  },
});

export const Phone = meta.story({ ...phoneStory });
