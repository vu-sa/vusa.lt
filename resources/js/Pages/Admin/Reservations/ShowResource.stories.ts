import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowResource from './ShowResource.vue';

const projectorPhoto = '/images/placeholders/projector.webp';

/**
 * Borrowers and equipment managers open this admin record to check availability, current loans and upcoming bookings for one resource.
 * Use the equipment catalogue to compare resources.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowResource, {
    states: { available: 'Available', with_photo: 'With photo', all_out: 'All out', not_reservable: 'Not reservable', overdue: 'Overdue loan' },
    props: (args, title) => ({
      resource: {
        id: 'resource-1',
        name: title('Projektorius'),
        description: null,
        location: 'Universiteto g. 3, Observatorijos kiemelis, Vilnius',
        identifier: 'PR-12',
        capacity: 4,
        is_reservable: args.state !== 'not_reservable',
        tenant: { id: 1, shortname: 'VU SA' },
        category: 'Technika',
        images: args.state === 'with_photo' ? [projectorPhoto] : [],
      },
      availableNow: args.state === 'all_out' ? 0 : 3,
      currentLoans: args.state === 'overdue'
        ? [{ id: 1, reservation_id: null, name: null, href: null, quantity: 1, state: 'lent', start_time: Date.now() - 9e8, end_time: Date.now() - 2e8, overdue: true }]
        : [],
      upcoming: [],
      managers: [],
      history: [],
      reservationCart: null,
      can: { update: isEditor(args), delete: isEditor(args), reserve: args.state !== 'not_reservable' },
    }),
  }),
  title: 'Admin/Resources/Resource',
  component: ShowResource,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const Available = meta.story();

export const WithPhoto = meta.story({ args: { state: 'with_photo' } });

export const AllOut = meta.story({ args: { state: 'all_out' } });

export const NotReservable = meta.story({ args: { state: 'not_reservable' } });

export const OverdueLoan = meta.story({ args: { state: 'overdue' } });
