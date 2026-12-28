import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { timestamps } from '@/mocks/formFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import RegistrationTable from './Components/RegistrationTable.vue';
import ShowForm from './ShowForm.vue';

const formId = 'form-1';
const field = {
  id: 1,
  form_id: formId,
  label: 'Vardas',
  description: null,
  type: 'text',
  subtype: null,
  options: [],
  is_required: true,
  order: 0,
  default_value: null,
  placeholder: null,
  use_model_options: false,
  option_source: null,
  ...timestamps,
};
const course = {
  ...field,
  id: 2,
  label: 'Kursas',
  type: 'enum',
  is_required: false,
  order: 1,
  options: [
    { value: '1', label: 'Pirmas' },
    { value: '2', label: 'Antras' },
  ],
};
const people = ['Ona Onaitė', 'Jonas Jonaitis', 'Ieva Ievaitė', 'Tomas Tomaitis'];
const rows = Array.from({ length: 15 }, (_, index) => ({
  id: 447 - index,
  created_at: timestamps.created_at,
  answers: { 1: people[index % people.length], 2: String((index % 2) + 1) },
}));
const panel = {
  total: 447,
  latest_at: timestamps.created_at,
  rows,
  matching: 447,
  page: 1,
  per_page: 15,
  search: '',
  sort: { id: 'created_at', desc: true },
  filters: {},
  institutions: [],
};
const emptyPanel = { ...panel, total: 0, latest_at: null, rows: [], matching: 0 };

const usages = [
  {
    type: 'page',
    id: 1,
    title: 'Prisijunk prie VU SA',
    public_url: 'https://www.vusa.lt/lt/prisijunk',
    edit_url: '/mano/pages/1/edit',
  },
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
      form: {
        id: formId,
        name: title('Narių registracija'),
        description: null,
        tenant_id: 1,
        path: 'nariu-registracija',
        publish_time: timestamps.created_at,
        close_time: args.state === 'populated' ? '2026-12-31T21:59:00Z' : null,
        usages: args.state === 'populated' ? usages : [],
        deleted_at: null,
        ...timestamps,
        form_fields: [field, course],
      },
      registrationPanel: args.state === 'populated' ? panel : emptyPanel,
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

export const NothingFound = WithRegistrations.extend({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { RegistrationTable },
    setup: () => ({
      form: {
        id: formId,
        name: 'Narių registracija',
        close_time: null,
        form_fields: [field, course],
      },
      panel: { ...panel, rows: [], matching: 0, search: 'Petras' },
    }),
    template: '<RegistrationTable :form :panel />',
  }),
});

export const Reader = meta.story({ args: { access: 'reader' } });

export const CommentsTab = meta.story({
  args: { tab: 'veikla' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible(),
    );
  },
});
