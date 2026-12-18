import preview from '#storybook/preview';
import { isEditor, recordPageMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowForm from './ShowForm.vue';

const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowForm, {
    props: (args, title) => ({
      form: { id: 'form-1', name: { lt: title('Narių registracija'), en: '' }, form_fields: [], tenant: { id: 1, shortname: 'VU SA' } },
      registrationPanel: { registrations: [], institutions: [] },
      exportUrl: '/export',
      publicUrl: 'https://www.vusa.lt',
      can: { update: isEditor(args), export: isEditor(args), delete: isEditor(args) },
    }),
  }),
  title: 'Admin/Record pages/Form',
  tags: ['record-page', '!autodocs'],
});

export default meta;

export const Default = meta.story();

export const Reader = meta.story({ args: { access: 'reader' } });
