import type * as Inertia from '@inertiajs/vue3';
import { useForm, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import UserForm from '@/Components/AdminForms/UserForm.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.mock('@/Components/AdminForms/useDuplicateUserCheck', () => ({
  useDuplicateUserCheck: () => ({ matches: { value: [] } }),
}));

vi.mock('@/Composables/usePersonPhotos', async () => {
  const { ref } = await import('vue');
  return {
    usePersonPhotos: () => ({ photos: ref([]), refresh: vi.fn() }),
    photoUseLabels: () => [],
  };
});

vi.stubGlobal('route', (name?: string) =>
  name === undefined ? { current: () => false } : `/mocked/${name}`,
);

/** FormPage is stubbed so the test can read the mode it is given and fire its submit. */
const stubs = {
  ...commonStubs,
  FormPage: {
    name: 'FormPage',
    props: ['title', 'barTitle', 'mode'],
    emits: ['submit'],
    template:
      '<form data-testid="form-page" :data-mode="mode" @submit.prevent="$emit(\'submit\')"><h1>{{ title }}</h1><slot /><slot name="aside" /><slot name="footer-extra" /></form>',
  },
  FormPanel: {
    props: ['title'],
    template: '<div data-testid="form-panel" :data-panel="title"><slot /></div>',
  },
  FormSection: { props: ['title'], template: '<section :data-section="title"><slot /></section>' },
  FormFieldWrapper: { props: ['id'], template: '<div :data-field="id"><slot /></div>' },
  Input: {
    props: ['modelValue', 'disabled'],
    template:
      '<input data-testid="input" :disabled="disabled" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
  },
  Checkbox: {
    props: ['modelValue', 'disabled', 'id'],
    template: '<input :id="id" type="checkbox" :checked="modelValue" :disabled="disabled" />',
  },
  CollectionSelectDialog: {
    name: 'CollectionSelectDialog',
    props: { collection: String, multiple: Boolean, baseFilterBy: String, initialHits: Array },
    emits: ['confirm'],
    template:
      '<div data-testid="user-duties-dialog" :data-collection="collection" :data-base-filter-by="baseFilterBy"><slot name="trigger" /></div>',
  },
  MultiLocaleInput: { template: '<div />' },
  ImageUpload: true,
  DuplicateUserWarning: true,
};

const createUser = (overrides: Record<string, unknown> = {}) => ({
  id: 'user-1',
  name: 'Petras Petraitis',
  email: 'petras@stud.vu.lt',
  phone: null,
  facebook_url: null,
  profile_photo_path: null,
  pronouns: { lt: '', en: '' },
  show_pronouns: false,
  current_duties: [],
  ...overrides,
});

const tenantsWithDuties = [
  {
    id: 1,
    shortname: 'VU SA MIF',
    institutions: [
      {
        id: 'i1',
        name: 'MIF taryba',
        duties: [
          { id: 'd1', name: 'Pirmininkas' },
          { id: 'd2', name: 'Sekretorius' },
        ],
      },
    ],
  },
  {
    id: 2,
    shortname: 'VU SA CHGF',
    institutions: [{ id: 'i2', name: 'CHGF taryba', duties: [{ id: 'd3', name: 'Pirmininkas' }] }],
  },
];

const mountForm = (props: Record<string, unknown> = {}) =>
  mount(UserForm, {
    props: { user: createUser(), ...props } as never,
    global: { stubs },
  });

const formOf = (wrapper: ReturnType<typeof mount>) =>
  (wrapper.vm as unknown as { form: Record<string, unknown> }).form;

