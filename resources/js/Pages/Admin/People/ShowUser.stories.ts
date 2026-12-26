import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowUser from './ShowUser.vue';

const duty = (id: string, name: string, end: string | null) => ({
  id,
  name,
  places_to_occupy: 1,
  institution: { id: 'institution-1', name: 'VU Diskriminacijos, priekabiavimo, smurto ir persekiojimo atvejų nagrinėjimo komisija', is_active: true, tenant: { shortname: 'VU SA' } },
  pivot: { id: `term-${id}`, start_date: '2023-05-01', end_date: end },
});

/**
 * Staff open this admin record to review a member's profile and duty assignments.
 * Use the representative record to focus on representation activity and learning progress.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowUser, {
    props: (args, title) => ({
      user: {
        id: 'user-1',
        name: title('Ona Onaitė'),
        email: 'ona@vusa.lt',
        phone: '+370 600 00000',
        pronouns: 'ji/jos',
        show_pronouns: true,
        has_password: true,
        current_duties: [duty('1', 'Studentų atstovas', null), duty('2', 'Koordinatorius', null)],
        upcoming_duties: [],
        previous_duties: [duty('3', 'Kuratorius', '2024-06-30')],
      },
      tasks: [],
      taskStats: { total: 16, completed: 4, pending: 12, overdue: 0, autoCompleting: 0 },
      can: { update: isEditor(args), delete: isEditor(args), managePasswords: isEditor(args), updateSuperAdmin: false, viewActivityRequests: false },
    }),
  }),
  title: 'Admin/People/Member',
  component: ShowUser,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const Default = meta.story();

export const Reader = meta.story({ args: { access: 'reader' } });
