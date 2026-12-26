import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import ShowForm from '@/Pages/Admin/Forms/ShowForm.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('ShowForm', () => {
  it.each([true, false])('gates Delete (%s) and renders the public form link', (canDelete) => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    const wrapper = mount(ShowForm, {
      props: {
        form: {
          id: '01jh3wwesm90jdnpb293mtg87r',
          name: { lt: 'Narių registracija', en: 'Member registration' },
          description: null,
          path: 'nariai',
          tenant_id: 1,
          tenant: { id: 1, shortname: 'VU SA MIF' },
          form_fields: [],
        } as unknown as App.Entities.Form,
        exportUrl: null,
        publicUrl: 'https://www.vusa.lt/registracija/nariai',
        can: { update: true, export: false, delete: canDelete },
      },
      global: {
        stubs: {
          ...commonStubs,
          RecordActivity: true,
          RegistrationTable: true,
        },
      },
    });

    expect(wrapper.find('[data-testid="dropdown-menu-content"] [data-action="delete"]').exists()).toBe(canDelete);
    const link = wrapper.get('[data-fact="public"] a');
    expect(link.attributes('href')).toBe('https://www.vusa.lt/registracija/nariai');
    expect(link.attributes('data-testid')).toBeUndefined();
    expect(link.attributes('target')).toBe('_blank');
    expect(link.attributes('rel')).toBe('noopener noreferrer');
    expect(link.find('[data-slot="external-link-icon"]').exists()).toBe(true);
  });

  it('lists where the form is embedded, linking only what the viewer may edit', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    const wrapper = mount(ShowForm, {
      props: {
        form: {
          id: 'f1',
          name: 'Atsiliepimai',
          form_fields: [],
          usages: [
            { type: 'page', id: 1, title: 'Tvarumas', public_url: null, edit_url: '/mano/pages/1/edit' },
            { type: 'news', id: 2, title: 'Naujiena', public_url: null, edit_url: null },
          ],
        } as unknown as App.Entities.Form,
        exportUrl: null,
        publicUrl: null,
        can: { update: false, export: false, delete: false },
      },
      global: { stubs: { ...commonStubs, RecordActivity: true, RegistrationTable: true, RecordPage: { template: '<div><slot name="naudojama" /></div>' } } },
    });

    expect(wrapper.text()).toContain('Naujiena');
    expect(wrapper.findAll('a').map(link => link.attributes('href'))).toEqual(['/mano/pages/1/edit']);
  });

  it('renders the institution name in registration cells for a legacy select field', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    const formId = '01jh3wwesm90jdnpb293mtg87r';
    const institutionId = '01jh3wwesm90jdnpb293mtg87s';
    const wrapper = mount(ShowForm, {
      props: {
        form: {
          id: formId,
          name: 'Atstovų registracija',
          form_fields: [{ id: 1, type: 'select', label: 'Institucija', option_source: 'institution' }],
        } as unknown as App.Entities.Form,
        registrationPanel: {
          registrations: [{
            id: 1,
            form_id: formId,
            created_at: '2026-07-14T06:00:00Z',
            field_responses: [{ form_field_id: 1, response: { value: institutionId } }],
          }] as unknown as App.Entities.Registration[],
          institutions: [{ id: institutionId, name: 'VU Senatas' }],
        },
        exportUrl: null,
        publicUrl: null,
        can: { update: false, export: false, delete: false },
      },
      global: { stubs: { ...commonStubs, RecordActivity: true } },
    });

    expect(wrapper.get('tbody').text()).toContain('VU Senatas');
    expect(wrapper.get('tbody').text()).not.toContain(institutionId);
    wrapper.unmount();
  });
});