describe('UserForm.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { user: { isSuperAdmin: false } } }) as never,
    );
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  describe('edit', () => {
    it('updates the draft headline while keeping the saved title in the top bar', async () => {
      const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
      vi.mocked(useForm).mockImplementationOnce(actual.useForm);
      vi.mocked(usePage).mockReturnValue(
        createMockPage({ auth: { user: { isSuperAdmin: true } } }) as never,
      );
      wrapper = mountForm();
      const barTitle = wrapper.findComponent({ name: 'FormPage' }).props('barTitle');
      await wrapper.get('input#user-name').setValue('Ona Onaite');
      expect(wrapper.findComponent({ name: 'FormPage' }).props('title')).toBe('Ona Onaite');
      expect(wrapper.findComponent({ name: 'FormPage' }).props('barTitle')).toBe(barTitle);
      expect(barTitle).not.toBe('Ona Onaite');
    });

    it("edits in edit mode and asks only for the person's own attributes", () => {
      wrapper = mountForm();

      expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('edit');
      expect(
        wrapper.findAll('[data-panel]').map((panel) => panel.attributes('data-panel')),
      ).toEqual(['Kontaktai', 'Kreipinys ir įvardžiai']);
    });

    it('never sends duties or roles — they are managed on the record', () => {
      wrapper = mountForm();

      expect(Object.keys(formOf(wrapper))).not.toContain('current_duties');
      expect(Object.keys(formOf(wrapper))).not.toContain('roles');
      expect(wrapper.find('[data-testid="user-duties"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid="user-roles"]').exists()).toBe(false);
    });

    it('hands the form to the page on submit', async () => {
      wrapper = mountForm();

      await wrapper.find('[data-testid="form-page"]').trigger('submit');

      expect(wrapper.emitted('submit:form')).toHaveLength(1);
    });

    it('does not render the login recency section in the user form', () => {
      wrapper = mountForm({
        user: createUser({ login_recency: 'month', last_action: '2026-09-01T10:00:00Z' }),
      });

      expect(wrapper.find('[data-testid="user-login-recency"]').exists()).toBe(false);
      expect(wrapper.text()).not.toContain('users.login_recency');
    });
  });

  describe('email warning', () => {
    it('advises against a @vusa.lt address, which usually belongs to a duty', () => {
      wrapper = mountForm({ user: createUser({ email: 'koordinatorius@vusa.lt' }) });

      expect(wrapper.find('[data-testid="duty-email-hint"]').exists()).toBe(true);
    });

    it.each(['petras@stud.vu.lt', 'petras@gmail.com'])('says nothing about %s', (email) => {
      wrapper = mountForm({ user: createUser({ email }) });

      expect(wrapper.find('[data-testid="duty-email-hint"]').exists()).toBe(false);
    });
  });

  describe('identity lock', () => {
    it('leaves email editable by default', () => {
      wrapper = mountForm();

      expect(wrapper.find('#user-email').attributes('disabled')).toBeUndefined();
    });

    it('disables name and email when the actor may not change identity, and explains why', () => {
      wrapper = mountForm({ canUpdateIdentity: false });

      expect(wrapper.find('#user-email').attributes('disabled')).toBeDefined();
      expect(wrapper.find('#user-name').attributes('disabled')).toBeDefined();
      expect(wrapper.text()).toContain('users.identity_locked_hint');
    });

    it('suppresses the @vusa.lt advice when the field is locked', () => {
      wrapper = mountForm({
        user: createUser({ email: 'koordinatorius@vusa.lt' }),
        canUpdateIdentity: false,
      });

      expect(wrapper.find('[data-testid="duty-email-hint"]').exists()).toBe(false);
    });

    it('lets a super admin fix an existing name that is otherwise locked', () => {
      vi.mocked(usePage).mockReturnValue(
        createMockPage({ auth: { user: { isSuperAdmin: true } } }) as never,
      );
      wrapper = mountForm();

      expect(wrapper.find('#user-name').attributes('disabled')).toBeUndefined();
    });

    it('keeps an existing name locked for anyone else', () => {
      wrapper = mountForm();

      expect(wrapper.find('#user-name').attributes('disabled')).toBeDefined();
    });
  });

  describe('duty email context', () => {
    it('lists only the @vusa.lt duty emails, which also allow signing in', () => {
      wrapper = mountForm({
        user: createUser({
          current_duties: [
            { id: 'd1', name: 'Koordinatorius', email: 'koordinatorius@vusa.lt' },
            { id: 'd2', name: 'Narys', email: 'narys@gmail.com' },
          ],
        }),
      });

      expect(wrapper.text()).toContain('koordinatorius@vusa.lt');
      expect(wrapper.text()).not.toContain('narys@gmail.com');
    });
  });

  describe('create', () => {
    const createProps = () => ({
      user: createUser({ id: undefined, name: '', email: '' }),
      rememberKey: 'CreateUser',
      tenantsWithDuties,
      permissableTenants: [{ id: 1, shortname: 'VU SA MIF' }],
    });

    it('creates in create mode and asks for the first duties through the duties search dialog', () => {
      wrapper = mountForm(createProps());

      expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('create');
      expect(wrapper.find('[data-testid="user-duties-dialog"]').exists()).toBe(true);
      expect(Object.keys(formOf(wrapper))).toContain('current_duties');
    });

    it('limits the duties picker to active duties in permitted tenants and writes confirmed ids to the form', async () => {
      const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
      vi.mocked(useForm).mockImplementationOnce(actual.useForm);
      wrapper = mountForm(createProps());

      const dialog = wrapper.getComponent({ name: 'CollectionSelectDialog' });
      expect(dialog.props('collection')).toBe('duties');
      expect(dialog.props('multiple')).toBe(true);
      expect(dialog.props('baseFilterBy')).toBe(
        'is_active:!=false && institution_is_active:!=false && home_tenant_id:=[1]',
      );

      dialog.vm.$emit('confirm', [{ id: 'duties-d1', recordId: 'd1', title: 'Pirmininkas' }]);
      await wrapper.vm.$nextTick();

      expect(formOf(wrapper).current_duties).toEqual(['d1']);
      expect(wrapper.find('#user-duties').text()).toContain('Pirmininkas');
    });

    it('offers no roles, not even to a super admin', () => {
      vi.mocked(usePage).mockReturnValue(
        createMockPage({ auth: { user: { isSuperAdmin: true } } }) as never,
      );
      wrapper = mountForm(createProps());
      expect(wrapper.find('#user-roles').exists()).toBe(false);
    });
  });

  describe('pronouns', () => {
    it('cannot show pronouns publicly until there are some', () => {
      wrapper = mountForm();

      expect(
        wrapper.find('[data-slot="form-checkbox-row"] input').attributes('disabled'),
      ).toBeDefined();
      wrapper.unmount();

      wrapper = mountForm({ user: createUser({ pronouns: { lt: 'Jie/jų', en: '' } }) });
      expect(
        wrapper.find('[data-slot="form-checkbox-row"] input').attributes('disabled'),
      ).toBeUndefined();
    });
  });

  it('checks a changed email against the server before saving', async () => {
    wrapper = mountForm();
    await wrapper.get('input#user-email').trigger('change');

    expect(formOf(wrapper).validate).toHaveBeenCalledWith('email');
  });
});
