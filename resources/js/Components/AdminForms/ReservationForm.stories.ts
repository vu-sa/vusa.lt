import preview from '#storybook/preview';
import { formStage, pageForm } from '@/mocks/formStory';

import ReservationForm from './ReservationForm.vue';

const cart = {
  name: 'Pirmakursių stovykla',
  description: 'Reikia garso įrangos ir projektoriaus.',
  start_time: new Date(2026, 9, 2, 9, 0).getTime(),
  end_time: new Date(2026, 9, 4, 17, 0).getTime(),
  count: 2,
  problemCount: 0,
  expiresAt: null,
  ttlDays: 14,
  items: [
    {
      id: 1,
      resource_id: 'resource-1',
      name: 'Projektorius',
      tenant_shortname: 'VU SA',
      image_url: null,
      capacity: 3,
      quantity: 1,
      available: 3,
      problem: null,
    },
    {
      id: 2,
      resource_id: 'resource-2',
      name: 'Garso kolonėlė',
      tenant_shortname: 'VU SA MIF',
      image_url: null,
      capacity: 2,
      quantity: 2,
      available: 2,
      problem: null,
    },
  ],
};

const checkout = pageForm({ pageProps: { reservationCart: cart } });

/** Checkout of the reservation cart; the draft is saved while typing. */
const meta = preview.meta({
  ...checkout,
  title: 'Admin/Reservations/Reservation form',
  component: ReservationForm,
  globals: { surface: 'admin' },
  parameters: { ...checkout.parameters, controls: { exclude: ['cart', 'defaultPeriod'] } },
  args: {
    cart,
    defaultPeriod: { start: cart.start_time, end: cart.end_time },
  },
});

export default meta;

export const WithItems = meta.story();

export const Empty = meta.story({ args: { cart: null }, decorators: [formStage()] });
