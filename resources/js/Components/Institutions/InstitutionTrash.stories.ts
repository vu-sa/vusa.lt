import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import { stubApi } from '@/mocks/emptyApi';

import InstitutionDutiesSection from './InstitutionDutiesSection.vue';
import InstitutionPreview from './InstitutionPreview.vue';

const holders = [
  { id: 'u1', name: 'Ona Petrauskaitė', deleted: true },
  { id: 'u2', name: 'Jonas Kazlauskas', deleted: false },
];
const trashedDuties = [
  { id: 'd1', name: 'Komiteto narys', deleted_at: '2026-11-04T10:00:00+02:00', holders },
  { id: 'd2', name: 'Komiteto pirmininkas', deleted_at: '2025-05-20T10:00:00+03:00', holders: [] },
];

/** What a deleted institution, and a live one with deleted duties, show before restoring. */
const meta = preview.meta({
  title: 'Admin/Archive and trash/Deleted institution',
  component: InstitutionPreview,
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true }, docs: { story: { inline: false, height: '520px' } } },
});

export default meta;

export const DeletedInstitution = meta.story({
  beforeEach: () => {
    const fetch = stubApi({
      types: [{ id: '1', title: 'Studijų programos komitetas' }],
      last_meetings: [
        {
          id: 'm1',
          title: '2026-03-12 posėdis',
          start_time: 1773309600,
          outcome: null,
          deleted: true,
        },
      ],
      representatives: [],
      related_institutions: [],
      duties: [
        ...trashedDuties,
        { id: 'd3', name: 'Komiteto sekretorius', deleted_at: null, holders: [] },
      ],
    });
    return () => fetch.mockRestore();
  },
  render: () => ({
    components: { CollectionRowActions, InstitutionPreview },
    setup: () => ({
      institution: { id: 'i1', name_lt: 'Informatikos SPK', tenant_shortname: 'VU SA MIF' },
      actions: [{ key: 'restore', label: 'Atkurti', primary: true }],
    }),
    template:
      '<div class="max-w-lg border border-border"><InstitutionPreview :institution trashed><template #actions><CollectionRowActions :actions layout="preview" full-labels /></template></InstitutionPreview></div>',
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(await canvas.findByText('Komiteto narys')).toBeVisible();
    await expect(canvas.queryByRole('link')).not.toBeInTheDocument();
  },
});

export const DeletedDuties = meta.story({
  render: () => ({
    components: { InstitutionDutiesSection },
    setup: () => ({
      duties: [{ id: 'd9', name: 'Komiteto sekretorius', current_users: [], is_active: true }],
      trashedDuties,
    }),
    template:
      '<div class="p-6"><InstitutionDutiesSection :duties :trashed-duties institution-id="i1" /></div>',
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: /Ištrintos · 2/ }));
    await expect(canvas.getByText('Komiteto narys')).toBeVisible();
    await expect(canvas.queryByText('Komiteto sekretorius')).not.toBeInTheDocument();
  },
});
