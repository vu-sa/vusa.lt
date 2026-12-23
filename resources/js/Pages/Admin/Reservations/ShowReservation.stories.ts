import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowReservation from './ShowReservation.vue';

const day = 24 * 60 * 60 * 1000;
const at = (offset: number) => new Date(Date.now() + offset * day).toISOString();

const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowReservation, {
    states: { created: 'Submitted', reserved: 'Reserved', overdue: 'Overdue' },
    props: (args, title) => {
      const editor = isEditor(args);
      const overdue = args.state === 'overdue';
      const [start, end] = overdue ? [at(-6), at(-3)] : [at(5), at(6)];
      const reservation = {
        id: 'reservation-1',
        name: title('Žurnalistų advento vakaras'),
        description: 'Ištekliai bus naudojami renginiui.',
        start_time: start,
        end_time: end,
        created_at: at(-7),
        updated_at: at(-7),
        users: [{ id: 'user-1', name: 'Ona Onaitė', email: 'ona@vusa.lt', phone: '+37060000000', profile_photo_path: null }],
        resources: [{
          id: 'resource-1',
          name: 'Projektorius',
          image_url: null,
          location: 'Naugarduko g. 24',
          identifier: null,
          capacity: 5,
          tenant: { id: 3, shortname: 'VU SA MIF' },
          managers: [],
          lowestCapacityAtDateTimeRange: 5,
          can_edit: editor,
          pivot: {
            id: 1,
            reservation_id: 'reservation-1',
            resource_id: 'resource-1',
            state: overdue ? 'lent' : args.state,
            state_properties: { tagType: 'default', description: '' },
            quantity: 1,
            start_time: start,
            end_time: end,
            returned_at: null,
            created_at: at(-7),
            updated_at: at(-7),
            approvable: editor,
            backtrackable: false,
            cancellable: editor,
            approvals: [],
          },
        }],
      };

      return { reservation, decisionTarget: reservation, can: { update: editor, delete: editor, addUsers: editor }, allResources: [] };
    },
  }),
  title: 'Admin/Record pages/Reservation',
  component: ShowReservation,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const Submitted = meta.story();

export const Reserved = meta.story({ args: { state: 'reserved' } });

export const Overdue = meta.story({ args: { state: 'overdue' } });

export const Reader = meta.story({ args: { access: 'reader' } });
