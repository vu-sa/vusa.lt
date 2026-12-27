import type * as Inertia from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';

import InstitutionForm from '@/Components/AdminForms/InstitutionForm.vue';
import PermalinkField from '@/Components/AdminForms/PermalinkField.vue';
import PermalinkPreviewHint from '@/Components/AdminForms/PermalinkPreviewHint.vue';
import PublicUrlHistoryCard from '@/Components/AdminForms/PublicUrlHistoryCard.vue';
import ActivityStatusField from '@/Components/AdminForms/ActivityStatusField.vue';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.stubGlobal('route', (name?: string) => (name === undefined ? { current: () => false } : `/mocked/${name}`));

/** FormPage is stubbed so the test can read the mode it is given and fire its submit. */
const stubs = {
  ...commonStubs,
  FormPage: {
    name: 'FormPage',
    props: ['title', 'barTitle', 'mode', 'errors'],
    emits: ['submit'],
    template: '<form data-testid="form-page" :data-mode="mode" @submit.prevent="$emit(\'submit\')"><h1>{{ title }}</h1><slot /><slot name="aside" /><slot name="advanced" /><slot name="danger-zone" /></form>',
  },
  TypeTreeMultiSelect: true,
  TiptapEditor: true,
  ImageUpload: true,
  InstitutionScopeBadge: true,
  ConfirmDialog: true,
};

const types = [
  { id: 1, title: 'VU SA padalinys', parent_id: null, extra_attributes: { governance_scope: 'vusa' } },
  { id: 2, title: 'VU organas', parent_id: null, extra_attributes: { governance_scope: 'vu' } },
];

const institution = {
  id: 'inst-1',
  name: { lt: 'VU SA FF', en: '' },
  short_name: { lt: '', en: '' },
  description: { lt: '', en: '' },
  address: { lt: '', en: '' },
  working_hours: { lt: '', en: '' },
  alias: 'ff',
  is_active: true,
  tenant_id: 2,
  types: [1],
};

const mountForm = (props: Record<string, unknown> = {}) =>
  mount(InstitutionForm, {
    props: { institution, institutionTypes: types, assignableTenants: [], ...props } as never,
    global: { stubs },
  });

