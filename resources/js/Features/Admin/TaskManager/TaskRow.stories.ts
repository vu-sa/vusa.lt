import { expect } from 'storybook/test';

import preview from '#storybook/preview';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { completedTask, taskRow, taskRows } from '@/mocks/adminToolFixtures';
import { sheetForm } from '@/mocks/formStory';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';

import TaskCompletionControl from './TaskCompletionControl.vue';
import TaskDetailDialog from './TaskDetailDialog.vue';
import TaskRow from './TaskRow.vue';

const orphaned = taskRow('task-7', 'Patikslinti dalyvių sąrašą', { taskable: null, can_update: false });
const states = {
  'Manual': taskRows[4]!,
  'Overdue': taskRows[0]!,
  'Automatic with progress': taskRows[1]!,
  'Automatic': taskRows[2]!,
  'Completed': completedTask,
  'Subject deleted': orphaned,
};

/** A task in every list that shows one. An automatic task shows how far it has got instead of a checkbox. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Home and account/Task row',
  component: TaskRow,
  subcomponents: { TaskCompletionControl, TaskDetailDialog },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, controls: { include: ['task', 'loading'] } },
  argTypes: { task: { control: 'select', options: Object.keys(states), mapping: states } },
  args: { task: states.Manual, loading: false },
});

export default meta;

export const Playground = meta.story({
  decorators: [() => ({ template: '<div class="max-w-2xl"><story /></div>' })],
});

export const States = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { CollectionRowList, TaskRow },
    setup: () => ({ tasks: Object.values(states) }),
    template: `
      <div class="max-w-2xl">
        <CollectionRowList :items="tasks" frame="panel" :item-key="task => task.id">
          <template #default="{ item }">
            <TaskRow :task="item" />
          </template>
        </CollectionRowList>
      </div>`,
  }),
});

export const Details = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { OverlayTrigger, TaskDetailDialog },
    setup: () => ({ task: states.Overdue }),
    template: `
      <OverlayTrigger label="Atidaryti užduotį" v-slot="{ open, setOpen }">
        <TaskDetailDialog :open :task @close="setOpen(false)" />
      </OverlayTrigger>`,
  }),
  play: openOverlay,
});

/** The box stays small, but a tap anywhere in its control completes the task. */
export const TapBesideTheBox = Playground.extend({
  play: async ({ canvas }) => {
    const box = canvas.getByRole('checkbox');
    const { left, top, height } = box.getBoundingClientRect();

    await expect(document.elementFromPoint(left - 8, top + height / 2)).toBe(box);
  },
});
