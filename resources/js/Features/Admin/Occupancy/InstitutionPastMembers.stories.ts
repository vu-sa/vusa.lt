import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { pastMembers } from '@/Pages/Admin/recordPageFixtures';

import InstitutionPastMembers from './InstitutionPastMembers.vue';

/**
 * People whose terms in an institution are over, by duty, under its current duties.
 * For one duty's full history with cadences, open the duty.
 */
const meta = preview.meta({
  title: 'Admin/Institutions/Past members',
  component: InstitutionPastMembers,
  globals: { surface: 'admin' },
  args: { duties: pastMembers, open: false },
});

export default meta;

export const Collapsed = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { expanded: false }));
    await expect(canvas.getAllByText('Chemijos SPK narys', { exact: false })[0]).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { expanded: true }));
    await expect(canvas.queryByRole('heading', { level: 3 })).toBeNull();
  },
});

/** An archived institution opens with them. */
export const Open = meta.story({ args: { open: true } });
