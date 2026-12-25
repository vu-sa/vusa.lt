import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { responsibilities, tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';

import DutyResponsibilitiesSection from './DutyResponsibilitiesSection.vue';

/** List on the duty record; its button opens the form that gives one more. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Forms/People/Duty responsibilities',
  component: DutyResponsibilitiesSection,
  globals: { surface: 'admin' },
  args: {
    dutyId: 'duty-1',
    tenantId: 3,
    canUpdate: true,
    items: [{ id: 'grant-1', role_id: 'role-1', title: 'Rezervacijų administravimas', description: 'Tvirtina ir išduoda išteklius.', purpose: null, purpose_label: null, source: 'duty', source_name: null, scope_type: 'tenant', scope_name: 'VU SA MIF', missing_permissions: [] }] as never,
    options: {
      responsibilities: responsibilities.map(item => ({ ...item, description: null, purpose_label: null, scopes: ['tenant' as const, 'institution' as const] })),
      tenants,
      types: [],
      institutions: [{ id: 'inst-1', name: 'MIF taryba' }],
    },
  },
});

export default meta;

export const List = meta.story();

export const FormOpen = meta.story({
  play: async ({ canvasElement }) => {
    await userEvent.click(within(canvasElement).getByTestId('responsibility-add'));
    await expect(await screen.findByRole('dialog')).toBeVisible();
  },
});
