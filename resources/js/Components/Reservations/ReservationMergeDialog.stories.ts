import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { mergePreviewRoutes, mergeRecords, reservationRows } from '@/mocks/adminCollectionFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import ReservationMergeDialog from './ReservationMergeDialog.vue';

/**
 * Reservation managers use this dialog to preview a merge, choose the record to keep and review its items and participants before confirming.
 */
const meta = preview.meta({
  title: 'Admin/Reservations/Merge',
  component: ReservationMergeDialog as Component,
  globals: { surface: 'admin' },
  decorators: [formStage({ apiRoutes: mergePreviewRoutes })],
  parameters: { controls: { include: [] }, docs: { story: { inline: false, height: '240px' } } },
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

const target = reservationRows(true)[0]!;
const candidate = {
  id: target.id,
  label: target.name,
  photos: mergeRecords[0]!.photos,
  context: `${target.start_time.slice(0, 10)} – ${target.end_time.slice(0, 10)}`,
};

export const CandidateSearch = meta.story({
  args: { records: mergeRecords.slice(1), keepableIds: [] },
  parameters: {
    apiRoutes: {
      '/mock/api.v1.admin.mergeCandidates.index': (_: unknown, url: URL) => {
        const query = url.searchParams.get('query')?.toLocaleLowerCase('lt');
        return { data: query && candidate.label.toLocaleLowerCase('lt').includes(query) ? [candidate] : [] };
      },
    },
  },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const dialog = within(await screen.findByRole('dialog'));
    const search = await dialog.findByPlaceholderText(trans('Ieškoti pagal pavadinimą'));
    await userEvent.type(search, 'Skaityklos');
    await userEvent.click(await dialog.findByRole('button', { name: new RegExp(`^${candidate.label}`) }));
    await expect(await dialog.findByRole('textbox', { name: trans('reservations.merge.description') })).toBeVisible();
  },
});

export const Loading = meta.story({
  parameters: { apiRoutes: { '/mock/api.v1.admin.reservations.mergePreview': 'pending' } },
  play: openOverlay,
});

export const PreviewError = meta.story({
  parameters: {
    apiRoutes: {
      '/mock/api.v1.admin.reservations.mergePreview': {
        httpStatus: 422,
        message: 'Rezervacijos pasikeitė. Atnaujink sąrašą ir bandyk dar kartą.',
      },
    },
  },
  play: openOverlay,
});

export const Phone = meta.story({ ...phoneStory, play: openOverlay });
