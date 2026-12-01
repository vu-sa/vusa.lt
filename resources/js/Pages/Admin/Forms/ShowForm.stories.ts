import type { Meta } from '@storybook/vue3-vite';

import { isEditor, recordPageMeta, type RecordStory, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowForm from './ShowForm.vue';

const meta: Meta<RecordStoryArgs> = {
  ...recordPageMeta(ShowForm, {
    props: (args, title) => ({
      form: { id: 'form-1', name: { lt: title('Narių registracija'), en: '' }, form_fields: [], tenant: { id: 1, shortname: 'VU SA' } },
      registrations: [], institutions: [], exportUrl: '/export', publicUrl: 'https://www.vusa.lt', can: { update: isEditor(args), export: isEditor(args), delete: isEditor(args) },
    }),
  }),
  title: 'Record pages/Form',
};

export default meta;

export const Default: RecordStory = { args: {} };

export const Reader: RecordStory = { args: { access: 'reader' } };
