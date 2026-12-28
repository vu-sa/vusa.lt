import { expect, mocked, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import {
  approval,
  at,
  reservationRecord,
  RESERVATION_VIEWERS,
  type RecordInput,
  type ReservationViewer,
} from '@/Components/Reservations/reservationStoryFixtures';
import { router } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowReservation from './ShowReservation.vue';

const past: [string, string] = [at(-6, 9), at(-3, 17)];
const running: [string, string] = [at(-2, 9), at(4, 17)];

type Scenario = Partial<RecordInput> & Pick<RecordInput, 'items'> & { label: string };

/** Every situation a reservation can be in. Any of them can be seen by any viewer through the controls. */
const SCENARIOS = {
  created: {
    label: 'Submitted',
    items: [{ name: 'Projektorius' }, { name: 'Prailgintuvas', quantity: 4 }],
  },
  reserved: {
    label: 'Reserved',
    items: [
      { name: 'Projektorius', state: 'reserved' },
      { name: 'Prailgintuvas', quantity: 4, state: 'reserved' },
    ],
  },
  lent: {
    label: 'Lent',
    period: running,
    items: [
      { name: 'Projektorius', state: 'lent' },
      { name: 'Prailgintuvas', quantity: 4, state: 'lent' },
    ],
  },
  returned: {
    label: 'Returned',
    period: past,
    items: [
      { name: 'Projektorius', state: 'returned' },
      { name: 'Prailgintuvas', quantity: 4, state: 'returned' },
    ],
  },
  rejected: {
    label: 'Rejected with a note',
    items: [
      {
        name: 'Projektorius',
        state: 'rejected',
        approvals: [
          approval('rejected', 'Rūta Rutkauskaitė', 2, {
            notes: 'Tuo metu projektorius jau pažadėtas kitam renginiui.',
          }),
        ],
      },
    ],
  },
  cancelled: {
    label: 'Cancelled',
    items: [
      {
        name: 'Projektorius',
        state: 'cancelled',
        approvals: [approval('cancelled', 'Ona Onaitė', 1)],
      },
    ],
  },

  overdue: {
    label: 'Overdue return',
    period: past,
    items: [{ name: 'Projektorius', state: 'lent' }],
  },
  expired: { label: 'Expired request', period: past, items: [{ name: 'Projektorius' }] },
  neverCollected: {
    label: 'Never collected',
    period: past,
    items: [{ name: 'Projektorius', state: 'reserved' }],
  },
  ownPeriod: {
    label: 'Item with its own period',
    period: [at(5, 9), at(9, 17)],
    items: [
      { name: 'Projektorius', state: 'reserved' },
      { name: 'JBL kolonėlės', quantity: 2, state: 'reserved', period: [at(7, 15), at(8, 12)] },
    ],
  },

  mixed: {
    label: 'Mixed states',
    period: running,
    items: [
      { name: 'Projektorius', state: 'lent' },
      { name: 'Megafonas', state: 'reserved' },
      { name: 'Prailgintuvas', quantity: 4 },
      { name: 'Puodas (27 l)', state: 'returned' },
      { name: 'Vandens pompa', state: 'rejected' },
    ],
  },
  partlyOverdue: {
    label: 'Only some items overdue',
    period: running,
    items: [
      { name: 'Projektorius', state: 'lent' },
      { name: 'Megafonas', state: 'lent', period: [at(-2, 9), at(-1, 12)] },
    ],
  },
  manyItems: {
    label: 'Many items',
    items: [
      'Projektorius',
      'Projektoriaus balta lenta',
      'Prailgintuvas',
      'Puodas',
      'Puodas (8 l)',
      'Megafonas',
      'Vandens pompa',
      'Trikojis projektoriaus ekranas',
      'Perkolatorius kavai / arbatai',
      'Universalus prisegamas mikrofonas (1 vnt.)',
    ].map((name, index) => ({ name, quantity: (index % 3) + 1 })),
  },

  twoUnits: {
    label: 'Two units',
    items: [
      { name: 'Projektorius' },
      { name: 'Megafonas' },
      { name: 'Boileris', unit: 'vusa' },
      { name: 'Puodas (27 l)', unit: 'vusa', state: 'reserved' },
    ],
  },
  threeUnits: {
    label: 'Three units',
    items: [
      { name: 'Projektorius' },
      { name: 'Megafonas', state: 'reserved' },
      { name: 'Boileris', unit: 'vusa' },
      { name: 'Palapinė', unit: 'chgf', state: 'reserved' },
    ],
  },

  overbooked: {
    label: 'Overbooked',
    items: [
      { name: 'Projektorius', free: -1 },
      { name: 'Prailgintuvas', quantity: 4 },
    ],
  },
  history: {
    label: 'Decision history with a reverted step',
    period: running,
    items: [
      {
        name: 'Projektorius',
        state: 'lent',
        approvals: [
          approval('approved', 'Rūta Rutkauskaitė', 1, {
            notes: 'Atidaviau kartu su laidu ir pulteliu.',
          }),
          approval('approved', 'Tomas Tomauskas', 2, {
            reverted_at: at(-2, 15),
            reverted_by: {
              id: 'Rūta Rutkauskaitė',
              name: 'Rūta Rutkauskaitė',
              profile_photo_path: null,
            },
            reversion_notes: 'pažymėta per klaidą',
          }),
          approval('approved', 'Rūta Rutkauskaitė', 4),
        ],
      },
    ],
  },
  empty: { label: 'No items', items: [] },
  noDescription: { label: 'No description', description: null, items: [{ name: 'Projektorius' }] },
  manyParticipants: {
    label: 'Many participants',
    participants: 8,
    items: [{ name: 'Projektorius' }],
  },
} satisfies Record<string, Scenario>;

/** One reservation as each person sees it. Change its situation and its viewer in the controls. */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowReservation, {
    states: Object.fromEntries(Object.entries(SCENARIOS).map(([key, { label }]) => [key, label])),
    viewers: Object.fromEntries(
      Object.entries(RESERVATION_VIEWERS).map(([key, { label }]) => [key, label]),
    ),
    props: (args, title) => {
      const record = reservationRecord(
        {
          name: title('Žurnalistų Advento vakaras'),
          ...SCENARIOS[args.state as keyof typeof SCENARIOS],
        },
        args.access as ReservationViewer,
      );

      return {
        ...record,
        allResources: record.reservation.resources.map(({ id, name, capacity, tenant }) => ({
          id,
          name,
          capacity,
          tenant,
          is_reservable: true,
          lowestCapacityAtDateTimeRange: capacity,
        })),
      };
    },
  }),
  // The item form waits for the resources free in its period.
  beforeEach: () => {
    mocked(router.reload).mockImplementation((options?: { onSuccess?: (page: never) => void }) => {
      options?.onSuccess?.(undefined as never);
      return Promise.resolve();
    });
  },
  title: 'Admin/Reservations/Reservation',
  component: ShowReservation,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

