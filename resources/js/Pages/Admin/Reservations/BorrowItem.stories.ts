import type { Decorator } from '@storybook/vue3-vite';
import { h } from 'vue';

import preview from '#storybook/preview';
import reservationForm from '@/Components/AdminForms/ReservationForm.stories';
import ReservationForm from '@/Components/AdminForms/ReservationForm.vue';
import { processSteps } from '@/mocks/processStep';

import reservationPage from './ShowReservation.stories';
import resourcePage from './ShowResource.stories';

type RecordPage = typeof reservationPage | typeof resourcePage;
type RenderParameters = Parameters<NonNullable<RecordPage['input']['render']>>;

/** A record page as its own stories draw it, in one of their states. */
const recordPage = (page: RecordPage, state: string) => (_args: object, context: unknown) =>
  page.input.render!(
    { ...page.input.args, state } as RenderParameters[0],
    context as RenderParameters[1],
  );

/** One item from the shelf to an event and back, as the borrower and the unit's manager see it. The data is made up. */
const meta = preview.meta({
  title: 'Admin/Processes/Borrow an item',
  globals: { surface: 'admin' },
  parameters: {
    layout: 'fullscreen',
    controls: { disable: true },
    docs: { story: { inline: false, height: '720px' } },
  },
  decorators: [
    processSteps('admin-processes-borrow-an-item', 'daikto-skolinimas', [
      { id: 'reserve', title: 'Choosing the item', who: 'Borrower' },
      { id: 'submit', title: 'Submitting the reservation', who: 'Borrower' },
      { id: 'approve', title: 'Approving it', who: 'Unit manager' },
      { id: 'hand-over', title: 'Handing the item over', who: 'Unit manager' },
      { id: 'take-back', title: 'Taking it back', who: 'Unit manager' },
    ]),
  ],
});

export default meta;

export const Reserve = meta.story({
  name: '1. Reserve',
  render: recordPage(resourcePage, 'available'),
});

export const Submit = meta.story({
  name: '2. Submit',
  decorators: reservationForm.input.decorators as Decorator[],
  parameters: reservationForm.input.parameters,
  render: () => () =>
    h(
      ReservationForm,
      reservationForm.input.args as InstanceType<typeof ReservationForm>['$props'],
    ),
});

export const Approve = meta.story({
  name: '3. Approve',
  render: recordPage(reservationPage, 'created'),
});

export const HandOver = meta.story({
  name: '4. Hand over',
  render: recordPage(reservationPage, 'reserved'),
});

export const TakeBack = meta.story({
  name: '5. Take back',
  render: recordPage(reservationPage, 'lent'),
});
