import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import type { TaskDisplayData } from '@/Composables/useTaskPresentation';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import TaskManager from '../TaskManager.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({ toast: { info: vi.fn(), success: vi.fn(), error: vi.fn() } }));

// What is asserted here is TaskManager's own wiring: the rows it draws, the confirmation gate
// and the request it finally sends.
const task: TaskDisplayData = {
  id: 'task-1',
  name: 'Sutvarkyti dokumentus',
  taskable_type: 'meeting',
  taskable_id: 'meeting-1',
  taskable: { id: 'meeting-1', name: 'Posėdis' },
  completed_at: null,
  can_delete: true,
};

// The AlertDialog is deliberately NOT stubbed. Its action button closes the dialog through
// reka-ui before any handler of ours runs, and that ordering is the whole reason confirming a
// deletion used to do nothing — a stub that only renders a button cannot reproduce it.
let wrapper: ReturnType<typeof mount>;

const mountManager = (props: Record<string, unknown> = {}) => {
  wrapper = mount(TaskManager, {
    props: { tasks: [task], ...props },
    global: { stubs: { ...commonStubs } },
  });

  return wrapper;
};

/** AlertDialogContent teleports out of the wrapper, so reach its buttons through the document. */
const dialogButton = (label: string) =>
  [...document.body.querySelectorAll('[role="alertdialog"] button')].find((button) =>
    button.textContent?.includes(label),
  );

beforeEach(() => {
  vi.mocked(usePage).mockReturnValue(createMockPage());
  vi.mocked(router.delete).mockClear();
  vi.mocked(toast.success).mockClear();
});

// Teleported dialog content outlives the test that rendered it, so a later lookup in the body
// would otherwise find a stale button belonging to an unmounted component.
afterEach(() => {
  wrapper?.unmount();
  document.body.innerHTML = '';
});

describe('deleting a task', () => {
  it('asks for confirmation before sending the request', async () => {
    const wrapper = mountManager();

    await wrapper
      .get('[data-testid="dropdown-menu-content"] [data-action="delete"]')
      .trigger('click');
    await wrapper.vm.$nextTick();

    expect(router.delete).not.toHaveBeenCalled();
    expect(dialogButton('common.delete')).toBeDefined();
  });

  it('sends the delete once the confirmation is accepted', async () => {
    const wrapper = mountManager();

    await wrapper
      .get('[data-testid="dropdown-menu-content"] [data-action="delete"]')
      .trigger('click');
    await wrapper.vm.$nextTick();

    dialogButton('common.delete')!.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await wrapper.vm.$nextTick();

    expect(router.delete).toHaveBeenCalledWith(
      expect.stringContaining('tasks.destroy'),
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('leaves the success toast to the controller flash', async () => {
    // The controller flashes a success message and useToasts shows it globally, so a toast
    // here as well meant every deletion announced itself twice.
    const wrapper = mountManager();

    await wrapper
      .get('[data-testid="dropdown-menu-content"] [data-action="delete"]')
      .trigger('click');
    await wrapper.vm.$nextTick();
    dialogButton('common.delete')!.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await wrapper.vm.$nextTick();

    const options = vi.mocked(router.delete).mock.calls[0][1] as { onSuccess?: () => void };
    expect(options.onSuccess).toBeUndefined();

    expect(toast.success).not.toHaveBeenCalled();
  });
});

describe('the list', () => {
  it('draws one task row per open task, and leaves completed ones behind the filter', () => {
    const done: TaskDisplayData = { ...task, id: 'task-2', completed_at: '2026-01-01T00:00:00Z' };
    const rows = mountManager({ tasks: [task, done] }).findAllComponents({ name: 'TaskRow' });

    expect(rows).toHaveLength(1);
    expect(rows[0].props('task')).toEqual(task);
  });

  it('opens the task details from the row', async () => {
    const wrapper = mountManager();

    await wrapper.get('[data-slot="collection-primary-cell"] button').trigger('click');

    expect(wrapper.emitted('openTaskDetail')?.[0]).toEqual([task]);
  });
});

describe('quick filters', () => {
  const done: TaskDisplayData = { ...task, id: 'task-2', completed_at: '2026-01-01T00:00:00Z' };
  const late: TaskDisplayData = {
    ...task,
    id: 'task-3',
    is_overdue: true,
    action_type: 'periodicity_gap',
  };

  it('lists open tasks by default and swaps in the completed ones from "Atliktos"', async () => {
    const wrapper = mountManager({ tasks: [task, done] });
    const rowIds = () =>
      wrapper.findAllComponents({ name: 'TaskRow' }).map((row) => row.props('task').id);
    const completed = wrapper.get('[data-filter-id="completed"]');

    expect(rowIds()).toEqual(['task-1']);
    expect(completed.text()).toBe('tasks.collection.completed · 1');

    await completed.trigger('click');

    expect(rowIds()).toEqual(['task-2']);
    expect(completed.attributes('aria-pressed')).toBe('true');
  });

  it('narrows the open tasks to the overdue or automatic ones', async () => {
    const wrapper = mountManager({ tasks: [task, done, late] });
    const rowIds = () =>
      wrapper.findAllComponents({ name: 'TaskRow' }).map((row) => row.props('task').id);

    await wrapper.get('[data-filter-id="overdue"]').trigger('click');
    expect(rowIds()).toEqual(['task-3']);

    await wrapper.get('[data-filter-id="overdue"]').trigger('click');
    await wrapper.get('[data-filter-id="auto"]').trigger('click');
    expect(rowIds()).toEqual(['task-3']);
  });

  it('uses a framed EmptyState when empty and switches to no-results when a filter chip hides all tasks', async () => {
    const empty = mountManager({ tasks: [] });
    expect(empty.get('[data-slot="empty-state"]').text()).toContain('tasks.manager.all_done');

    const filtered = mountManager({ tasks: [task] });
    await filtered.get('[data-filter-id="overdue"]').trigger('click');
    const noResults = filtered.get('[data-slot="empty-state"]');
    expect(noResults.text()).toContain('common.nothing_found');

    await noResults.get('button').trigger('click');
    expect(filtered.findAllComponents({ name: 'TaskRow' })).toHaveLength(1);
  });
});
