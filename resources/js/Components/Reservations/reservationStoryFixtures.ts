import type {
  DashboardReservation,
  ReservationPivot,
  ReservationResource,
  ReservationResourceState,
} from '@/Utils/ReservationStatus';

import type {
  ReservationRecordApproval,
  ReservationRecordPayload,
  ReservationRecordResource,
  ReservationTableRow,
} from './types';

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

const people = [
  'Ona Onaitė',
  'Jonas Jonaitis',
  'Austėja Petraitytė',
  'Matas Kazlauskas',
  'Gabija Gabrytė',
  'Lukas Lukošius',
  'Emilija Emilaitė',
  'Dovydas Dovydaitis',
];

const PHOTOS: Record<string, string> = {
  Projektorius: 'projector.webp',
  Megafonas: 'foto2.jpg',
  Boileris: 'foto3.jpg',
  'Puodas (27 l)': 'foto4.jpg',
  'Medinė mentelė': 'foto5.jpg',
  'JBL Kolonėlės': 'foto1.jpg',
  'Trikojis projektoriaus ekranas': 'foto1.jpg',
};
const photoOf = (name: string) => (PHOTOS[name] ? `/images/placeholders/${PHOTOS[name]}` : null);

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
  const {
    name,
    state,
    start,
    end,
    items,
    participants = 1,
    requester = 0,
    approvable = true,
  } = input;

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
      image_url: photoOf(itemName),
      photo_url: photoOf(itemName),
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
  needsApproval: reservationFixture({
    name: 'Žurnalistų Advento vakaras',
    state: 'created',
    start: at(6),
    end: at(7),
    items: [['Boileris']],
  }),
  startsSoon: reservationFixture({
    name: 'Kalėdinis protmūšis',
    state: 'created',
    start: at(1, 9),
    end: at(2, 17),
    items: [['Projektorius'], ['Trikojis projektoriaus ekranas']],
    requester: 1,
  }),
  ready: reservationFixture({
    name: 'Rudens narių mokymai',
    state: 'reserved',
    start: at(4, 9),
    end: at(7, 17),
    items: [['Puodas (27 l)'], ['Medinė mentelė', 3], ['Plastikinis dubuo (16,5 L)', 2]],
    requester: 2,
  }),
  pickupMissed: reservationFixture({
    name: 'Komunikacijos video filmavimas',
    state: 'reserved',
    start: at(-1, 10),
    end: at(3, 17),
    items: [['Mikrofonų komplektas']],
    requester: 3,
  }),
  onLoan: reservationFixture({
    name: 'VU HEMA turnyras',
    state: 'lent',
    start: at(-2, 10),
    end: at(4, 12),
    items: [['JBL Kolonėlės', 2]],
  }),
  dueToday: reservationFixture({
    name: 'PoDi Open Mic',
    state: 'lent',
    start: at(-1),
    end: laterToday(),
    items: [['Trikojis projektoriaus ekranas']],
    requester: 2,
  }),
  late: reservationFixture({
    name: 'Bendruomenės vakaras',
    state: 'lent',
    start: at(-10, 21),
    end: at(-7, 17),
    items: [['Fotoaparatas (Canon Eos 350D)']],
    requester: 1,
  }),
  longLate: reservationFixture({
    name: 'Kuratorių mokymai',
    state: 'lent',
    start: at(-171, 9),
    end: at(-169, 17),
    items: [['Projektorius']],
    requester: 3,
  }),
  expiredRequest: reservationFixture({
    name: 'Padalinio Kalėdinis renginys',
    state: 'created',
    start: at(-11),
    end: at(-7),
    items: [['Boileris/arbatinis (20l)']],
    requester: 2,
  }),
  expiredApproval: reservationFixture({
    name: 'Narių rudens mokymai',
    state: 'reserved',
    start: at(-32, 9),
    end: at(-29, 17),
    items: [['Fotoaparatas (Canon Eos 350D)']],
  }),
  manyItems: reservationFixture({
    name: 'Pirmakursių stovykla',
    state: 'created',
    start: at(12, 9),
    end: at(17, 20),
    participants: 3,
    items: [
      ['Projektorius'],
      ['Projektoriaus balta lenta'],
      ['Prailgintuvas', 4],
      ['Puodas'],
      ['Puodas (8L)'],
      ['Megafonas'],
      ['Vandens pompa'],
    ],
  }),
  longNames: reservationFixture({
    name: 'Pirmakursių stovykla „Atradimų kibirkštis“ ir jai skirti savanorių mokymai',
    state: 'created',
    start: at(9, 18),
    end: at(12, 18),
    items: [
      ['Universalus prisegamas mikrofonas (1 vnt.)', 2],
      ['Perkolatorius kavai / arbatai'],
      ['Trikojis projektoriaus ekranas'],
    ],
    requester: 1,
  }),
  ownItemPeriod: reservationFixture({
    name: 'Fiziko dienos',
    state: 'reserved',
    start: at(3, 9),
    end: at(9, 17),
    items: [['JBL Kolonėlės', 2, { start_time: at(6, 15), end_time: at(7, 12) }]],
    requester: 3,
  }),
  mixed: reservationFixture({
    name: 'Rudens narių mokymai',
    state: 'reserved',
    start: at(-4, 9),
    end: at(2, 17),
    approvable: false,
    items: [
      ['Puodas (27 l)'],
      ['Medinė mentelė', 3, { state: 'lent' }],
      ['Plastikinis dubuo', 2, { state: 'lent' }],
      ['Puodas', 2, { state: 'created' }],
    ],
  }),
};

