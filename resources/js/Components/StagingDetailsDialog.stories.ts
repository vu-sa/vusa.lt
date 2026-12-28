import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';

import StagingDetailsDialog from './StagingDetailsDialog.vue';

/**
 * Everything that works differently on staging. The staging toast, the account menu and the phone
 * Meniu open it. Where one difference changes an action, put `StagingNote` beside that action too.
 */
const meta = preview.meta({
  ...overlayStory(StagingDetailsDialog, 'Kas kitaip?'),
  title: 'Admin UI/Shell/Staging details',
  component: StagingDetailsDialog,
  globals: { surface: 'admin' },
  decorators: [
    withPageProps({
      ...defaultPageProps(),
      staging: {
        isStaging: true,
        filesReadOnly: true,
        sharepointReadOnly: true,
        mailToRequester: true,
      },
    }),
  ],
});

export default meta;

export const Default = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await expect(screen.getAllByRole('listitem')).toHaveLength(4);
  },
});
