import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowSupportRequest from './ShowSupportRequest.vue';

const availableStatuses = ['new', 'reviewing', 'planned', 'in_progress', 'done', 'declined'].map(value => ({ value, label: value, badgeVariant: 'default' }));

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowSupportRequest, {
    states: { new: 'New', in_progress: 'In progress', done: 'Done' },
    props: (args, title) => ({
      supportRequest: {
        id: 'request-1', support_service_id: 1, support_request_type_id: 1, support_request_area_id: 1, visibility: 'private', status: args.state, title: title('Klaidingai įvesta pavardė'),
        description: 'Puslapyje pavardė įvesta neteisingai.', context_url: 'https://www.vusa.lt/lt/kontaktai', created_at: '2026-09-14T10:00:00Z',
        creator: { id: 'user-1', name: 'Ona Onaitė' }, type: { id: 1, name: 'Klaida' }, involved_users: [], media: [],
      },
      availableStatuses, assignees: [{ id: 'user-2', name: 'Jonas Jonaitis' }],
      permissions: { can_update: isEditor(args), can_update_status: isEditor(args), can_assign: isEditor(args), can_manage_involved: isEditor(args), can_delete: isEditor(args), can_restore: false },
    }),
  }),
  title: 'Record pages/Support request',
};

export default meta;

export const New: RecordStory = { args: {} };

export const Done: RecordStory = { args: { state: 'done' } };

export const Reader: RecordStory = { args: { access: 'reader' } };
