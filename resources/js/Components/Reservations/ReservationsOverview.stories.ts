import { computed } from 'vue';

import preview from '#storybook/preview';
import ShowReservations from '@/Pages/Admin/Dashboard/ShowReservations.vue';
import type { DashboardReservation } from '@/Utils/ReservationStatus';

import { reservations } from './reservationStoryFixtures';

interface PageArgs {
  manages: boolean;
  approve?: DashboardReservation[];
  handOver?: DashboardReservation[];
  takeBack?: DashboardReservation[];
  close?: DashboardReservation[];
  closeCount?: number;
  mine?: DashboardReservation[];
}

const categories = [
  { id: 1, name: 'Garso technika', filter_value: 'Garso technika', count: 12 },
  { id: 2, name: 'Virtuvės įranga', filter_value: 'Virtuvės įranga', count: 23 },
  { id: 3, name: 'Vaizdo technika', filter_value: 'Vaizdo technika', count: 9 },
  { id: 4, name: 'Elektra', filter_value: 'Elektra', count: 14 },
];

function pageProps({ manages, approve = [], handOver = [], takeBack = [], close = [], closeCount, mine = [] }: PageArgs) {
  const isLate = (row: DashboardReservation) => row.resources.some(({ pivot }) => new Date(pivot.end_time!) < new Date());

  return {
    managesResources: manages,
    reservationCart: null,
    browseCategories: categories,
    counts: {
      approve: approve.length,
      handOver: handOver.length,
      takeBack: takeBack.length,
      lateReturns: takeBack.filter(isLate).length,
      close: closeCount ?? close.length,
      mine: mine.length,
    },
    approve,
    handOver,
    takeBack,
    close,
    myUpcoming: mine,
  };
}

/** The Rezervacijos overview, rendered through its page for each kind of visitor. */
const meta = preview.type<{ args: PageArgs }>().meta({
  title: 'Admin/Features/Reservations/Overview page',
  component: ShowReservations as unknown as new () => { $props: PageArgs },
  tags: ['!autodocs'],
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
  args: { manages: true, approve: [], handOver: [], takeBack: [], close: [], mine: [] },
  render: args => ({
    components: { ShowReservations },
    setup: () => ({ pageProps: computed(() => pageProps(args)) }),
    template: '<div class="p-4 md:p-8"><ShowReservations v-bind="pageProps" /></div>',
  }),
});

export default meta;

const r = reservations;

export const BusyAdministrator = meta.story({
  args: {
    takeBack: [r.late, r.dueToday, r.onLoan, r.longLate],
    approve: [r.startsSoon, r.needsApproval, r.longNames, r.manyItems],
    handOver: [r.pickupMissed, r.ready, r.ownItemPeriod],
    close: [r.expiredRequest, r.expiredApproval],
    closeCount: 19,
    mine: [r.mixed],
  },
});

export const QuietAdministrator = meta.story({ args: { takeBack: [r.onLoan] } });

export const OnlyOldRecords = meta.story({ args: { close: [r.expiredRequest, r.expiredApproval], closeCount: 19 } });

export const Member = meta.story({ args: { manages: false, mine: [r.mixed, r.ready, r.needsApproval] } });

export const NewMember = meta.story({ args: { manages: false } });
