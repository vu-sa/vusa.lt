import type { DashboardReservation, ReservationPivot, ReservationResource, ReservationResourceState } from '@/Utils/ReservationStatus';

const HOUR = 60 * 60 * 1000;

/** A moment `days` from today at a full hour, so rows read like real bookings on any day. */
export function at(days: number, hour = 12): string {
  const date = new Date();
  date.setDate(date.getDate() + days);
  date.setHours(hour, 0, 0, 0);

  return date.toISOString();
}

/** In two hours, or just before midnight when that would already be tomorrow. */
const laterToday = (): string => {
  const midnight = new Date();
  midnight.setHours(23, 59, 0, 0);

  return new Date(Math.min(Date.now() + 2 * HOUR, midnight.getTime())).toISOString();
};

const people = ['Ona Onaitė', 'Jonas Jonaitis', 'Austėja Petraitytė', 'Matas Kazlauskas'];

type ItemInput = [name: string, quantity?: number, pivot?: Partial<ReservationPivot>];

export interface ReservationInput {
  name: string;
  state: ReservationResourceState;
  start: string;
  end: string;
  items: ItemInput[];
  participants?: number;
  requester?: number;
  approvable?: boolean;
}

export function reservationFixture(input: ReservationInput): DashboardReservation {
  const { name, state, start, end, items, participants = 1, requester = 0, approvable = true } = input;

  return {
    id: name,
    name,
    description: 'Ištekliai bus naudojami renginiui.',
    start_time: start,
    end_time: end,
    created_at: at(-20),
    users: Array.from({ length: participants }, (_, index) => ({
      id: `user-${index}`,
      name: people[(requester + index) % people.length]!,
      email: null,
      profile_photo_path: null,
    })),
    resources: items.map(([itemName, quantity = 1, pivot = {}], index): ReservationResource => ({
      id: `resource-${index}`,
      name: itemName,
      tenant: { id: 1, shortname: 'VU SA' },
      pivot: {
        id: `${name}-${index}`,
        start_time: start,
        end_time: end,
        returned_at: null,
        updated_at: at(-20),
        quantity,
        state,
        approvable,
        backtrackable: state === 'reserved' || state === 'lent',
        cancellable: false,
        ...pivot,
      },
    })),
  };
}

export const reservations = {
  needsApproval: reservationFixture({ name: 'Žurnalistų Advento vakaras', state: 'created', start: at(6), end: at(7), items: [['Boileris']] }),
  startsSoon: reservationFixture({ name: 'Kalėdinis protmūšis', state: 'created', start: at(1, 9), end: at(2, 17), items: [['Projektorius'], ['Trikojis projektoriaus ekranas']], requester: 1 }),
  ready: reservationFixture({ name: 'Rudens narių mokymai', state: 'reserved', start: at(4, 9), end: at(7, 17), items: [['Puodas (27 l)'], ['Medinė mentelė', 3], ['Plastikinis dubuo (16,5 L)', 2]], requester: 2 }),
  pickupMissed: reservationFixture({ name: 'Komunikacijos video filmavimas', state: 'reserved', start: at(-1, 10), end: at(3, 17), items: [['Mikrofonų komplektas']], requester: 3 }),
  onLoan: reservationFixture({ name: 'VU HEMA turnyras', state: 'lent', start: at(-2, 10), end: at(4, 12), items: [['JBL Kolonėlės', 2]] }),
  dueToday: reservationFixture({ name: 'PoDi Open Mic', state: 'lent', start: at(-1), end: laterToday(), items: [['Trikojis projektoriaus ekranas']], requester: 2 }),
  late: reservationFixture({ name: 'Bendruomenės vakaras', state: 'lent', start: at(-10, 21), end: at(-7, 17), items: [['Fotoaparatas (Canon Eos 350D)']], requester: 1 }),
  longLate: reservationFixture({ name: 'Kuratorių mokymai', state: 'lent', start: at(-171, 9), end: at(-169, 17), items: [['Projektorius']], requester: 3 }),
  expiredRequest: reservationFixture({ name: 'Padalinio Kalėdinis renginys', state: 'created', start: at(-11), end: at(-7), items: [['Boileris/arbatinis (20l)']], requester: 2 }),
  expiredApproval: reservationFixture({ name: 'Narių rudens mokymai', state: 'reserved', start: at(-32, 9), end: at(-29, 17), items: [['Fotoaparatas (Canon Eos 350D)']] }),
  manyItems: reservationFixture({ name: 'Pirmakursių stovykla', state: 'created', start: at(12, 9), end: at(17, 20), participants: 3, items: [['Projektorius'], ['Projektoriaus balta lenta'], ['Prailgintuvas', 4], ['Puodas'], ['Puodas (8L)'], ['Megafonas'], ['Vandens pompa']] }),
  longNames: reservationFixture({ name: 'Pirmakursių stovykla „Atradimų kibirkštis“ ir jai skirti savanorių mokymai', state: 'created', start: at(9, 18), end: at(12, 18), items: [['Universalus prisegamas mikrofonas (1 vnt.)', 2], ['Perkolatorius kavai / arbatai'], ['Trikojis projektoriaus ekranas']], requester: 1 }),
  ownItemPeriod: reservationFixture({ name: 'Fiziko dienos', state: 'reserved', start: at(3, 9), end: at(9, 17), items: [['JBL Kolonėlės', 2, { start_time: at(6, 15), end_time: at(7, 12) }]], requester: 3 }),
  mixed: reservationFixture({
    name: 'Rudens narių mokymai',
    state: 'reserved',
    start: at(-4, 9),
    end: at(2, 17),
    approvable: false,
    items: [['Puodas (27 l)'], ['Medinė mentelė', 3, { state: 'lent' }], ['Plastikinis dubuo', 2, { state: 'lent' }], ['Puodas', 2, { state: 'created' }]],
  }),
};
