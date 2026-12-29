import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { responsibilities, tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import DutyResponsibilitiesSection from './DutyResponsibilitiesSection.vue';
import { inheritedResponsibility } from './dutyResponsibilityFixtures';

/** List on the duty record; its button opens the form that gives one more. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Access/Duty responsibilities',
  component: DutyResponsibilitiesSection,
  globals: { surface: 'admin' },
  args: {
    dutyId: 'duty-1',
    tenantId: 3,
    canUpdate: true,
    items: [
      {
        id: 'grant-1',
        role_id: 'role-1',
        title: 'Rezervacijų administravimas',
        description: 'Tvirtina ir išduoda išteklius.',
        purpose: null,
        purpose_label: null,
        source: 'duty',
        source_name: null,
        scope_type: 'tenant',
        scope_name: 'VU SA MIF',
        missing_permissions: [],
        exempt: false,
        can_exempt: false,
      },
    ],
    options: {
      responsibilities: responsibilities.map((item) => ({
        ...item,
        description: null,
        purpose_label: null,
        scopes: ['tenant' as const, 'institution' as const],
      })),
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

/** Several cards start closed; a missing permission is named without opening one. */
export const Collapsed = meta.story({
  args: {
    items: [
      {
        ...inheritedResponsibility,
        description: 'Tvirtina ir išduoda išteklius.',
        missing_permissions: ['reservations.update.padalinys'],
      },
      {
        ...inheritedResponsibility,
        id: 'grant-3',
        role_id: 'role-coordination',
        title: 'Studentų atstovų koordinavimas',
        description: 'Kuruoja padalinio studentų atstovus.',
      },
    ],
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await expect(canvas.getByTestId('responsibility-gap')).toBeVisible();
    await expect(canvas.queryByTestId('responsibility-description')).toBeNull();
    await userEvent.click(canvas.getAllByTestId('responsibility-toggle')[1]!);
    await expect(await canvas.findByText('Kuruoja padalinio studentų atstovus.')).toBeVisible();
  },
});

export const InheritanceExemption = meta.story({
  args: {
    items: [
      inheritedResponsibility,
      {
        ...inheritedResponsibility,
        id: 'grant-3',
        role_id: 'role-coordination',
        title: 'Studentų atstovų koordinavimas',
        exempt: true,
      },
    ],
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const applyAgain = canvas.getByRole('button', { name: 'Taikyti vėl' });
    await expect(canvas.getByText('Netaikoma')).toBeVisible();
    await userEvent.click(applyAgain);
    await expect(applyAgain).toHaveFocus();
  },
});
