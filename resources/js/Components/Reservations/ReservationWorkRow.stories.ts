import preview from '#storybook/preview';
import { ROW_LIST_PANEL_CLASS } from '@/Components/Collection/rowList';

import { reservationRowActions } from './reservationRowActions';
import { reservations } from './reservationStoryFixtures';
import ReservationWorkRow from './ReservationWorkRow.vue';

/** A reservation in a queue: the one date that matters for its next step, what to hand over, and to whom. */
const meta = preview.meta({
  title: 'Admin/Reservations/Reservation item row',
  component: ReservationWorkRow,
  globals: { surface: 'admin' },
  args: { reservation: reservations.needsApproval },
  render: (args) => ({
    components: { ReservationWorkRow },
    setup() {
      const panel = ROW_LIST_PANEL_CLASS;

      return { args, panel, reservationRowActions };
    },
    template: `<div class="mx-auto max-w-5xl p-4"><div :class="panel">
      <ReservationWorkRow v-bind="args" :actions="args.perspective === 'mine' ? [] : reservationRowActions(args.reservation)" />
    </div></div>`,
  }),
});

export default meta;

export const NeedsApproval = meta.story();
export const StartsSoon = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.startsSoon },
});
export const Ready = meta.story({ args: { reservation: reservations.ready } });
export const PickupMissed = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.pickupMissed },
});
export const OnLoan = meta.story({ args: { reservation: reservations.onLoan } });
export const DueToday = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.dueToday },
});
export const Late = meta.story({ tags: ['variant'], args: { reservation: reservations.late } });
export const ExpiredRequest = meta.story({ args: { reservation: reservations.expiredRequest } });
export const ExpiredApproval = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.expiredApproval },
});
export const ManyItemsAndParticipants = meta.story({
  args: { reservation: reservations.manyItems },
});
export const LongNames = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.longNames },
});
export const OwnItemPeriod = meta.story({
  tags: ['variant'],
  args: { reservation: reservations.ownItemPeriod },
});
export const Mine = meta.story({ args: { reservation: reservations.ready, perspective: 'mine' } });
export const MineMixed = meta.story({
  args: { reservation: reservations.mixed, perspective: 'mine' },
});

/** Every variant in one list, for judging how rows read next to each other. */
export const AllVariants = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { ReservationWorkRow },
    setup() {
      const panel = ROW_LIST_PANEL_CLASS;
      const rows = Object.values(reservations).filter((row) => row !== reservations.mixed);

      return { panel, rows, reservationRowActions };
    },
    template: `<div class="mx-auto max-w-5xl p-4"><div :class="panel">
      <ReservationWorkRow v-for="row in rows" :key="row.id" :reservation="row" :actions="reservationRowActions(row)" />
    </div></div>`,
  }),
});

export const AllVariantsDarkCheck = AllVariants.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
