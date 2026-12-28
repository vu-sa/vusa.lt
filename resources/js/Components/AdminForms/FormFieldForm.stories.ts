import preview from '#storybook/preview';
import { text } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import FormFieldForm from './FormFieldForm.vue';

const field = {
  type: 'string',
  subtype: null,
  description: text(),
  default_value: text(),
  placeholder: text(),
  options: [],
  is_required: true,
  use_model_options: false,
  option_source: null,
};

const choices = {
  ...field,
  id: 'field-2',
  type: 'enum',
  label: text('Kursas', 'Year'),
  options: [
    { value: '1', label: text('Pirmas', 'First') },
    { value: '2', label: text('Antras', 'Second') },
  ],
};

/** One field of a public form. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(FormFieldForm, 'Redaguoti laukelį'),
  title: 'Admin/Registrations/Form field',
  component: FormFieldForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    formField: { ...field, id: 'field-1', label: text('Vardas ir pavardė', 'Full name') },
    fieldModels: [
      { value: 'tenant', label: 'Padaliniai' },
      { value: 'institution', label: 'Institucijos' },
    ],
  },
});

export default meta;

export const TextField = meta.story();

export const Choices = meta.story({ args: { formField: choices } });

/** Answers were already collected, so saved choices are locked. */
export const WithRegistrations = meta.story({
  args: { formField: choices, savedField: choices, hasRegistrations: true },
});
