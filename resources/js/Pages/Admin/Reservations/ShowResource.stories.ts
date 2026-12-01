import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowResource from './ShowResource.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowResource, {
    states: { available: 'Available', all_out: 'All out', not_reservable: 'Not reservable', overdue: 'Overdue loan' },
    props: (args, title) => ({
      resource: {
        id: 'resource-1', name: title('Projektorius'), description: null, location: 'Universiteto g. 3, Observatorijos kiemelis, Vilnius', identifier: 'PR-12', capacity: 4, is_reservable: args.state !== 'not_reservable',
        tenant: { id: 1, shortname: 'VU SA' }, category: 'Technika', images: [],
      },
      availableNow: args.state === 'all_out' ? 0 : 3,
      currentLoans: args.state === 'overdue'
        ? [{ id: 1, reservation_id: null, name: null, href: null, quantity: 1, state: 'lent', start_time: Date.now() - 9e8, end_time: Date.now() - 2e8, overdue: true }]
        : [],
      upcoming: [], managers: [], history: [], reservationCart: null,
      can: { update: isEditor(args), delete: isEditor(args), reserve: args.state !== 'not_reservable' },
    }),
  }),
  title: 'Record pages/Resource',
};

export default meta;

export const Available: RecordStory = { args: {} };

export const AllOut: RecordStory = { args: { state: 'all_out' } };

export const NotReservable: RecordStory = { args: { state: 'not_reservable' } };

export const OverdueLoan: RecordStory = { args: { state: 'overdue' } };
