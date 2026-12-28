import preview from '#storybook/preview';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowSupportRequest from './ShowSupportRequest.vue';

const availableStatuses = ['new', 'reviewing', 'planned', 'in_progress', 'done', 'declined'].map(
  (value) => ({ value, label: value, badgeVariant: 'default' }),
);

/**
 * Staff open this admin record to read a help request, review its evidence and follow the discussion.
 * Staff with permission can also assign it or change its status.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowSupportRequest, {
    states: { new: 'New', in_progress: 'In progress', done: 'Done' },
    props: (args, title) => ({
      supportRequest: {
        id: 'request-1',
        support_service_id: 1,
        support_request_type_id: 1,
        support_request_area_id: 1,
        visibility: 'private',
        status: args.state,
        title: title('Klaidingai įvesta pavardė'),
        description: 'Puslapyje pavardė įvesta neteisingai.',
        context_url: 'https://www.vusa.lt/lt/kontaktai',
        created_at: '2026-09-14T10:00:00Z',
        creator: { id: 'user-1', name: 'Ona Onaitė' },
        type: { id: 1, name: 'Klaida' },
        involved_users: [],
        media: [],
      },
      availableStatuses,
      assignees: [{ id: 'user-2', name: 'Jonas Jonaitis' }],
      permissions: {
        can_update: isEditor(args),
        can_update_status: isEditor(args),
        can_assign: isEditor(args),
        can_manage_involved: isEditor(args),
        can_delete: isEditor(args),
        can_restore: false,
      },
    }),
  }),
  title: 'Admin/System/Support request',
  component: ShowSupportRequest,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const New = meta.story();

export const Done = meta.story({ tags: ['variant'], args: { state: 'done' } });

export const Reader = meta.story({ args: { access: 'reader' } });