const UNITS = {
  mif: {
    id: 3,
    shortname: 'VU SA MIF',
    manager: 'Rūta Rutkauskaitė',
    location: 'Naugarduko g. 24',
  },
  vusa: { id: 1, shortname: 'VU SA', manager: 'Tomas Tomauskas', location: 'Universiteto g. 3' },
  chgf: { id: 5, shortname: 'VU SA ChGF', manager: 'Lina Linkutė', location: null },
};

type Unit = keyof typeof UNITS;

/** What decides the actions on a reservation: which units the viewer manages, and whether they are on it. */
export const RESERVATION_VIEWERS = {
  manager: { label: 'Unit manager', manages: ['mif'], participant: false },
  managerOfTwo: { label: 'Manager of two units', manages: ['mif', 'vusa'], participant: false },
  requester: { label: 'Requester', manages: [], participant: true },
  both: { label: 'Manager who also booked', manages: ['mif'], participant: true },
  reader: { label: 'Reader', manages: [], participant: false },
} satisfies Record<string, { label: string; manages: Unit[]; participant: boolean }>;

export type ReservationViewer = keyof typeof RESERVATION_VIEWERS;

const person = (name: string) => ({ id: name, name, profile_photo_path: null });

/** A decision on an item, `daysAgo` before today. */
export function approval(
  decision: 'approved' | 'rejected' | 'cancelled',
  by: string,
  daysAgo: number,
  extra: Partial<ReservationRecordApproval> = {},
): ReservationRecordApproval {
  return {
    id: `${decision}-${daysAgo}`,
    decision,
    step: 1,
    notes: null,
    created_at: at(-daysAgo, 10),
    reverted_at: null,
    reversion_notes: null,
    user: person(by),
    reverted_by: null,
    ...extra,
  };
}

/** The decisions that must have happened for an item to be in this state, newest first. */
function decisionsUpTo(
  state: ReservationResourceState,
  manager: string,
): ReservationRecordApproval[] {
  if (state === 'rejected' || state === 'cancelled') {
    return [approval(state, manager, 2)];
  }

  const steps = ['created', 'reserved', 'lent', 'returned'].indexOf(state);

  return Array.from({ length: steps }, (_, index) => approval('approved', manager, index + 1));
}

export interface RecordItemInput {
  name: string;
  state?: ReservationResourceState;
  unit?: Unit;
  quantity?: number;
  /** Its own period, when it differs from the reservation's. */
  period?: [start: string, end: string];
  /** Left over in the period; below zero the item is overbooked. */
  free?: number;
  approvals?: ReservationRecordApproval[];
}

export interface RecordInput {
  name: string;
  description?: string | null;
  period?: [start: string, end: string];
  items: RecordItemInput[];
  participants?: number;
}

/** The whole payload of the reservation page, with the flags `ReservationPresenter` would give this viewer. */
export function reservationRecord(input: RecordInput, viewer: ReservationViewer) {
  const {
    name,
    description = 'Ištekliai bus naudojami renginiui.',
    period = [at(5, 9), at(6, 17)],
    items,
    participants = 1,
  } = input;
  const { manages, participant }: { manages: Unit[]; participant: boolean } =
    RESERVATION_VIEWERS[viewer];

  const resources = items.map(
    (item, index): ReservationRecordResource & ReservationTableRow['resources'][number] => {
      const { state = 'created', unit = 'mif', quantity = 1, free = 5 } = item;
      const [start, end] = item.period ?? period;
      const { manager, location, ...tenant } = UNITS[unit];
      const managed = manages.includes(unit);
      const approvals = item.approvals ?? decisionsUpTo(state, manager);

      return {
        id: `resource-${index}`,
        name: item.name,
        image_url: photoOf(item.name),
        photo_url: photoOf(item.name),
        location,
        identifier: null,
        capacity: 5,
        tenant,
        managers: [
          { ...person(manager), email: 'administratorius@vusa.lt', phone: '+37060000000' },
        ],
        lowestCapacityAtDateTimeRange: free,
        can_edit: managed,
        pivot: {
          id: index + 1,
          reservation_id: 'reservation-1',
          resource_id: `resource-${index}`,
          state,
          state_properties: { tagType: 'default', description: '' },
          quantity,
          start_time: start,
          end_time: end,
          returned_at: state === 'returned' ? at(-1) : null,
          created_at: at(-7),
          updated_at: at(-1),
          approvable: managed,
          backtrackable:
            managed &&
            ['reserved', 'lent', 'returned'].includes(state) &&
            approvals.some(({ decision, reverted_at }) => decision === 'approved' && !reverted_at),
          cancellable: participant && ['created', 'reserved'].includes(state),
          lendable: participant && !managed && state === 'reserved',
          approvals,
        },
      };
    },
  );

  const reservation = {
    id: 'reservation-1',
    name,
    description,
    start_time: period[0],
    end_time: period[1],
    created_at: at(-7),
    updated_at: at(-1),
    users: Array.from({ length: participants }, (_, index) => ({
      id: `user-${index}`,
      name: people[index % people.length]!,
      email: 'narys@vusa.lt',
      phone: index % 2 === 0 ? '+37060000000' : null,
      profile_photo_path: null,
    })),
    resources,
  } satisfies ReservationRecordPayload & ReservationTableRow;

  const isManager =
    items.some(({ unit = 'mif' }) => manages.includes(unit)) ||
    (items.length === 0 && manages.length > 0);

  return {
    reservation,
    decisionTarget: reservation,
    can: {
      update: participant || isManager,
      delete:
        isManager || (participant && resources.every(({ pivot }) => pivot.state === 'created')),
      addUsers: participant || isManager,
    },
  };
}
