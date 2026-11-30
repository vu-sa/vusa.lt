import { describe, expect, it, vi, afterEach, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import ShowReservations from '@/Pages/Admin/Dashboard/ShowReservations.vue';
import { commonStubs } from '@/tests/stubs';
import type { DashboardReservation, ReservationPivot, ReservationResourceState } from '@/Utils/ReservationStatus';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name: string, params: Record<string, unknown> = {}) => {
    const query = Object.entries(params).map(([key, value]) => `${key}=${value}`).join('&');
    return `/mocked/${name}${query ? `?${query}` : ''}`;
  });
});

const counts = { waitingForMe: 3, readyForPickup: 2, lentOut: 5, activeLoans: 4, overdue: 1, cleanup: 12, mine: 2, myOverdue: 0 };

function pivot(id: string, state: ReservationResourceState): ReservationPivot {
  return {
    id,
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2026-07-20T10:00:00Z',
    returned_at: null,
    updated_at: '2026-07-01T10:00:00Z',
    quantity: 1,
    state,
    approvable: true,
    backtrackable: false,
    cancellable: false,
  };
}

function reservation(id: string, name: string, state: ReservationResourceState = 'created'): DashboardReservation {
  return {
    id,
    name,
    description: null,
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2026-07-20T10:00:00Z',
    created_at: '2026-07-01T10:00:00Z',
    users: [{ id: 'u1', name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null }],
    resources: [{ id: `r-${id}`, name: 'Projektorius', tenant: { id: 't', shortname: 'MIF' }, pivot: pivot(id, state) }],
  };
}

const browseCategories = [
  { id: 1, name: 'Garso technika', filter_value: 'Garso technika', count: 10 },
  { id: 2, name: 'Vaizdo technika', filter_value: 'Vaizdo technika', count: 14 },
];

const mountPage = (props: Record<string, unknown>) => mount(ShowReservations, {
  props: {
    managesResources: true,
    reservationCart: null,
    browseCategories,
    counts,
    overdueForMe: [],
    waitingForMe: [],
    activeLoansForMe: [],
    myUpcoming: [],
    ...props,
  },
  global: { stubs: { ...commonStubs } },
});

const hrefs = (wrapper: ReturnType<typeof mount>) =>
  Object.fromEntries(wrapper.findAll('[data-number]').map(link => [link.attributes('data-number'), link.attributes('href')]));

describe('ShowReservations overview', () => {
  it('links every admin pipeline number to the filtered list it counts', () => {
    expect(hrefs(mountPage({}))).toEqual({
      waiting: '/mocked/reservations.index?scope=administered&state=created&period=open',
      ready: '/mocked/reservations.index?scope=administered&state=reserved&period=open',
      lent: '/mocked/reservations.index?scope=administered&state=lent',
      overdue: '/mocked/reservations.index?scope=administered&period=late',
    });
  });

  it('shows a requester their two numbers only when they have active or overdue bookings', () => {
    expect(Object.keys(hrefs(mountPage({ managesResources: false })))).toEqual(['mine', 'my_overdue']);
    expect(Object.keys(hrefs(mountPage({ managesResources: false, counts: { ...counts, mine: 0, myOverdue: 0 } })))).toEqual([]);
  });

  it('puts operational admin queues first in the main column and personal bookings in the sidebar', () => {
    const wrapper = mountPage({
      overdueForMe: [reservation('0', 'Vėluojanti įranga', 'lent')],
      waitingForMe: [reservation('1', 'Kalėdų šventė', 'created')],
      activeLoansForMe: [reservation('3', 'Konferencija', 'reserved')],
      cleanupForMe: [reservation('4', 'Sena rezervacija', 'created')],
      myUpcoming: [reservation('2', 'Stovykla', 'reserved')],
      reservationCart: { name: 'Stovykla', count: 1, start_time: null, end_time: null, problemCount: 0, description: null, expiresAt: null, ttlDays: 14, items: [] },
    });

    const main = wrapper.get('[data-slot="admin-queues-column"]');
    const sidebar = wrapper.get('[data-slot="admin-sidebar"]');

    const mainHtml = main.html();
    expect(mainHtml.indexOf('Vėluojanti įranga')).toBeLessThan(mainHtml.indexOf('Kalėdų šventė'));
    expect(mainHtml.indexOf('Kalėdų šventė')).toBeLessThan(mainHtml.indexOf('Konferencija'));
    expect(mainHtml.indexOf('Konferencija')).toBeLessThan(mainHtml.indexOf('Sena rezervacija'));
    expect(main.text()).toContain('Jonas Jonaitis');

    expect(sidebar.find('[data-slot="reservation-draft-summary"]').exists()).toBe(true);
    expect(sidebar.find('[data-slot="my-reservations"]').text()).toContain('Stovykla');
    expect(sidebar.find('[data-slot="my-reservations"]').text()).toContain('Projektorius');
  });

  it('counts the whole queue, not the rows that were loaded', () => {
    const wrapper = mountPage({ cleanupForMe: [reservation('4', 'Sena rezervacija', 'created')] });

    expect(wrapper.findAllComponents({ name: 'ReservationQueueSection' })
      .map(section => section.props('count'))).toEqual([1, 3, 4, 12]);
  });

  it('moves empty waiting and active queues to the status list while hiding empty overdue', async () => {
    const wrapper = mountPage({});
    await nextTick();

    expect(wrapper.find('[data-slot="reservations-overdue"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="reservations-needing-decision"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="overview-status-list"]').text()).toContain('reservations.overview.attention_empty');
  });

  it('lists what waits for a decision, each row with its action', () => {
    const wrapper = mountPage({ waitingForMe: [reservation('1', 'Kalėdų šventė')] });

    expect(wrapper.find('[data-slot="reservations-needing-decision"]').text()).toContain('Kalėdų šventė');
    expect(wrapper.find('[data-slot="reservation-row-actions"]').text()).toContain('reservations.actions.approve');
  });

  it('gives requesters category browsing and the 3-step guide without admin queues', () => {
    const wrapper = mountPage({
      managesResources: false,
      counts: { ...counts, mine: 0, myOverdue: 0 },
      myUpcoming: [],
    });

    expect(wrapper.text()).not.toContain('reservations.overview.attention');
    expect(wrapper.find('[data-slot="reservation-browse-categories"]').text()).toContain('Garso technika');
    expect(wrapper.find('[data-slot="requester-guide-sidebar"]').text()).toContain('reservations.overview.how_it_works.title');
    expect(wrapper.text()).toContain('reservations.overview.requester_empty_title');
  });
});