const openMenuItem = async (canvasElement: HTMLElement, name: RegExp) => {
  const triggers = canvasElement.querySelectorAll<HTMLElement>(
    '[data-slot="record-actions"] [aria-haspopup="menu"]',
  );
  await userEvent.click(triggers[triggers.length - 1]!);
  await userEvent.click(await screen.findByRole('menuitem', { name }));
};

const dialogIsOpen = async (role: 'dialog' | 'alertdialog' = 'dialog') => {
  await waitFor(() => expect(screen.getByRole(role)).toBeVisible());

  return within(screen.getByRole(role));
};

export const Submitted = meta.story();

export const Reserved = meta.story({ tags: ['variant'], args: { state: 'reserved' } });

export const Lent = meta.story({ tags: ['variant'], args: { state: 'lent' } });

export const Returned = meta.story({ tags: ['variant'], args: { state: 'returned' } });

export const RejectedWithNote = meta.story({ tags: ['variant'], args: { state: 'rejected' } });

export const Cancelled = meta.story({ tags: ['variant'], args: { state: 'cancelled' } });

export const Overdue = meta.story({ tags: ['variant'], args: { state: 'overdue' } });

/** The time passed before anyone answered, so approving is no longer offered. */
export const ExpiredRequest = meta.story({ tags: ['variant'], args: { state: 'expired' } });

/** Approved, but nobody came for it. */
export const NeverCollected = meta.story({ tags: ['variant'], args: { state: 'neverCollected' } });

export const ItemWithOwnPeriod = meta.story({ tags: ['variant'], args: { state: 'ownPeriod' } });

export const MixedStates = meta.story({ args: { state: 'mixed' } });

/** The alert and its button act on the late item alone. */
export const SomeItemsOverdue = meta.story({ tags: ['variant'], args: { state: 'partlyOverdue' } });

export const ManyItems = meta.story({ tags: ['variant'], args: { state: 'manyItems' } });

/** Each unit has its own button when the viewer manages both. */
export const ManagerOfTwoUnits = meta.story({
  tags: ['variant'],
  args: { state: 'twoUnits', access: 'managerOfTwo' },
});

/** The other units' items are decided by their own managers. */
export const ItemsOfOtherUnits = meta.story({ tags: ['variant'], args: { state: 'threeUnits' } });

export const RequesterWaiting = meta.story({ tags: ['variant'], args: { access: 'requester' } });

/** The requester marks approved items as collected. */
export const RequesterCollects = meta.story({ args: { state: 'reserved', access: 'requester' } });

/** Only the unit's manager can close it, so the alert has no button. */
export const RequesterOverdue = meta.story({
  tags: ['variant'],
  args: { state: 'overdue', access: 'requester' },
});

