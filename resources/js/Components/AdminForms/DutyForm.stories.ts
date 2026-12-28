import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { dutyTypes, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import DutyForm from './DutyForm.vue';

const [, , faculty] = tenants;
const institution = { id: 'inst-1', name: 'MIF taryba', short_name: 'MIF taryba', tenant: faculty };

const duty = {
  id: 'duty-1',
  name: text('Studentų atstovas', 'Student representative'),
  description: text('<p>Atstovauja studentams fakulteto taryboje.</p>'),
  email: 'atstovai@mif.vusa.lt',
  institution_id: 'inst-1',
  institution,
  places_to_occupy: 4,
  contacts_grouping: 'none',
  is_active: true,
  types: [{ id: 2, title: 'Tarybos nariai' }],
  former_names: [],
  ex_officio_target_duties: [],
  assignable_tenants: [],
  ...timestamps,
};

/** A duty’s own attributes; its members are managed on the record. Rare fields start as dashed buttons. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/People/Duty form',
  component: DutyForm,
  globals: { surface: 'admin' },
  args: {
    dutyTypes: dutyTypes as never,
    assignableInstitutions: [institution] as never,
    assignableTenants: tenants as never,
  },
});

export default meta;

export const Create = meta.story({ args: { rememberKey: 'CreateDuty' } });

export const Edit = meta.story({ args: { duty } });

export const FormerNames = meta.story({
  args: {
    duty: {
      ...duty,
      former_names: [
        { name: text('Tarybos narys', 'Council member'), used_until: '2024-06-30' },
        {
          name: text('Fakulteto tarybos atstovas', 'Faculty council representative'),
          used_until: '2021-06-30',
        },
      ],
    },
  },
});

/** Other units name their own representatives to this duty, up to a quota each. */
export const DelegatedUnits = meta.story({
  args: {
    duty: {
      ...duty,
      assignable_tenants: [
        { id: 2, pivot: { quota: 2 } },
        { id: 3, pivot: { quota: null } },
      ] as never,
      current_users: [
        {
          id: 'user-1',
          name: 'Ieva Petrauskaitė',
          pivot: { id: 'term-1', tenant_id: 2, start_date: '2026-09-01' },
        },
      ] as never,
    },
    assignableTenantUsers: { 2: ['user-1'], 3: [] },
  },
});

/** The duty belongs to another unit, so only the representatives of one's own can be managed. */
export const AnotherUnitsDuty = DelegatedUnits.extend({
  args: {
    canEditDuty: false,
    actingAssignableTenantIds: [2],
  },
});

export const NestedWithMembers = meta.story({
  args: {
    duty: {
      ...duty,
      base_duty_id: 'base-1',
      current_users: [
        {
          id: 'user-1',
          name: 'Ieva Petrauskaitė',
          can_view: true,
          pivot: { id: 'term-1', start_date: '2026-09-01', end_date: null },
        },
      ] as never,
    },
    selectableBaseDuties: [{ id: 'base-1', name: 'Tarybos narys', institution_id: 'inst-1' }],
  },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const members = within(canvas.getByTestId('duty-members-panel'));
    await expect(members.getByRole('link', { name: /Ieva Petrauskaitė/ })).toHaveAttribute(
      'target',
      '_blank',
    );
    const extraSettings = within(canvas.getByTestId('duty-extras-panel'));
    await userEvent.click(extraSettings.getByRole('button'));
    await expect(extraSettings.getByRole('combobox')).toHaveValue('base-1');
  },
});
