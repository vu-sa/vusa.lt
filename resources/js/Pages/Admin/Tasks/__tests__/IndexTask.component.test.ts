import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import type { TaskDisplayData } from '@/Composables/useTaskPresentation';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import IndexTask from '../IndexTask.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

/** The collection shell is covered by its own suite; here it only hands over its slots and events. */
const CollectionPageStub = {
  name: 'CollectionPage',
  props: ['source', 'quickFilters', 'title', 'eyebrow', 'view', 'rowActions'],
  emits: ['quickFilter'],
  template: `
    <div>
      <div data-testid="actions"><slot name="actions" /></div>
      <div v-for="item in source.items.value" :key="item.id" data-testid="row"><slot name="row" :item="item" :actions="rowActions?.(item) ?? []" :view="view ?? 'rows'" /></div>
    </div>
  `,
};

const task = (overrides: Partial<TaskDisplayData> = {}): TaskDisplayData => ({
  id: 'task-1',
  name: 'Įkelti protokolą',
  taskable_type: 'meeting',
  taskable_id: 'meeting-1',
  taskable: { id: 'meeting-1', name: 'Senato posėdis' },
  completed_at: null,
  can_be_manually_completed: true,
  ...overrides,
});

const counts = {
  pending: 4,
  overdue: 2,
  auto: 1,
  assigned: 3,
  completed: 5,
  past_terms: 0,
  later: 0,
};

const mountPage = (props: Record<string, unknown> = {}) =>
  mount(IndexTask, {
    props: {
      scope: 'mine',
      data: [task()],
      meta: { total: 1, per_page: 50, current_page: 1, last_page: 1 },
      taskCounts: counts,
      canViewAllTasks: false,
      tenants: [],
      ...props,
    },
    global: { stubs: { ...commonStubs, CollectionPage: CollectionPageStub } },
  });

const quickFilterLabels = (wrapper: ReturnType<typeof mount>) =>
  (wrapper.findComponent(CollectionPageStub).props('quickFilters') as { label: string }[]).map(
    (filter) => filter.label,
  );

