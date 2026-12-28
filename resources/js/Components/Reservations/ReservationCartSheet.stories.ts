import { defineComponent, h, onBeforeUnmount, watch, type Component } from 'vue';

import preview from '#storybook/preview';
import { cartFixture } from '@/mocks/adminCollectionFixtures';
import { formStage } from '@/mocks/formStory';
import { openOverlay, overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import ReservationCartSheet from './ReservationCartSheet.vue';
import { useReservationCart } from './useReservationCart';

const CartOverlay = defineComponent({
  props: { open: Boolean },
  emits: ['update:open'],
  setup(props, { emit }) {
    const { sheetOpen } = useReservationCart();
    watch(
      () => props.open,
      (open) => {
        sheetOpen.value = open;
      },
      { immediate: true },
    );
    watch(sheetOpen, (open) => emit('update:open', open));
    onBeforeUnmount(() => {
      sheetOpen.value = false;
    });
    return () => h(ReservationCartSheet);
  },
});

/**
 * Borrowers use this sheet to review equipment, availability and dates before starting a reservation.
 * Use the reservation record to review a request already submitted.
 */
const meta = preview.meta({
  ...overlayStory(CartOverlay, 'Atidaryti rezervacijos krepšelį'),
  title: 'Admin/Reservations/Cart',
  component: ReservationCartSheet as Component,
  globals: { surface: 'admin' },
  decorators: [formStage({ pageProps: { reservationCart: cartFixture } })],
  parameters: { controls: { include: [] }, docs: { story: { inline: false, height: '240px' } } },
});

export default meta;

export const AvailabilityConflict = meta.story({ play: openOverlay });
export const Empty = meta.story({
  parameters: { pageProps: { reservationCart: null } },
  play: openOverlay,
});
export const Phone = meta.story({ ...phoneStory, play: openOverlay });
