import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import DeleteOrArchiveDialog from './DeleteOrArchiveDialog.vue';

const answer =
  (history: string | null, duties_count = 0) =>
  () => {
    const fetch = stubApi({ history, can_archive: true, duties_count });
    return () => fetch.mockRestore();
  };

/** Asks before deleting a record that is archived instead once it has history. */
const meta = preview.meta({
  ...overlayStory(DeleteOrArchiveDialog, 'Ištrinti'),
  title: 'Admin/Archive and trash/Delete or archive',
  component: DeleteOrArchiveDialog,
  globals: { surface: 'admin' },
  args: { open: false, entity: 'duties', recordId: 'duty-1', name: 'Studentų atstovas' },
  parameters: {
    controls: { include: ['name'] },
    docs: { story: { inline: false, height: '420px' } },
  },
  beforeEach: answer('12 pareigybės laikotarpių'),
});

export default meta;

export const HasHistory = meta.story({
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(await screen.findByTestId('archive-history')).toHaveTextContent(
      '12 pareigybės laikotarpių',
    );
    await expect(screen.getByRole('button', { name: 'Archyvuoti' })).toBeEnabled();
  },
});

/** Created by mistake, so it can go to the trash. */
export const NoHistory = meta.story({
  beforeEach: answer(null),
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(await screen.findByText('Ištrinti „Studentų atstovas“?')).toBeVisible();
    await expect(screen.queryByTestId('archive-history')).not.toBeInTheDocument();
  },
});

/** An institution takes its duties to the trash too. */
export const InstitutionWithDuties = meta.story({
  args: { entity: 'institutions', recordId: 'institution-1', name: 'Informatikos SPK' },
  beforeEach: answer(null, 2),
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(await screen.findByText(/Kartu bus ištrinta: 2 pareigybės/)).toBeVisible();
  },
});
