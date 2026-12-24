import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { mergePreviewRoutes, mergeRecords } from '@/mocks/adminCollectionFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, OverlayTrigger } from '@/mocks/overlayStory';

import ReservationMergeDialog from './ReservationMergeDialog.vue';

const meta = preview.meta({
  title: 'Admin/Features/Reservations/Merge',
  component: ReservationMergeDialog as Component,
  globals: { surface: 'admin' },
  decorators: [formStage({ apiRoutes: mergePreviewRoutes })],
  parameters: { controls: { include: [] } },
  args: { records: mergeRecords, keepableIds: [mergeRecords[0]!.id] },
  render: args => ({
    components: { OverlayTrigger, ReservationMergeDialog },
    setup: () => ({ args }),
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Peržiūrėti sujungimą">
        <ReservationMergeDialog v-if="open" v-bind="args" @close="setOpen(false)" />
      </OverlayTrigger>
    `,
  }),
});

export default meta;

export const Preview = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const dialog = within(await screen.findByRole('dialog'));
    const description = await dialog.findByRole('textbox', { name: trans('reservations.merge.description') });
    await expect(description).toHaveValue('Projektorių ir garso įrangą atsiimsime kartu.');
    await userEvent.clear(description);
    await userEvent.type(description, 'Įrangą atsiimsime skaitykloje.');
    await expect(description).toHaveValue('Įrangą atsiimsime skaitykloje.');
  },
});

export const Blocked = meta.story({
  args: { keepableIds: [] },
  play: openOverlay,
});