describe('InstitutionForm.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  afterEach(() => {
    wrapper?.unmount();
  });

  it('shows the consequences and blockers only when an active institution is being deactivated', async () => {
    const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    vi.mocked(useForm).mockImplementationOnce(actual.useForm);
    wrapper = mountForm({
      deactivation: {
        endingCount: 2,
        effectiveEndDate: '2026-10-15',
        blockers: [{ duty: 'Būsimas koordinatorius', startDate: '2026-11-01' }],
      },
    });
    expect(wrapper.find('[data-testid="institution-deactivation-warning"]').exists()).toBe(false);

    wrapper.findComponent(ActivityStatusField).vm.$emit('update:modelValue', false);
    await wrapper.vm.$nextTick();

    const warning = wrapper.get('[data-testid="institution-deactivation-warning"]');
    expect(warning.text()).toContain('forms.helpers.institution_deactivation_title');
    expect(warning.text()).toContain('forms.helpers.institution_deactivation_detail');
    expect(warning.text()).not.toContain('forms.helpers.institution_reactivation_hint');
    expect(warning.text()).toContain('Būsimas koordinatorius');
    expect(warning.find('a').attributes('href')).toContain('institutions.show');

    await wrapper.setProps({ institution: { ...institution, is_active: false } });
    expect(wrapper.find('[data-testid="institution-deactivation-warning"]').exists()).toBe(false);

    wrapper.findComponent(ActivityStatusField).vm.$emit('update:modelValue', true);
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="institution-deactivation-warning"]').exists()).toBe(false);
  });

  it('does not warn about ending terms when reactivating an inactive institution', async () => {
    const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    vi.mocked(useForm).mockImplementationOnce(actual.useForm);
    wrapper = mountForm({
      institution: { ...institution, is_active: false },
      deactivation: { endingCount: 0, effectiveEndDate: '2026-10-15', blockers: [] },
    });
    wrapper.findComponent(ActivityStatusField).vm.$emit('update:modelValue', true);
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="institution-deactivation-warning"]').exists()).toBe(false);
  });

  it('updates the draft headline while keeping the saved title in the top bar', async () => {
    const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    vi.mocked(useForm).mockImplementationOnce(actual.useForm);
    wrapper = mountForm();
    const barTitle = wrapper.findComponent({ name: 'FormPage' }).props('barTitle');
    await wrapper.get('input#institution-name').setValue('VU SA MIF');
    expect(wrapper.findComponent({ name: 'FormPage' }).props('title')).toBe('VU SA MIF');
    expect(wrapper.findComponent({ name: 'FormPage' }).props('barTitle')).toBe(barTitle);
    expect(barTitle).not.toBe('VU SA MIF');
  });

  it('asks a committee for its study programmes, its own unit first, and only then', () => {
    const studyPrograms = [
      { id: 'p1', name: 'Fizika', degree: 'BA', tenant_id: 9, tenant: 'VU SA MIF' },
      { id: 'p2', name: 'Chemija', degree: 'MA', tenant_id: 2, tenant: 'VU SA FF' },
    ];
    wrapper = mountForm({ committeeTypeIds: [2], studyPrograms });
    expect(wrapper.find('#institution-study-programs').exists()).toBe(false);
    wrapper.unmount();

    wrapper = mountForm({ institution: { ...institution, types: [2] }, committeeTypeIds: [2], studyPrograms });
    expect(wrapper.findComponent({ name: 'MultiSelect' }).props('options')).toEqual([
      { value: 'p2', label: 'Chemija (MA)' },
      { value: 'p1', label: 'Fizika (BA) · VU SA MIF' },
    ]);
    wrapper.unmount();

    // A linked programme stays visible after the type changes.
    wrapper = mountForm({ institution: { ...institution, study_program_ids: ['p2'] }, committeeTypeIds: [2], studyPrograms });
    expect(wrapper.findComponent({ name: 'MultiSelect' }).props('modelValue')).toEqual([{ value: 'p2', label: 'Chemija (MA)' }]);
  });

  it('selects several study programmes, marking only the chosen ones', async () => {
    // jsdom has no layout, so it has no scrollIntoView for the list to call.
    Element.prototype.scrollIntoView = vi.fn();
    const studyPrograms = ['Fizika', 'Chemija', 'Biologija'].map((name, index) => ({ id: `p${index}`, name, degree: 'BA', tenant_id: 2, tenant: 'VU SA FF' }));
    wrapper = mount(InstitutionForm, {
      props: { institution: { ...institution, types: [2] }, institutionTypes: types, assignableTenants: [], committeeTypeIds: [2], studyPrograms } as never,
      global: { stubs },
      attachTo: document.body,
    });
    const options = () => [...document.body.querySelectorAll<HTMLElement>('[role="option"]')];
    const chosen = () => options().filter(option => option.getAttribute('aria-selected') === 'true').map(option => option.textContent?.trim());

    await wrapper.get('input#institution-study-programs').trigger('click');
    await flushPromises();
    options()[0]?.click();
    await flushPromises();
    expect(chosen()).toEqual(['Fizika (BA)']);

    options()[1]?.click();
    await flushPromises();
    expect(chosen()).toEqual(['Fizika (BA)', 'Chemija (BA)']);
  });

  it('edits in edit mode and creates in create mode', () => {
    wrapper = mountForm();
    expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('edit');
    wrapper.unmount();

    wrapper = mountForm({ rememberKey: 'CreateInstitution' });
    expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('create');
  });

  it('keeps duties, terms and secretaries out of the form — they are managed on the record', () => {
    wrapper = mountForm();

    expect(wrapper.text()).not.toContain('Pareigybės');
  });

  it('asks for contact details only for a body VU SA runs itself', () => {
    wrapper = mountForm();
    expect(wrapper.find('[data-testid="institution-contact-fields"]').exists()).toBe(true);
    wrapper.unmount();

    wrapper = mountForm({ institution: { ...institution, types: [2] } });
    expect(wrapper.find('[data-testid="institution-contact-fields"]').exists()).toBe(false);
  });

  it('hands the form to the page on submit', async () => {
    wrapper = mountForm();

    await wrapper.find('[data-testid="form-page"]').trigger('submit');

    expect(wrapper.emitted('submit:form')).toHaveLength(1);
  });

  it('renders assignable tenants in the tenant picker', () => {
    wrapper = mountForm({
      assignableTenants: [
        { id: 1, shortname: 'Centrinis biuras' },
        { id: 2, shortname: 'FF' },
      ],
    });

    const select = wrapper.find('select#institution-tenant');
    expect(select.exists()).toBe(true);
    expect(select.element.value).toBe('2');

    const options = select.findAll('option');
    expect(options).toHaveLength(3); // placeholder + 2 tenants
    expect(options[1].text()).toBe('Centrinis biuras');
    expect(options[2].text()).toBe('FF');
  });

  it('offers deletion only when the page enables it', () => {
    wrapper = mountForm();
    expect(wrapper.text()).not.toContain('entity_actions.delete:institution');
    wrapper.unmount();

    wrapper = mountForm({ enableDelete: true });
    expect(wrapper.text()).toContain('entity_actions.delete:institution');
  });

  describe('address', () => {
    const withAddress = {
      ...institution,
      alias: 'ff-taryba',
      public_url: 'https://ff.vusa.lt/lt/kontaktai/ff-taryba',
      public_urls: [{ id: 7, url: 'https://ff.vusa.lt/lt/kontaktai/senas', locale: 'lt' }],
      alias_pinned: false,
    };

    it('edits the alias against its address and lists the old addresses', () => {
      wrapper = mountForm({ institution: withAddress });

      const field = wrapper.getComponent(PermalinkField);
      expect(field.props('baseUrl')).toBe('https://ff.vusa.lt/lt/kontaktai');
      expect(field.props('permalink')).toBe('ff-taryba');
      expect(field.props('disabled')).toBe(false);
      expect(wrapper.getComponent(PublicUrlHistoryCard).props('urls')).toEqual(withAddress.public_urls);
    });

    it('uses PermalinkField on create and follows the chosen padalinys', async () => {
      const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
      vi.mocked(useForm).mockImplementationOnce(actual.useForm);
      wrapper = mountForm({
        rememberKey: 'CreateInstitution',
        institution: { ...institution, id: undefined, alias: '', tenant_id: 1 },
        assignableTenants: [
          { id: 1, shortname: 'Centrinis biuras' },
          { id: 2, shortname: 'FF' },
        ],
        aliasBaseUrls: {
          1: 'https://www.vusa.lt/lt/kontaktai',
          2: 'https://ff.vusa.lt/lt/kontaktai',
        },
      });

      const field = wrapper.getComponent(PermalinkField);
      expect(field.props('baseUrl')).toBe('https://www.vusa.lt/lt/kontaktai');
      expect(wrapper.findComponent(PublicUrlHistoryCard).exists()).toBe(false);

      await wrapper.get('select#institution-tenant').setValue('2');
      expect(wrapper.getComponent(PermalinkField).props('baseUrl')).toBe('https://ff.vusa.lt/lt/kontaktai');
    });

    it('locks a pinned alias', () => {
      wrapper = mountForm({ institution: { ...withAddress, alias_pinned: true } });

      expect(wrapper.getComponent(PermalinkField).props('disabled')).toBe(true);
    });

    it('takes up the saved address and asks afresh after a save', async () => {
      const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
      vi.mocked(useForm).mockImplementationOnce(actual.useForm);
      wrapper = mountForm({ institution: withAddress });
      const field = wrapper.getComponent(PermalinkField);

      field.vm.$emit('update:permalink', 'mano-adresas');
      field.vm.$emit('update:keepOldUrl', false);
      await wrapper.vm.$nextTick();
      expect(field.props()).toMatchObject({ changed: true, keepOldUrl: false });

      await wrapper.setProps({ institution: { ...withAddress, alias: 'mano-adresas' } });
      expect(field.props()).toMatchObject({ changed: false, keepOldUrl: true, permalink: 'mano-adresas' });
    });

    it('warns that a rename moves an untouched alias, but not once the alias is hand-edited', async () => {
      const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
      vi.mocked(useForm).mockImplementationOnce(actual.useForm);
      wrapper = mountForm({ institution: withAddress });
      expect(wrapper.findComponent(PermalinkPreviewHint).exists()).toBe(false);

      await wrapper.get('input#institution-name').setValue('VU FF Taryba');
      expect(wrapper.findComponent(PermalinkPreviewHint).exists()).toBe(true);
      expect(wrapper.getComponent(PermalinkField).props('changed')).toBe(true);

      wrapper.getComponent(PermalinkField).vm.$emit('update:permalink', 'mano-adresas');
      await wrapper.vm.$nextTick();
      expect(wrapper.findComponent(PermalinkPreviewHint).exists()).toBe(false);
    });
  });

  it.each([
    [7, 'Keisti tvarką', true],
    [1, 'Pareigybės', false],
  ])('lists the duties with a link to the record (%i duties)', (count, label, hasRest) => {
    wrapper = mountForm({ duties: Array.from({ length: count }, (_, index) => ({ id: `d${index}`, name: `Pareigybė ${index}`, can_view: index > 0 })) });

    const panel = wrapper.get('[data-testid="institution-duties-panel"]');
    const link = panel.get('[data-slot="section-header-action"]');
    expect(panel.findAll('li')).toHaveLength(Math.min(count, 5));
    expect(link.text()).toBe(label);
    expect(link.attributes('target')).toBe('_blank');
    expect(panel.find('[data-testid="institution-duties-rest"]').exists()).toBe(hasRest);
    // The first duty may not be opened by this user, so it stays plain text.
    expect(panel.findAll('li a')).toHaveLength(Math.min(count, 5) - 1);
  });

  it('leaves the duties panel out while creating', () => {
    wrapper = mountForm({ rememberKey: 'CreateInstitution', duties: [] });
    expect(wrapper.find('[data-testid="institution-duties-panel"]').exists()).toBe(false);
  });

  it('checks a typed alias, but not an empty one the server fills in', async () => {
    const { alias: _alias, ...blank } = institution;
    wrapper = mountForm({ institution: { ...blank, id: undefined }, rememberKey: 'CreateInstitution' });
    const form = vi.mocked(useForm).mock.results.at(-1)!.value;
    const alias = wrapper.get('#institution-alias');

    await alias.trigger('change');
    expect(form.validate).not.toHaveBeenCalled();

    await alias.setValue('nauja-taryba');
    await alias.trigger('change');
    expect(form.validate).toHaveBeenCalledWith('alias');
  });
});
