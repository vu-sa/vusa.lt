import { CalendarRange, Eye, Pencil, RotateCcw, Trash2, Unlink } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import RecordActionMenu from './RecordActionMenu.vue';

const actions: AdminRecordAction[] = [
  { key: 'delete', group: 'delete', label: 'Ištrinti', icon: Trash2, destructive: true },
  { key: 'follow', group: 'personal', label: 'Sekti', icon: Eye },
  { key: 'restore', group: 'work', label: 'Atkurti', icon: RotateCcw },
  { key: 'detach', group: 'change', label: 'Atsieti instituciją', icon: Unlink, destructive: true },
  { key: 'edit', group: 'edit', label: 'Redaguoti', icon: Pencil },
  { key: 'timeline', group: 'view', label: 'Laiko juosta', icon: CalendarRange },
];

/** Record and collection overflow actions share their group order in both menu surfaces. */
const meta = preview.meta({
  title: 'Admin/Patterns/RecordActionMenu',
  component: RecordActionMenu,
  globals: { surface: 'admin' },
  args: { actions, label: 'Daugiau veiksmų' },
});

export default meta;

export const Dropdown = meta.story({
  // An open menu hides the page from assistive technology while its trigger keeps focusability.
  parameters: { a11y: { config: { rules: [{ id: 'aria-hidden-focus', enabled: false }] } } },
  globals: { viewport: { value: 'desktop', isRotated: false } },
  play: async ({ canvasElement }) => {
    await userEvent.click(within(canvasElement).getByTestId('record-overflow-trigger'));
    await waitFor(() => expect(screen.getByRole('menuitem', { name: 'Redaguoti' })).toBeVisible());
  },
});

export const PhoneSheet = meta.story({
  ...phoneStory,
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByTestId('record-overflow-sheet-trigger'));
    const sheet = within(await screen.findByRole('dialog', { name: 'Daugiau veiksmų' }));
    await waitFor(() => expect(sheet.getByText('Redaguoti')).toBeVisible());
  },
});

/** Interactive trigger size and accessible label controls. */
export const Playground = meta.story({
  globals: { viewport: { value: 'desktop', isRotated: false } },
  argTypes: {
    label: { control: 'text' },
    triggerSize: { control: 'inline-radio', options: ['compact', 'default', 'row'] },
  },
  args: {
    actions,
    label: 'Daugiau veiksmų',
    triggerSize: 'default',
  },
  parameters: { controls: { include: ['label', 'triggerSize'] } },
});
