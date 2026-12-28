import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import ArchiveRecordDialog from './ArchiveRecordDialog.vue';
import type { ArchiveSummary } from './types';

const answer = (summary: Partial<ArchiveSummary>) => () => {
  const fetch = stubApi({
    archive: { endingCount: 0, effectiveEndDate: '2026-12-26', blockers: [], ...summary },
  });
  return () => fetch.mockRestore();
};

/**
 * Asks before archiving a record: what ends with it, or what still has to be settled first.
 * Use the delete confirmation only for a record created by mistake.
 */
const meta = preview.meta({
  ...overlayStory(ArchiveRecordDialog, 'Archyvuoti'),
  title: 'Admin/Archive and trash/Archive',
  component: ArchiveRecordDialog,
  globals: { surface: 'admin' },
  args: { open: false, entity: 'institutions', recordId: 'inst-1', name: 'MIF taryba' },
  parameters: {
    controls: { include: ['name'] },
    docs: { story: { inline: false, height: '420px' } },
  },
  beforeEach: answer({ endingCount: 4 }),
});

export default meta;

export const EndsTerms = meta.story({
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(await screen.findByTestId('archive-ending-terms')).toBeVisible();
    await expect(screen.getByRole('button', { name: 'Archyvuoti' })).toBeEnabled();
  },
});

/** A term or meeting still ahead has to be settled first. */
export const Blocked = meta.story({
  beforeEach: answer({
    blockers: [
      { kind: 'term', duty: 'Sekretorius', startDate: '2027-02-01' },
      { kind: 'meeting', id: 'meeting-1', title: 'MIF tarybos posėdis', startDate: '2027-01-14' },
    ],
  }),
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(await screen.findByRole('link', { name: 'MIF tarybos posėdis' })).toBeVisible();
    await expect(screen.getByRole('button', { name: 'Archyvuoti' })).toBeDisabled();
  },
});

export const Duty = meta.story({
  tags: ['variant'],
  args: { entity: 'duties', name: 'Studentų atstovas' },
});

/** Programmes and types also leave the lists they are chosen from. */
export const NoLongerOffered = meta.story({
  tags: ['variant'],
  args: { entity: 'studyPrograms', name: 'Bioinformatika' },
});
