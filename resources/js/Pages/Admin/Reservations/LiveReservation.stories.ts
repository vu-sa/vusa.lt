import { expect, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  reservationRecord,
  type RecordItemInput,
} from '@/Components/Reservations/reservationStoryFixtures';
import { liveRecordStage, type LiveEdit } from '@/mocks/liveRecord';
import { inDocsFrame } from '@/mocks/overlayStory';

import reservationPage from './ShowReservation.stories';
import ShowReservation from './ShowReservation.vue';

type ReservationProps = ReturnType<typeof reservationRecord>;

const ruta = { id: 'ruta', name: 'Rūta Rutkauskaitė' };
const ona = { id: 'ona', name: 'Ona Petraitytė' };

const items =
  (change: (current: RecordItemInput[]) => RecordItemInput[]) =>
  (props: ReservationProps): ReservationProps => {
    const { name, resources } = props.reservation;
    const current = resources.map(({ name: item, pivot }): RecordItemInput => ({
      name: item,
      state: pivot.state,
      quantity: pivot.quantity,
    }));

    return { ...props, ...reservationRecord({ name, items: change(current) }, 'requester') };
  };
const changeItem = (name: string, changes: Partial<RecordItemInput>) =>
  items((current) => current.map((item) => (item.name === name ? { ...item, ...changes } : item)));

const approve: LiveEdit<ReservationProps> = {
  label: 'Rūta approves the projector',
  actor: ruta,
  apply: changeItem('Projektorius', { state: 'reserved' }),
};
const quantity: LiveEdit<ReservationProps> = {
  label: 'Ona changes a quantity',
  actor: ona,
  apply: changeItem('Prailgintuvas', { quantity: 2 }),
};
const add: LiveEdit<ReservationProps> = {
  label: 'Ona adds an item',
  actor: ona,
  apply: items((current) => [...current, { name: 'Megafonas' }]),
};
const reject: LiveEdit<ReservationProps> = {
  label: 'Rūta rejects the extension leads',
  actor: ruta,
  apply: changeItem('Prailgintuvas', { state: 'rejected' }),
};

const EDITS = [approve, quantity, add, reject];

/**
 * Your reservation while the unit's manager and a colleague work on it. Press a button in the top bar to make one
 * of their changes: an approved item slides over to its next step, a new one opens, a new quantity rises into place.
 */
const meta = preview.meta({
  title: 'Admin/Reservations/Reservation live changes',
  component: ShowReservation as Component,
  globals: { surface: 'admin' },
  parameters: {
    layout: 'fullscreen',
    controls: { disable: true },
    docs: { story: { inline: false, height: '720px' } },
  },
  tags: ['record-page'],
  render: (_args, context) => {
    type RenderParameters = Parameters<NonNullable<typeof reservationPage.input.render>>;
    const page = reservationPage.input.render!(
      { ...reservationPage.input.args, access: 'requester' } as RenderParameters[0],
      context as unknown as RenderParameters[1],
    ) as object;

    return liveRecordStage(page, 'records.reservation.reservation-1', EDITS);
  },
});

export default meta;

/** Try it yourself. */
export const SomeoneElseEdits = meta.story({ name: 'Someone else edits' });

export const ItemApproved = meta.story({
  name: 'An item is approved',
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="live-update-mark"]')).not.toBeNull(),
    );
    within(canvasElement).getByText(approve.label).closest('button')!.click();
    const row = () =>
      canvasElement.querySelector<HTMLElement>('[data-step="handOver"] [data-row-key="1"]');
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-tally="changed"]')).toHaveTextContent('1'),
    );
    await expect(
      canvasElement.querySelectorAll('[data-slot="reservation-step-group"]'),
    ).toHaveLength(2);
    await expect(row()).not.toBeNull();
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches)
      await expect(row()!.getAnimations().length).toBeGreaterThan(0);
  },
});
