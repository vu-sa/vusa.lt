import { CalendarRange, Eye, Pencil, Trash2, Unlink } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import RecordActionMenu from './RecordActionMenu.vue';

const actions: AdminRecordAction[] = [
  { key: 'delete', group: 'delete', label: 'Ištrinti', icon: Trash2, destructive: true },
  { key: 'follow', group: 'personal', label: 'Sekti', icon: Eye },
  { key: 'detach', group: 'change', label: 'Atsieti instituciją', icon: Unlink, destructive: true },
  { key: 'edit', group: 'edit', label: 'Redaguoti', icon: Pencil },
  { key: 'timeline', group: 'view', label: 'Laiko juosta', icon: CalendarRange },
];

/**
 * Use this menu for secondary record or collection actions that belong behind an overflow trigger.
 * It opens as a dropdown on desktop and a bottom sheet on phones.
 */
const meta = preview.meta({
  title: 'Admin UI/Record parts/Action menu',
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

export const Phone = meta.story({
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