describe('IndexTask', () => {
  it('offers the way to all tasks only on the personal list of a user who may read them', () => {
    expect(mountPage().find('[data-testid="actions"] a').exists()).toBe(false);
    expect(mountPage({ canViewAllTasks: true }).find('[data-testid="actions"] a').text()).toContain(
      'entity_actions.all:task',
    );
    expect(
      mountPage({ scope: 'tenant', canViewAllTasks: true })
        .find('[data-testid="actions"] a')
        .exists(),
    ).toBe(false);
  });

  it('puts the counts on the quick filters, with "assigned to me" only in the padalinys scope', () => {
    expect(quickFilterLabels(mountPage())).toEqual([
      'tasks.collection.overdue · 2',
      'tasks.collection.automatic · 1',
      'tasks.collection.completed · 5',
    ]);
    expect(quickFilterLabels(mountPage({ scope: 'tenant' }))).toContain(
      'tasks.collection.assigned_to_me · 3',
    );
  });

  it('offers tasks of previous terms only on the personal list, and only when there are any', async () => {
    const taskCounts = { ...counts, past_terms: 3 };
    const label = 'tasks.collection.past_terms · 3';

    expect(quickFilterLabels(mountPage()).join()).not.toContain('past_terms');
    expect(quickFilterLabels(mountPage({ scope: 'tenant', taskCounts }))).not.toContain(label);

    const wrapper = mountPage({ taskCounts });
    expect(quickFilterLabels(wrapper)).toContain(label);

    const collection = wrapper.findComponent(CollectionPageStub);
    const source = collection.props('source') as { filters: { value: Record<string, unknown> } };
    expect(source.filters.value.past_terms).toBeUndefined();
    collection.vm.$emit('quickFilter', 'past_terms');
    expect(source.filters.value.past_terms).toBe('1');
    wrapper.unmount();
  });

  it('tucks tasks with a distant deadline behind a filter on the personal list', () => {
    const taskCounts = { ...counts, later: 9 };
    const label = 'tasks.collection.later · 9';

    expect(quickFilterLabels(mountPage()).join()).not.toContain('collection.later');
    expect(quickFilterLabels(mountPage({ scope: 'tenant', taskCounts }))).not.toContain(label);

    const wrapper = mountPage({ taskCounts });
    expect(quickFilterLabels(wrapper)).toContain(label);

    const collection = wrapper.findComponent(CollectionPageStub);
    const source = collection.props('source') as { filters: { value: Record<string, unknown> } };
    collection.vm.$emit('quickFilter', 'later');
    expect(source.filters.value.later).toBe('1');
    wrapper.unmount();
  });

  it('filters by task type apart from the record the task is about', () => {
    const source = mountPage().findComponent(CollectionPageStub).props('source') as {
      facets: { value: { field: string; label: string; values: { value: string }[] }[] };
    };
    const facet = (field: string) =>
      source.facets.value.find((candidate) => candidate.field === field)!;

    expect(facet('action_type').label).toBe('tasks.collection.facet_type');
    expect(facet('action_type').values.map((value) => value.value)).toContain('periodicity_gap');
    expect(facet('taskable_type').label).toBe('tasks.collection.facet_subject');
  });

  it('offers a padalinys filter only in the padalinys scope, and only with more than one to choose from', () => {
    const tenants = [
      { id: 1, shortname: 'VU SA MIF' },
      { id: 2, shortname: 'VU SA FSF' },
    ];
    const facetFields = (wrapper: ReturnType<typeof mount>) =>
      (
        wrapper.findComponent(CollectionPageStub).props('source') as {
          facets: { value: { field: string }[] };
        }
      ).facets.value.map((facet) => facet.field);

    expect(facetFields(mountPage({ scope: 'tenant', tenants }))).toContain('tenant');
    expect(facetFields(mountPage({ scope: 'tenant', tenants: tenants.slice(0, 1) }))).not.toContain(
      'tenant',
    );
    expect(facetFields(mountPage({ tenants }))).not.toContain('tenant');
  });

  it('leads with a linked task that is not on the first page, so the preview can open on it', () => {
    const linked = task({ id: 'task-99', name: 'Susietoji' });
    const rows = mountPage({ linkedTask: linked }).findAll('[data-testid="row"]');

    expect(rows[0].text()).toContain('Susietoji');
    expect(rows).toHaveLength(2);
  });

  it('offers no checkbox on a task the viewer may read but not update', () => {
    const wrapper = mountPage({ scope: 'tenant', data: [task({ can_update: false })] });

    expect(wrapper.find('[data-slot="task-completion-control"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="task-completion-control"] button').exists()).toBe(false);
  });

  it('completes a task in place and reloads counts and flash', async () => {
    const wrapper = mountPage();

    await wrapper.find('[data-slot="task-completion-control"] button').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('tasks.updateCompletionStatus'),
      { completed: true },
      expect.objectContaining({ only: ['taskCounts', 'flash'] }),
    );
    expect(wrapper.find('[data-testid="row"] .line-through').exists()).toBe(true);
  });

  it('restores completion when the server refuses with a flash error', async () => {
    const wrapper = mountPage();
    await wrapper.find('[data-slot="task-completion-control"] button').trigger('click');

    const options = vi.mocked(router.post).mock.calls.at(-1)?.[2];
    options?.onSuccess?.(createMockPage({ flash: { error: 'Forbidden' } }));
    options?.onFinish?.({} as never);
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="row"] .line-through').exists()).toBe(false);
    wrapper.unmount();
  });

  it('deletes a task in place and reloads the flash with the counts, so the toast shows', async () => {
    const wrapper = mountPage({ data: [task({ can_delete: true })] });

    wrapper.findComponent({ name: 'TaskRow' }).vm.$emit('action', 'delete');
    await wrapper.vm.$nextTick();
    wrapper.findComponent({ name: 'ConfirmDialog' }).vm.$emit('confirm');

    expect(router.delete).toHaveBeenCalledWith(
      expect.stringContaining('tasks.destroy'),
      expect.objectContaining({ only: ['taskCounts', 'flash'] }),
    );
  });

  it.each(['flash', 'http', 'network'] as const)(
    'restores a task after a %s delete failure',
    async (failure) => {
      const wrapper = mountPage({ data: [task({ can_delete: true })] });
      wrapper.findComponent({ name: 'TaskRow' }).vm.$emit('action', 'delete');
      await wrapper.vm.$nextTick();
      wrapper.findComponent({ name: 'ConfirmDialog' }).vm.$emit('confirm');
      await wrapper.vm.$nextTick();
      expect(wrapper.find('[data-testid="row"]').exists()).toBe(false);
      const options = vi.mocked(router.delete).mock.calls.at(-1)?.[1];
      if (failure === 'flash')
        options?.onSuccess?.(createMockPage({ flash: { error: 'Forbidden' } }));
      if (failure === 'http') options?.onHttpException?.({ status: 500 } as never);
      if (failure === 'network') options?.onNetworkError?.(new Error('Offline'));
      options?.onFinish?.({} as never);
      await wrapper.vm.$nextTick();
      expect(wrapper.find('[data-testid="row"]').exists()).toBe(true);
      wrapper.unmount();
    },
  );

  it.each([null, '2026-01-01T00:00:00Z'])(
    'keeps completion/reopening in the preview without an open action (%s)',
    (completedAt) => {
      const wrapper = mountPreview({ completed_at: completedAt });
      const complete = wrapper.get('[data-slot="preview-pane"] [data-action="complete"]');
      expect(complete.text()).toBe(
        completedAt ? 'tasks.collection.reopen' : 'tasks.collection.complete',
      );
      expect(wrapper.find('[data-slot="preview-pane"] [data-action="open"]').exists()).toBe(false);
    },
  );

  it('labels the due workflow step, otherwise opening the task', () => {
    const wrapper = mountPage();
    const actionsFor = wrapper.findComponent(CollectionPageStub).props('rowActions');
    expect(actionsFor(task()).find((action) => action.key === 'open')).toMatchObject({
      primary: true,
      menuOnly: false,
    });
    const actions = actionsFor(
      task({
        taskable_type: 'institution',
        action_type: 'periodicity_gap',
        can_be_manually_completed: false,
      }),
    );
    expect(actions.find((action) => action.key === 'report')).toMatchObject({ primary: true });
    expect(actions.find((action) => action.key === 'open')).toMatchObject({
      primary: false,
      menuOnly: true,
    });
    expect(actions.some((action) => action.key === 'complete')).toBe(false);
    const agenda = actionsFor(
      task({ action_type: 'agenda_creation', can_be_manually_completed: false }),
    );
    expect(agenda.find((action) => action.key === 'agenda')).toMatchObject({ primary: true });
    expect(agenda.find((action) => action.key === 'open')).toMatchObject({
      primary: false,
      menuOnly: true,
    });
    wrapper.unmount();
  });

  it('leaves the actions to the preview pane beside it', () => {
    const task = {
      taskable_type: 'institution',
      action_type: 'periodicity_gap',
      can_be_manually_completed: false,
      can_delete: true,
    };
    const rowActions = (view: string) =>
      mount(IndexTask, {
        props: {
          scope: 'mine',
          data: [
            {
              id: 'task-1',
              name: 'Pranešti',
              taskable_id: 'i-1',
              taskable: { id: 'i-1', name: 'MIF SA' },
              completed_at: null,
              ...task,
            },
          ],
          meta: { total: 1, per_page: 50, current_page: 1, last_page: 1 },
          taskCounts: counts,
          canViewAllTasks: false,
          tenants: [],
        },
        global: {
          stubs: {
            ...commonStubs,
            CollectionPage: {
              ...CollectionPageStub,
              props: [...CollectionPageStub.props],
              setup: () => ({ view }),
            },
          },
        },
      })
        .find('[data-slot="collection-row-actions"]')
        .exists();

    expect(rowActions('rows')).toBe(true);
    expect(rowActions('preview')).toBe(false);
  });
});

function mountPreview(overrides: Partial<TaskDisplayData> = {}) {
  return mount(IndexTask, {
    props: {
      scope: 'mine',
      data: [task(overrides)],
      meta: { total: 1, per_page: 50, current_page: 1, last_page: 1 },
      taskCounts: counts,
      canViewAllTasks: false,
      tenants: [],
    },
    global: {
      stubs: {
        ...commonStubs,
        CollectionPage: {
          name: 'CollectionPage',
          props: ['source', 'rowActions'],
          template: '<div><slot name="preview" :item="source.items.value[0]" /></div>',
        },
      },
    },
  });
}
