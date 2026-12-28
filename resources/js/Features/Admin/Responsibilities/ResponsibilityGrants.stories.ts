import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { dutyTypes, tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';

import ResponsibilityGrants from './ResponsibilityGrants.vue';

/** Duties, types and institutions a responsibility is given to, and the form that adds one. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Access/Responsibility holders',
  component: ResponsibilityGrants,
  globals: { surface: 'admin' },
  args: {
    roleId: 'role-1',
    scopes: ['tenant', 'institution'],
    canUpdate: true,
    grants: {
      duties: [
        {
          id: 'grant-1',
          duty: { id: 'duty-1', name: 'Administratorius' },
          institution: { id: 'inst-1', name: 'VU SA biuras' },
          tenant: 'VU SA',
          scope_type: 'tenant',
          scope_name: 'VU SA',
          holders_count: 2,
          missing_permissions: [],
        },
      ],
      dutyTypes: [],
      institutions: [],
      exemptions: [],
      users: [],
    },
    dutyTypeOptions: dutyTypes,
    options: {
      institutions: [{ id: 'inst-1', name: 'MIF taryba' }],
      tenants: tenants.map(({ id, shortname }) => ({ id: String(id), shortname })),
      institutionTypes: [],
    },
  },
});

export default meta;

export const List = meta.story();

/** One coordinator duty shares the type but does not do this work. */
export const WithExemption = meta.story({
  args: {
    grants: {
      duties: [],
      dutyTypes: [
        {
          id: 'grant-2',
          type: { id: 3, title: 'Koordinatorius' },
          scope_type: 'own_tenant',
          scope_name: null,
          duties_count: 17,
        },
      ],
      institutions: [],
      exemptions: [
        {
          duty: { id: 'duty-2', name: 'Komunikacijos koordinatorius' },
          institution: 'MIF biuras',
          tenant: 'VU SA MIF',
          sources: [{ source: 'duty_type', name: 'Koordinatorius' }],
          can_reapply: true,
        },
      ],
      users: [],
    },
  },
});

export const FormOpen = meta.story({
  play: async ({ canvasElement }) => {
    await userEvent.click(within(canvasElement).getByTestId('grant-add'));
    await expect(await screen.findByRole('dialog')).toBeVisible();
  },
});
