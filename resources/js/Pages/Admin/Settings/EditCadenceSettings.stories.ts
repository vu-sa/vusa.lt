import preview from '#storybook/preview';
import { cadences } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditCadenceSettings from './EditCadenceSettings.vue';

/** Default terms, and institutions that keep their own. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Cadences',
  component: EditCadenceSettings,
  globals: { surface: 'admin' },
  argTypes: {
    settings: { control: false },
  },
  args: {
    canEdit: true,
    cadences: [
      ...cadences.map((cadence) => ({ ...cadence, institution_id: null })),
      {
        id: 'cadence-3',
        label: '2026–2027',
        start_date: '2026-10-01',
        end_date: '2027-09-30',
        institution_id: 'inst-1',
        institution_name: 'VU Senatas',
      },
    ],
    settings: { default_start_month_day: '07-01', default_end_month_day: '06-30' },
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
