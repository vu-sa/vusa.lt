import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import SplitDutyHistorySheet from './SplitDutyHistorySheet.vue';

/**
 * Sends a duty's earlier terms back to the institution they were served in.
 * For a duty that only took over another duty's work, link the previous duty instead.
 */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(SplitDutyHistorySheet, 'Atskirti ankstesnę istoriją'),
  title: 'Admin/People/Separate duty history',
  component: SplitDutyHistorySheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    dutyId: 'duty-1',
    institutionId: 'inst-1',
    suggestion: { institution: { id: 'inst-0', name: 'Chemijos SPK' }, date: '2024-11-05' },
    terms: [
      { start_date: '2022-06-01', end_date: '2023-07-03' },
      { start_date: '2024-07-20', end_date: null },
      { start_date: '2026-07-01', end_date: '2027-07-01' },
    ],
  },
});

export default meta;

export const Suggested = meta.story({
  play: async (context) => {
    await openOverlay(context);
    if (inDocsFrame()) return;
    await expect(screen.getByTestId('split-preview')).toHaveTextContent(
      'Perkeliama laikotarpių: 1, dalijama: 1.',
    );
  },
});

export const Empty = meta.story({ args: { suggestion: null } });
