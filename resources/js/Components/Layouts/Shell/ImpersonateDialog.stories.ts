import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import ImpersonateDialog from './ImpersonateDialog.vue';

/**
 * Super admins choose whom to act as on local and staging. A toast, the account menu and the phone
 * Meniu open it; the way back is in the same two menus.
 */
const meta = preview.meta({
  ...overlayStory(ImpersonateDialog, 'Apsimesti nariu'),
  title: 'Admin UI/Shell/Impersonate dialog',
  component: ImpersonateDialog,
  globals: { surface: 'admin' },
  beforeEach: () => {
    const fetchSpy = stubApi([
      {
        id: 'u1',
        name: 'Ona Petraitytė',
        email: 'ona@vusa.lt',
        current_duties: [{ id: 'd1', name: 'Koordinatorė', institution: 'VU SA MIF' }],
      },
      { id: 'u2', name: 'Onutė Jonaitytė', email: 'onute@vusa.lt', current_duties: [] },
    ]);

    return () => fetchSpy.mockRestore();
  },
});

export default meta;

export const Default = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const search = screen.getByRole('searchbox');
    await waitFor(() => expect(search).toHaveFocus());
    await userEvent.type(search, 'Ona');
    await expect(await screen.findByRole('button', { name: /Ona Petraitytė/ })).toBeVisible();
  },
});
