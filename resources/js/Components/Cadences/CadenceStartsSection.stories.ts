import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import CadenceStartsSection from './CadenceStartsSection.vue';

/** When cadences begin at one institution, and who begins with it. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Cadences/Cadence beginnings',
  component: CadenceStartsSection,
  globals: { surface: 'admin' },
  args: {
    institutionId: 'inst-1',
    cadences: [
      { id: 'c-25', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
      { id: 'c-26', label: '2026–2027', start_date: '2026-07-01', end_date: '2027-06-30' },
      { id: 'c-27', label: '2027–2028', start_date: '2027-07-01', end_date: '2028-06-30' },
    ],
    starts: [
      {
        id: 's-26',
        cadence_id: 'c-26',
        date: '2026-04-18',
        has_meeting: true,
        start_meeting: {
          id: 'm-1',
          title: '2026-04-18 VU SA konferencija',
          institution: { id: 'inst-1', name: 'VU SA konferencija' },
        },
      },
      {
        id: 's-25',
        cadence_id: 'c-25',
        date: '2025-04-12',
        has_meeting: false,
        start_meeting: null,
      },
    ],
    followers: {
      institutions: [
        { id: 'inst-2', name: 'Revizijos komisija', context: 'VU SA', can_update: true },
      ],
      duties: [
        { id: 'duty-1', name: 'Prezidentas', context: 'Centrinis biuras', can_update: true },
      ],
    },
    source: null,
  },
});

export default meta;

/** A new beginning suggests the next cadence. */
export const Conference = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement as HTMLElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Pridėti kadencijos pradžią' }));
    await expect(await screen.findByRole('combobox', { name: /Kadencija/ })).toHaveDisplayValue(
      '2027–2028',
    );
  },
});

/** Most institutions: nothing recorded, nobody follows. */
export const SharedDates = meta.story({
  args: { starts: [], followers: { institutions: [], duties: [] } },
});

/** Begins with another institution's conference. */
export const FollowsAnother = meta.story({
  args: {
    starts: [],
    followers: { institutions: [], duties: [] },
    source: { id: 'inst-9', name: 'VU SA konferencija' },
  },
});
