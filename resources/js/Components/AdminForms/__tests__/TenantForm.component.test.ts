import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { trans as $t } from 'laravel-vue-i18n';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { CollectionSelectDialog, normalizeHit } from '@/Components/Pickers';
import { createMockForm } from '@/tests/helpers/createMockForm';

import TenantForm, { type EditableTenant, type TenantInstitution } from '../TenantForm.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('laravel-vue-i18n', () => import('@/mocks/i18n'));

const institution: TenantInstitution = {
  id: '01INSTITUTION',
  name: 'Padalinio taryba',
  is_active: false,
  tenant: { id: 7, shortname: 'VU SA MIF' },
};
const tenant: EditableTenant = {
  id: 7,
  fullname: 'Matematikos ir informatikos fakultetas',
  shortname: 'VU SA MIF',
  type: 'padalinys',
  alias: 'mif',
  shortname_vu: 'MIF',
  primary_institution_id: institution.id,
  primary_institution: institution,
  goals_enabled: true,
  created_at: null,
  updated_at: null,
};
const hit = normalizeHit('institutions', {
  id: '01NEW',
  name_lt: 'entity_actions.new:institution',
  tenant_shortname: 'VU SA MIF',
  is_active: true,
});

let form: ReturnType<typeof createMockForm>;
beforeEach(() => {
  vi.mocked(useForm).mockImplementation(((data: Record<string, unknown>) => {
    form = createMockForm(data);
    return form;
  }) as never);
});

const mountForm = (props: InstanceType<typeof TenantForm>['$props'] = {}) =>
  mount(TenantForm, {
    props,
    global: {
      stubs: {
        FormPage: {
          emits: ['submit'],
          template:
            '<form @submit.prevent="$emit(\'submit\')"><slot /><slot name="aside" /><slot name="danger-zone" /></form>',
        },
        CollectionSelectDialog: {
          name: 'CollectionSelectDialog',
          props: ['baseFilterBy', 'initialHits'],
          emits: ['confirm'],
          template: '<div><slot name="trigger" /></div>',
        },
      },
    },
  });
const picker = (wrapper: ReturnType<typeof mountForm>) =>
  wrapper.getComponent(CollectionSelectDialog);

describe('TenantForm', () => {
  it('offers to create the primary institution together with a new unit, on by default', async () => {
    const wrapper = mountForm();
    expect(wrapper.find('#tenant-primary-institution').exists()).toBe(false);
    expect(wrapper.find('[data-testid="tenant-create-institution"]').exists()).toBe(true);
    expect(form.create_institution).toBe(true);

    await wrapper.get('form').trigger('submit');
    expect(wrapper.emitted('submit:form')).toHaveLength(1);
  });

  it("searches the unit's own institutions and keeps the chosen string id", async () => {
    const wrapper = mountForm({ tenant });
    expect(wrapper.find('[data-testid="tenant-create-institution"]').exists()).toBe(false);
    expect(form).not.toHaveProperty('create_institution');
    expect(wrapper.get('#tenant-primary-institution').text()).toContain(institution.name);
    expect(picker(wrapper).props('baseFilterBy')).toBe('tenant_ids:[7]');
    expect(picker(wrapper).props('initialHits')?.[0]?.recordId).toBe(institution.id);

    picker(wrapper).vm.$emit('confirm', [hit]);
    await wrapper.vm.$nextTick();
    expect(form.primary_institution_id).toBe('01NEW');
    expect(wrapper.get('#tenant-primary-institution').text()).toContain(
      'entity_actions.new:institution',
    );

    picker(wrapper).vm.$emit('confirm', []);
    await wrapper.vm.$nextTick();
    expect(form.primary_institution_id).toBeNull();
    expect(wrapper.get('#tenant-primary-institution').text()).toContain(
      $t('forms.tenants.pick_institution'),
    );
  });

  it('warns about an institution of another unit and does not offer it as chosen', () => {
    const wrapper = mountForm({
      tenant: {
        ...tenant,
        primary_institution: { ...institution, tenant: { id: 9, shortname: 'VU SA IF' } },
      },
    });
    expect(wrapper.get('[role="alert"]').text()).toContain(
      $t('forms.tenants.cross_tenant_warning'),
    );
    expect(picker(wrapper).props('initialHits')).toEqual([]);
  });

  it('explains the technical tag by the chosen type', async () => {
    const wrapper = mountForm({ tenant });
    expect(wrapper.text()).toContain($t('forms.tenants.alias_hint'));
    await wrapper.get('select#tenant-type').setValue('pkp');
    expect(wrapper.text()).toContain($t('forms.tenants.alias_hint_pkp'));
  });

  it('offers deleting only when allowed', () => {
    expect(mountForm({ tenant }).text()).not.toContain($t('entity_actions.delete:tenant'));
    expect(mountForm({ tenant, canDelete: true }).text()).toContain(
      $t('entity_actions.delete:tenant'),
    );
  });
});
