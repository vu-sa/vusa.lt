import { mount } from '@vue/test-utils';
import { describe, expect, it, vi, afterEach, beforeEach } from 'vite-plus/test';
import { nextTick } from 'vue';

import ShowReservations from '@/Pages/Admin/Dashboard/ShowReservations.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import type {
  DashboardReservation,
  ReservationPivot,
  ReservationResourceState,
} from '@/Utils/ReservationStatus';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name: string, params: Record<string, unknown> = {}) => {
    const query = Object.entries(params)
      .map(([key, value]) => `${key}=${value}`)
      .join('&');
    return `/mocked/${name}${query ? `?${query}` : ''}`;
  });
});

const counts = { takeBack: 5, lateReturns: 0, approve: 3, handOver: 2, close: 12, mine: 2 };

function pivot(id: string, state: ReservationResourceState): ReservationPivot {
  return {
    id,
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2126-07-20T10:00:00Z',
    returned_at: null,
    updated_at: '2026-07-01T10:00:00Z',
    quantity: 1,
    state,
    approvable: true,
    backtrackable: false,
    cancellable: false,
  };
}

function reservation(
  id: string,
  name: string,
  state: ReservationResourceState = 'created',
): DashboardReservation {
  return {
    id,
    name,
    description: null,
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2126-07-20T10:00:00Z',
    created_at: '2026-07-01T10:00:00Z',
    users: [{ id: 'u1', name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null }],
    resources: [
      {
        id: `r-${id}`,
        name: 'Projektorius',
        tenant: { id: 't', shortname: 'MIF' },
        pivot: pivot(id, state),
      },
    ],
  };
}

const browseCategories = [
  { id: 1, name: 'Garso technika', filter_value: 'Garso technika', count: 10 },
  { id: 2, name: 'Vaizdo technika', filter_value: 'Vaizdo technika', count: 14 },
];

const mountPage = (props: Record<string, unknown>) =>
  mount(ShowReservations, {
    props: {
      managesResources: true,
      reservationCart: null,
      browseCategories,
      counts,
      takeBack: [],
      approve: [],
      handOver: [],
      close: [],
      myUpcoming: [],
      ...props,
    },
    global: { stubs: { ...commonStubs } },
  });

const filled = {
  takeBack: [reservation('0', 'Paskolinta', 'lent')],
  approve: [reservation('1', 'Pateikta', 'created')],
  handOver: [reservation('2', 'Patvirtinta', 'reserved')],
  close: [reservation('3', 'Sena', 'created')],
};

const queueProps = (wrapper: ReturnType<typeof mount>, prop: string) =>
  wrapper.findAllComponents({ name: 'ReservationStepQueue' }).map((queue) => queue.props(prop));

describe('ShowReservations overview', () => {
  it('links every queue to the filtered list it counts, not the rows that were loaded', () => {
    const wrapper = mountPage(filled);

    expect(queueProps(wrapper, 'count')).toEqual([3, 2, 5, 12, 2]);
    expect(queueProps(wrapper, 'href').slice(0, 4)).toEqual([
      '/mocked/reservations.index?scope=administered&state=created&period=open',
      '/mocked/reservations.index?scope=administered&state=reserved&period=open',
      '/mocked/reservations.index?scope=administered&state=lent',
      '/mocked/reservations.index?scope=administered&state=created,reserved&overdue=1',
    ]);
  });

  it('moves returns to the top only when something is late', () => {
    const slots = (wrapper: ReturnType<typeof mount>) =>
      queueProps(wrapper, 'listSlot').slice(0, 3);

    expect(slots(mountPage(filled))).toEqual([
      'reservations-approve',
      'reservations-handOver',
      'reservations-takeBack',
    ]);
    expect(slots(mountPage({ ...filled, counts: { ...counts, lateReturns: 1 } }))).toEqual([
      'reservations-takeBack',
      'reservations-approve',
      'reservations-handOver',
    ]);
  });

  it('moves empty queues to the status list and leaves out old records when there are none', async () => {
    const wrapper = mountPage({});
    await nextTick();

    const status = wrapper.get('[data-slot="overview-status-list"]').text();
    expect(status).toContain('reservations.overview.queues.approve_empty');
    expect(status).not.toContain('reservations.overview.queues.close');
  });

  it("leads each row with its items and offers the step's action", () => {
    const row = mountPage({ approve: filled.approve }).get('[data-slot="reservations-approve"]');

    expect(row.get('a').text()).toContain('Projektorius');
    expect(row.text()).toContain('Jonas Jonaitis · Pateikta');
    expect(row.get('[data-slot="collection-row-actions"]').text()).toContain(
      'reservations.actions.approve',
    );
  });

  it('gives requesters category browsing and the 3-step guide without admin queues', () => {
    const wrapper = mountPage({
      managesResources: false,
      counts: { ...counts, mine: 0 },
      myUpcoming: [],
    });

    expect(wrapper.text()).not.toContain('reservations.overview.queues.');
    expect(wrapper.find('[data-slot="reservation-browse-categories"]').text()).toContain(
      'Garso technika',
    );
    expect(wrapper.find('[data-slot="requester-guide-sidebar"]').text()).toContain(
      'reservations.overview.how_it_works.title',
    );
    expect(wrapper.text()).toContain('reservations.overview.requester_empty_title');
  });
});
