import preview from '#storybook/preview';
import { tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import ResourceForm from './ResourceForm.vue';

/** Something that can be reserved: description, amount and photos. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Resources/Resource form',
  component: ResourceForm,
  globals: { surface: 'admin' },
  args: {
    resource: {
      id: 'resource-1',
      name: text('Projektorius', 'Projector'),
      description: text('Full HD, su HDMI laidu.', 'Full HD, with an HDMI cable.'),
      identifier: 'PRJ-01',
      location: 'Universiteto g. 3',
      capacity: 3,
      is_reservable: true,
      tenant_id: 1,
      resource_category_id: 1,
      media: [],
      ...timestamps,
    } as never,
    categories: [
      { id: 1, name: 'Projektoriai' },
      { id: 2, name: 'Garso įranga' },
    ] as never,
    assignableTenants: tenants as never,
    enableDelete: true,
    reservations: [
      {
        id: 1,
        reservation_id: 'reservation-1',
        name: 'Pirmakursių stovykla',
        href: '#',
        quantity: 1,
        state: 'reserved',
        start_time: Date.parse('2026-10-02T09:00:00Z'),
        end_time: Date.parse('2026-10-04T17:00:00Z'),
        overdue: false,
      },
    ],
  },
});

export default meta;

export const Create = meta.story({
  args: {
    resource: {
      id: undefined,
      name: text(),
      description: text(),
      identifier: '',
      location: '',
      capacity: 1,
      is_reservable: true,
      tenant_id: null,
      resource_category_id: null,
      media: [],
    } as never,
    rememberKey: 'CreateResource',
    enableDelete: false,
    reservations: undefined,
  },
});

export const Edit = meta.story();
