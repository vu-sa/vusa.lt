import { mocked } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { router, useForm } from '@/mocks/inertia.storybook';

import ReservationResourceForm from './ReservationResourceForm.vue';

/** Adds a resource to a reservation, or changes its quantity and period. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Reservations/Reservation item form',
  component: ReservationResourceForm,
  globals: { surface: 'admin' },
  // The form waits for the resources free in its period.
  beforeEach: () => {
    mocked(router.reload).mockImplementation((options?: { onSuccess?: (page: never) => void }) => {
      options?.onSuccess?.(undefined as never);
      return Promise.resolve();
    });
  },
  args: {
    reservationResourceForm: useForm({
      id: 'booking-1',
      resource_id: 'resource-1',
      reservation_id: 'reservation-1',
      quantity: 2,
      start_time: Date.parse('2026-10-02T09:00:00+03:00'),
      end_time: Date.parse('2026-10-04T17:00:00+03:00'),
    }) as never,
    reservationResourceFormRouteName: 'reservationResources.update',
    currentlyUsedCapacity: 2,
    allResources: [
      {
        id: 'resource-1',
        name: 'Projektorius',
        capacity: 3,
        is_reservable: true,
        lowestCapacityAtDateTimeRange: 3,
        tenant: { shortname: 'VU SA' },
      },
    ] as never,
  },
});

export default meta;

export const Edit = meta.story();

export const Create = meta.story({
  args: {
    reservationResourceForm: useForm({
      id: undefined,
      resource_id: null,
      reservation_id: 'reservation-1',
      quantity: 1,
      start_time: Date.parse('2026-10-02T09:00:00+03:00'),
      end_time: Date.parse('2026-10-04T17:00:00+03:00'),
    }) as never,
    reservationResourceFormRouteName: 'reservationResources.store',
    currentlyUsedCapacity: 0,
  },
});
