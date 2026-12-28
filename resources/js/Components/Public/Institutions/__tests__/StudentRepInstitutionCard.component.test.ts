import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { transChoice } from 'laravel-vue-i18n';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import { createMockPage } from '@/tests/helpers/createMockPage';

import StudentRepInstitutionCard from '../StudentRepInstitutionCard.vue';

const stubs = {
  SmartLink: {
    props: ['href'],
    template: '<a :href="href"><slot /></a>',
  },
};

describe('StudentRepInstitutionCard', () => {
  afterEach(() => {
    vi.mocked(usePage).mockReset();
  });

  const createMockInstitution = (usersCount = 2): App.Entities.Institution => {
    const firstNames = ['Vardenis', 'Vardenė', 'Jonas', 'Petras', 'Ona', 'Agnė', 'Tomas', 'Lukas'];
    const lastNames = [
      'Pavardenis',
      'Pavardenytė',
      'Jonaitis',
      'Petraitis',
      'Onaitė',
      'Agnaitė',
      'Tomaitis',
      'Lukaitis',
    ];

    const representatives = Array.from({ length: usersCount }, (_, i) => ({
      id: `user-${i + 1}`,
      name: `${firstNames[i % firstNames.length]} ${lastNames[i % lastNames.length]}`,
      email: null,
      photo: i === 0 ? '/photos/vardenis.jpg' : null,
      focal_point: null,
    }));

    return {
      id: 'inst-1',
      name: 'VU SA MIF Taryba',
      alias: 'mif-taryba',
      tenant: {
        id: 1,
        shortname: 'VU SA MIF',
        alias: 'mif',
      },
      representatives,
    } as unknown as App.Entities.Institution;
  };

  it('renders institution name and link correctly', () => {
    const institution = createMockInstitution(2);
    const wrapper = mount(StudentRepInstitutionCard, {
      props: { institution },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('VU SA MIF Taryba');
    expect(wrapper.find('a').attributes('href')).toContain('/mocked-route/contacts.alias');
  });

  it('leaves out a type the page already names but keeps the unit', () => {
    const institution = {
      ...createMockInstitution(1),
      types: [{ slug: 'gnk', title: 'Ginčų nagrinėjimo komisija' }],
    } as unknown as App.Entities.Institution;

    const labelOf = (omitTypeSlugs?: string[]) =>
      mount(StudentRepInstitutionCard, {
        props: { institution, omitTypeSlugs },
        global: { stubs },
      })
        .find('[data-slot="institution-card-eyebrow"]')
        .text();

    expect(labelOf()).toContain('Ginčų nagrinėjimo komisija');
    expect(labelOf(['gnk'])).not.toContain('Ginčų nagrinėjimo komisija');
    expect(labelOf(['gnk'])).toContain('VU SA MIF');
  });

  it('lists representatives without their duty names', () => {
    const wrapper = mount(StudentRepInstitutionCard, {
      props: { institution: createMockInstitution(1) },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('Vardenis Pavardenis');
    expect(wrapper.text()).not.toContain('Narys');
  });

  it('renders student representatives with photo or initials without grayscale', () => {
    const institution = createMockInstitution(2);
    const wrapper = mount(StudentRepInstitutionCard, {
      props: { institution },
      global: { stubs },
    });

    // First user has photo (must NOT be grayscale)
    const img = wrapper.find('img');
    expect(img.exists()).toBe(true);
    expect(img.attributes('src')).toBe('/photos/vardenis.jpg');
    expect(img.classes()).not.toContain('grayscale');

    // Second user has initials fallback (Vardenė Pavardenytė => VP)
    expect(wrapper.text()).toContain('VP');
    expect(wrapper.text()).toContain('Vardenis Pavardenis');
    expect(wrapper.text()).toContain('Vardenė Pavardenytė');
  });

  it.each([
    ['vu', 'search.more_representatives', 'Atstovai'],
    ['vusa', 'search.more_members', 'Nariai'],
    ['national', 'search.more_members', 'Nariai'],
  ] as const)(
    'limits to 3 people and names the rest by scope (%s)',
    (scope, countKey, listLabel) => {
      const institution = createMockInstitution(8);
      const wrapper = mount(StudentRepInstitutionCard, {
        props: { institution, scope },
        global: { stubs },
      });

      expect(wrapper.findAll('li')).toHaveLength(3);
      expect(wrapper.text()).toContain('Jonas Jonaitis');
      expect(wrapper.text()).not.toContain('Petras Petraitis');
      expect(transChoice).toHaveBeenLastCalledWith(countKey, 5);
      expect(wrapper.get('ul').attributes('aria-label')).toBe(listLabel);
    },
  );

  it('renders fallback criteria text when institution has no contacts', () => {
    const institution = {
      id: 'inst-empty',
      name: 'Tuščia institucija',
      representatives: [],
    } as unknown as App.Entities.Institution;

    const wrapper = mount(StudentRepInstitutionCard, {
      props: { institution },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('Tuščia institucija');
    expect(wrapper.text()).toContain('Šiuo metu kontaktų nėra');
  });

  it('renders student representatives from contacts array (Typesense format)', () => {
    const institution = {
      id: 'inst-typesense',
      name: 'PKP Taryba',
      tenant_id: 1,
      tenant: { alias: 'vusa' },
      contacts: [
        {
          id: 'user-ts-1',
          name: 'Austėja Austytė',
          duty_id: 'duty-1',
          duty_name: 'Kuratorė',
          profile_photo_path: '/photos/austeja.jpg',
        },
        {
          id: 'user-ts-2',
          name: 'Benas Benaitis',
          duty_id: 'duty-2',
          duty_name: 'Atstovas',
          profile_photo_path: null,
        },
      ],
    } as unknown as App.Entities.Institution;

    const wrapper = mount(StudentRepInstitutionCard, {
      props: { institution },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('PKP Taryba');
    expect(wrapper.text()).toContain('Austėja Austytė');
    expect(wrapper.text()).toContain('Benas Benaitis');
    expect(wrapper.text()).toContain('BB');
    expect(wrapper.find('img').attributes('src')).toBe('/photos/austeja.jpg');
  });

  it.each([
    [
      "links a PKP tenant's institution to www",
      { id: 7, alias: 'the-coins', type: 'pkp' },
      'subdomain=www',
    ],
    [
      'links a padalinys institution to its tenant subdomain',
      { id: 3, alias: 'mif', type: 'padalinys' },
      'subdomain=mif',
    ],
  ])('%s', (_, tenant, expectedSubdomain) => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ tenants: [tenant] }));

    const wrapper = mount(StudentRepInstitutionCard, {
      props: {
        institution: {
          id: 'inst-1',
          name: 'Institucija',
          tenant,
          representatives: [],
        } as unknown as App.Entities.Institution,
      },
      global: { stubs },
    });

    expect(wrapper.find('a').attributes('href')).toContain(expectedSubdomain);
  });
});
