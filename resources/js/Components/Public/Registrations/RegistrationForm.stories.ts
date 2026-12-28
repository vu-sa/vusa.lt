import preview from '#storybook/preview';
import { text } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import RegistrationForm from './RegistrationForm.vue';

/** Form visitors fill in on a public page. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Public/Registrations/Form',
  component: RegistrationForm,
  globals: { surface: 'public' },
  args: {
    form: {
      id: 1,
      name: 'Narių registracija',
      form_fields: [
        { id: 1, type: 'string', label: text('Vardas ir pavardė', 'Full name'), is_required: true },
        {
          id: 2,
          type: 'string',
          subtype: 'email',
          label: text('El. paštas', 'Email'),
          description: text('Naudok universiteto paštą.'),
          is_required: true,
        },
        {
          id: 3,
          type: 'enum',
          label: text('Kursas', 'Year'),
          is_required: false,
          options: [
            { value: 1, label: text('Pirmas', 'First') },
            { value: 2, label: text('Antras', 'Second') },
          ],
        },
        {
          id: 4,
          type: 'string',
          subtype: 'textarea',
          label: text('Kodėl nori prisijungti?', 'Why do you want to join?'),
          is_required: false,
        },
        {
          id: 5,
          type: 'boolean',
          label: text('Sutinku su privatumo politika', 'I accept the privacy policy'),
          is_required: true,
        },
      ],
    },
    submitUrl: '/registracija/1',
  },
});

export default meta;

export const Default = meta.story();

export const Phone = meta.story({ ...phoneStory, tags: ['variant'] });
