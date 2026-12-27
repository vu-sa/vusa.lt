import { expect, userEvent, waitFor, within } from 'storybook/test';

import { inDocsFrame } from '@/mocks/overlayStory';
import preview from '#storybook/preview';
import { timestamps } from '@/mocks/formFixtures';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';

import ShowForm from './ShowForm.vue';

const formId = 'form-1';
const field = {
  id: 1,
  form_id: formId,
  label: 'Vardas',
  description: null,
  type: 'text',
  subtype: null,
  options: null,
  is_required: true,
  order: 0,
  default_value: null,
  placeholder: null,
  use_model_options: false,
  option_source: null,
  options_model: null,
  options_model_field: null,
  ...timestamps,
};
const registration = {
  id: 1,
  user_id: null,
  form_id: formId,
  ...timestamps,
  field_responses: [{ id: 1, registration_id: 1, form_field_id: field.id, response: { value: 'Ona Onaitė' }, ...timestamps }],
};

const usages = [
  { type: 'page', id: 1, title: 'Prisijunk prie VU SA', public_url: 'https://www.vusa.lt/lt/prisijunk', edit_url: '/mano/pages/1/edit' },
  { type: 'news', id: 2, title: 'Laukiame naujų narių', public_url: null, edit_url: null },
];

/**
 * Form managers open this admin record to review registrations, fields and activity.
 * Use the form editor to change what applicants are asked.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowForm, {
    tabs: ['registracijos', 'laukai', 'naudojama', 'veikla'],
    states: { empty: 'Awaiting registrations', populated: 'With registrations' },
    props: (args, title) => ({
      form: { id: formId, name: title('Narių registracija'), description: null, tenant_id: 1, path: 'nariu-registracija', publish_time: timestamps.created_at, close_time: args.state === 'populated' ? '2026-12-31T21:59:00Z' : null, usages: args.state === 'populated' ? usages : [], deleted_at: null, ...timestamps, form_fields: [field] },
      registrationPanel: { registrations: args.state === 'populated' ? [registration] : [], institutions: [] },
      exportUrl: isEditor(args) ? '/export' : null,
      publicUrl: 'https://www.vusa.lt',
      can: { update: isEditor(args), export: isEditor(args), delete: isEditor(args) },
    }),
  }),
  title: 'Admin/Registrations/Registration form',
  component: ShowForm,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Default = meta.story();

export const WithRegistrations = Default.extend({ args: { state: 'populated' } });

export const Reader = meta.story({ args: { access: 'reader' } });

export const CommentsTab = meta.story({
  args: { tab: 'veikla' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() => expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible());
  },
});