export const ManagerWhoAlsoBooked = meta.story({ tags: ['variant'], args: { access: 'both' } });

export const Reader = meta.story({ args: { access: 'reader' } });

export const Overbooked = meta.story({ tags: ['variant'], args: { state: 'overbooked' } });

export const DecisionHistory = meta.story({
  args: { state: 'history' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(await within(canvasElement).findByTestId('decision-history-toggle'));
    await expect(within(canvasElement).getByTestId('approval-reverted')).toBeVisible();
  },
});

export const NoItems = meta.story({ tags: ['variant'], args: { state: 'empty' } });

export const NoDescription = meta.story({ tags: ['variant'], args: { state: 'noDescription' } });

export const ManyParticipants = meta.story({
  tags: ['variant'],
  args: { state: 'manyParticipants' },
});

export const LongTitle = meta.story({ tags: ['variant'], args: { longTitle: true } });

export const ApproveAll = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    // The record's button; the unit's own one below it reads the same.
    await userEvent.click(
      (await within(canvasElement).findAllByRole('button', { name: 'Tvirtinti (2)' }))[0]!,
    );
    const dialog = await dialogIsOpen();
    await expect(dialog.getByText('Projektorius')).toBeVisible();
    await expect(dialog.getByText('Prailgintuvas')).toBeVisible();
  },
});

export const FilteredByUnit = meta.story({
  tags: ['variant'],
  args: { state: 'threeUnits' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const chip = await canvas.findByRole('button', { name: 'VU SA ChGF · 1' });
    await userEvent.click(chip);
    await expect(chip).toHaveAttribute('aria-pressed', 'true');
  },
});

export const AddItem = meta.story({
  tags: ['variant'],
  args: { state: 'empty' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(
      (await within(canvasElement).findAllByRole('button', { name: 'Pridėti išteklių' }))[0]!,
    );
    await dialogIsOpen();
  },
});

export const EditItem = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const row = canvasElement.querySelector<HTMLElement>('[data-slot="reservation-resource-row"]')!;
    await userEvent.click(within(row).getByRole('button', { name: 'Daugiau veiksmų' }));
    await userEvent.click(await screen.findByRole('menuitem', { name: 'Redaguoti' }));
    const dialog = await dialogIsOpen();
    await expect(dialog.getByText('Projektorius')).toBeVisible();
  },
});

export const Photo = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(
      await within(canvasElement).findByRole('button', {
        name: 'Padidinti nuotrauką: Projektorius',
      }),
    );
    await waitFor(() => expect(document.querySelector('.vel-img')).toBeVisible());
    await expect(screen.getByRole('button', { name: 'Uždaryti' })).toHaveFocus();
  },
});

export const ManagerContacts = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(
      await within(canvasElement).findByRole('button', { name: /Rūta Rutkauskaitė/ }),
    );
    const card = await dialogIsOpen();
    await expect(card.getByRole('link', { name: '+37060000000' })).toBeVisible();
    await expect(card.getByRole('link', { name: 'administratorius@vusa.lt' })).toBeVisible();
  },
});

export const AddParticipant = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(await within(canvasElement).findByTestId('aside-add-participant'));
    await dialogIsOpen();
  },
});

export const Delete = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await openMenuItem(canvasElement, /Ištrinti rezervaciją/);
    const dialog = await dialogIsOpen('alertdialog');
    await expect(dialog.getByRole('button', { name: 'Ištrinti' })).toBeVisible();
    await expect(dialog.getByText('Šis veiksmas negrįžtamas.')).toBeVisible();
  },
});

export const Phone = meta.story({ args: { state: 'mixed' }, ...phoneStory });

export const DarkCheck = meta.story({
  args: { state: 'mixed' },
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

export const SelectAcrossUnits = meta.story({
  tags: ['variant'],
  args: { state: 'twoUnits', access: 'managerOfTwo' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const start = await canvas.findAllByTestId('select-reservation-items');
    await userEvent.click(start[0]!);
    await userEvent.click(canvas.getByRole('checkbox', { name: 'Pažymėti: Projektorius' }));
    await userEvent.click(canvas.getByRole('checkbox', { name: 'Pažymėti: Puodas (27 l)' }));

    const selection = within(canvas.getByRole('region', { name: 'Pažymėta' }));
    await expect(selection.getByText('2')).toBeVisible();
    await expect(selection.queryByRole('button', { name: 'Tvirtinti' })).not.toBeInTheDocument();
    await userEvent.click(selection.getByRole('button', { name: /užbaigti/i }));
    const dialog = await dialogIsOpen();
    await expect(dialog.getByText('Projektorius')).toBeVisible();
    await expect(dialog.getByText('Puodas (27 l)')).toBeVisible();
    await expect(dialog.queryByText('Megafonas')).not.toBeInTheDocument();
  },
});
