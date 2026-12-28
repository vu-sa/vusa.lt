import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import ExOfficioReviewSheet from './ExOfficioReviewSheet.vue';

const change = {
  selected: true,
  orphan: false,
  historical: false,
  access_change: false,
  quota_change: false,
  tenant_before: null,
  tenant_after: null,
  tenant_before_name: null,
  tenant_after_name: null,
  survivors: [],
  remainders: [],
  requires: [],
};

const plan = {
  fingerprint: 'story',
  items: [
    {
      ...change,
      id: 'item-1',
      kind: 'create',
      holder_id: 'user-1',
      holder_name: 'Ieva Petrauskaitė',
      duty_name: 'Parlamento narys',
      before: null,
      after: { start_date: '2026-07-01', end_date: '2027-06-30' },
    },
    {
      ...change,
      id: 'item-2',
      kind: 'resync',
      holder_id: 'user-2',
      holder_name: 'Jonas Kazlauskas',
      duty_name: 'Parlamento narys',
      before: { start_date: '2025-07-01', end_date: null },
      after: { start_date: '2025-07-01', end_date: '2026-06-30' },
      access_change: true,
    },
  ],
  blocked: [],
};

/** Terms that follow from another duty, reviewed before they are changed. */
const meta = preview.meta({
  ...sheetForm({ apiData: plan }),
  ...overlayStory(ExOfficioReviewSheet, 'Peržiūrėti'),
  title: 'Admin/People/Ex officio review',
  component: ExOfficioReviewSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    dutyId: 'duty-1',
  },
});

export default meta;

export const Default = meta.story();

export const NothingToChange = meta.story({
  parameters: { apiRoutes: { exOfficioReview: { data: { ...plan, items: [] } } } },
});

/** Its source term is gone, so someone decides whether it ends or stays. */
export const OrphanedTerm = meta.story({
  parameters: {
    apiRoutes: {
      exOfficioReview: {
        data: {
          ...plan,
          items: [
            {
              ...change,
              id: 'item-3',
              kind: 'resync',
              orphan: true,
              historical: true,
              holder_id: 'user-2',
              holder_name: 'Jonas Kazlauskas',
              duty_name: 'Parlamento narys',
              before: { start_date: '2024-07-01', end_date: null },
              after: { start_date: '2024-07-01', end_date: '2025-06-30' },
              remainders: [{ start_date: '2025-07-01', end_date: null }],
            },
          ],
        },
      },
    },
  },
});

export const Failed = meta.story({ parameters: { apiRoutes: { exOfficioReview: 'failed' } } });
