import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { GoalStatus } from '@/Types/enums';

import AgendaItemGoalsPanel from './AgendaItemGoalsPanel.vue';

/** Goals an agenda item counts towards, and the form that links one more. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Goals and problems/Link goal',
  component: AgendaItemGoalsPanel,
  globals: { surface: 'admin' },
  args: {
    agendaItemId: 'item-1',
    goalLinks: {
      goals: [
        {
          id: 'goal-1',
          title: 'Daugiau vietų bibliotekoje',
          status: GoalStatus.InProgress,
          tenant: 'VU SA MIF',
          can_update: true,
        },
      ],
      options: [
        {
          id: 'goal-2',
          title: 'Aiškesnis vertinimas',
          status: GoalStatus.Planned,
          tenant: 'VU SA MIF',
        },
      ],
    },
  },
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    await userEvent.click(within(canvasElement).getByTestId('agenda-item-link-goal'));
    await expect(await screen.findByRole('dialog')).toBeVisible();
  },
});
