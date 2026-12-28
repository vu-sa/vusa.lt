import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import type { RelatedTrashItem } from '@/Components/Collection/relatedTrash';
import { Button } from '@/Components/ui/button';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame } from '@/mocks/overlayStory';

import RestoreRelatedDialog from './RestoreRelatedDialog.vue';
import { useRestoreWithRelated } from './useRestoreWithRelated';

const record = (
  more: Partial<RelatedTrashItem> & Pick<RelatedTrashItem, 'collection' | 'id' | 'name'>,
): RelatedTrashItem => ({
  context: null,
  deleted_at: '2026-11-04T10:00:00+02:00',
  start_date: null,
  end_date: null,
  gives_access: false,
  ticked: false,
  required: false,
  children: [],
  ...more,
});

const institutionItems = [
  record({
    collection: 'duties',
    id: 'd1',
    name: 'Studijų programos komiteto narys',
    ticked: true,
    children: [
      record({
        collection: 'users',
        id: 'u1',
        name: 'Ona Petrauskaitė',
        start_date: '2026-09-01',
        gives_access: true,
      }),
      record({
        collection: 'users',
        id: 'u2',
        name: 'Jonas Kazlauskas',
        start_date: '2024-09-01',
        end_date: '2025-06-30',
      }),
    ],
  }),
  record({ collection: 'duties', id: 'd2', name: 'Komiteto pirmininkas', ticked: true }),
  record({ collection: 'meetings', id: 'm1', name: '2026-03-12 posėdis' }),
];

/** Asks what else leaves the trash together with a restored record. Nothing related: it never opens. */
const meta = preview.meta({
  title: 'Admin/Archive and trash/Restore related records',
  component: RestoreRelatedDialog,
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true }, docs: { story: { inline: false, height: '520px' } } },
});

export default meta;

const story = (collection: string, name: string, items: RelatedTrashItem[], omitted = 0) => ({
  beforeEach: () => {
    const fetch = stubApi({ items, omitted });
    return () => {
      fetch.mockRestore();
      useRestoreWithRelated().question.value = null;
    };
  },
  render: () => ({
    components: { Button, RestoreRelatedDialog },
    setup: () => ({
      ask: () =>
        useRestoreWithRelated().restoreWithRelated({
          collection,
          ids: ['r1'],
          name,
          restore: () => undefined,
        }),
    }),
    template:
      '<div class="p-6"><Button variant="outline" @click="ask">Atkurti</Button><RestoreRelatedDialog /></div>',
  }),
});

const open = async (canvasElement: HTMLElement) => {
  await userEvent.click(within(canvasElement).getByRole('button', { name: 'Atkurti' }));
  return within(await screen.findByRole('alertdialog'));
};

export const Institution = meta.story({
  ...story('institutions', 'Informatikos SPK', institutionItems, 4),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const dialog = await open(canvasElement);
    await expect(dialog.getByRole('button', { name: 'Atkurti (3)' })).toBeEnabled();
    await userEvent.click(dialog.getByRole('checkbox', { name: /Ona Petrauskaitė/ }));
    await expect(dialog.getByRole('button', { name: 'Atkurti (4)' })).toBeEnabled();
    await userEvent.click(
      dialog.getByRole('checkbox', { name: /Studijų programos komiteto narys/ }),
    );
    await expect(dialog.getByRole('checkbox', { name: /Ona Petrauskaitė/ })).toBeDisabled();
    await expect(dialog.getByRole('button', { name: 'Atkurti (2)' })).toBeEnabled();
  },
});

/** A duty belongs to a padalinys only through its institution, so that one comes along. */
export const DutyWithDeletedInstitution = meta.story({
  ...story('duties', 'Komiteto pirmininkas', [
    record({
      collection: 'institutions',
      id: 'i1',
      name: 'Informatikos SPK',
      ticked: true,
      required: true,
    }),
    record({ collection: 'dutyTypes', id: 't1', name: 'Studentų atstovai', gives_access: true }),
  ]),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const dialog = await open(canvasElement);
    await expect(dialog.getByRole('checkbox', { name: /Informatikos SPK/ })).toBeDisabled();
    await expect(dialog.getByRole('button', { name: 'Atkurti (2)' })).toBeEnabled();
  },
});
