import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import FormForm from './FormForm.vue';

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

/** Public form: its page details and its fields, edited together. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Registrations/Form builder',
  component: FormForm,
  globals: { surface: 'admin' },
  args: {
    form: {
      id: 'form-1',
      name: text('Narių registracija', 'Member registration'),
      description: text('<p>Užpildyk ir susisieksime.</p>'),
      path: text('nariu-registracija', 'member-registration'),
      tenant_id: 1,
      publish_time: '2026-09-01T09:00:00Z',
      close_time: '2026-10-01T20:59:00Z',
      closed_message: text('Registracija baigėsi, iki kitų metų!'),
      is_anonymous: false,
      registrations_count: 12,
      form_fields: [
        { ...field, id: 'field-1', label: text('Vardas ir pavardė', 'Full name'), order: 0 },
        {
          ...field,
          id: 'field-2',
          type: 'enum',
          label: text('Kursas', 'Year'),
          options: [
            { value: '1', label: text('Pirmas', 'First') },
            { value: '2', label: text('Antras', 'Second') },
          ],
          order: 1,
        },
      ],
      ...timestamps,
    },
    assignableTenants: tenants as never,
    fieldModelOptions: [{ value: 'tenant', label: 'Padaliniai' }],
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    form: {
      name: text(),
      description: text(),
      path: text(),
      tenant_id: null,
      publish_time: null,
      form_fields: [],
    },
    enableDelete: false,
  },
});

export const Edit = meta.story();

export const ReorderFields = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Keisti tvarką' }));
    const rows = within(
      canvasElement.querySelector<HTMLElement>('[data-slot="sortable-row-list"]')!,
    );
    await userEvent.click(rows.getAllByRole('button', { name: 'Perkelti aukščiau' })[1]!);
    await expect(rows.getAllByRole('listitem')[0]).toHaveTextContent('Kursas');
  },
});
