import { trans } from 'laravel-vue-i18n';
import { expect, screen, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { reservationRows } from '@/mocks/adminCollectionFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import ReservationDecisionDialog from './ReservationDecisionDialog.vue';

const targets = reservationRows(true).slice(0, 3);

/**
 * Reservation managers use this dialog to review which items a decision will affect and add a note before confirming it.
 * Use the merge dialog when combining requests.
 */
const meta = preview.meta({
  ...overlayStory(ReservationDecisionDialog, 'Peržiūrėti sprendimą'),
  title: 'Admin/Reservations/Decision',
  component: ReservationDecisionDialog as Component,
  globals: { surface: 'admin' },
  decorators: [formStage()],
  parameters: { controls: { include: ['decision'] } },
  args: { decision: 'approved', targets },
  argTypes: {
    decision: {
      control: 'select',
      options: [
        'approved',
        'rejected',
        'resolved',
        'backtracked',
        'not_collected',
        'cancelled',
        'lent',
      ],
    },
  },
});

export default meta;

export const MixedApproval = meta.story({ play: openOverlay });

export const RejectPendingOnly = meta.story({
  args: { decision: 'rejected' },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const dialog = within(await screen.findByRole('dialog'));
    await expect(
      await dialog.findByText(trans('reservations.bulk.reject_only_pending')),
    ).toBeVisible();
    await expect(await dialog.findByText('· Skaityklos popietės įranga')).toBeVisible();
    await expect(dialog.queryByText('· Garso įranga užrašų mainams')).not.toBeInTheDocument();
  },
});

export const Phone = meta.story({ ...phoneStory, play: openOverlay });
