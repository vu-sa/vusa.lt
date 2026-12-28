import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import LinkInstitutionPredecessorSheet from './LinkInstitutionPredecessorSheet.vue';

/**
 * Records that this institution carries on another's work after a reorganisation.
 * For two institutions that work side by side, use a relationship link instead.
 */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(LinkInstitutionPredecessorSheet, 'Nurodyti ankstesnę instituciją'),
  title: 'Admin/Institutions/Link previous institution',
  component: LinkInstitutionPredecessorSheet,
  globals: { surface: 'admin' },
  args: { open: false, institutionId: 'inst-1' },
});

export default meta;

export const Empty = meta.story({
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(screen.getByRole('button', { name: 'Išsaugoti' })).toBeDisabled();
  },
});

/** The second of several merged institutions: the day is filled in. */
export const AnotherPredecessor = meta.story({ args: { suggestedDate: '2024-11-05' } });
