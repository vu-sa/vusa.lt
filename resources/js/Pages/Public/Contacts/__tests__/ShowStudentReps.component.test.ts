import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import type { RepresentativeBody } from '@/Components/Public/Institutions/StudentRepInstitutionCard.vue';

import ShowStudentReps from '../ShowStudentReps.vue';

const stubs = {
  StudentRepInstitutionCard: {
    props: ['institution'],
    template: '<div class="mock-rep-card" :data-name="institution.name" />',
  },
  PublicBreadcrumbs: { template: '<nav class="mock-breadcrumbs" />' },
};

const body = (name: string, ...people: string[]) =>
  ({
    id: name,
    name,
    alias: name,
    representatives: people.map((person) => ({
      id: person,
      name: person,
      email: null,
      photo: null,
      focal_point: null,
    })),
  }) as unknown as RepresentativeBody;

const types = [
  {
    id: 1,
    slug: 'tarybos',
    title: 'Tarybos',
    institutions: [body('MIF taryba', 'Vardenis Pavardenis'), body('FF taryba', 'Jonas Jonaitis')],
  },
  {
    id: 2,
    slug: 'komisija',
    title: 'Komisija',
    institutions: [body('Etikos komisija', 'Petras Petraitis')],
  },
];

function mountPage(props: Partial<InstanceType<typeof ShowStudentReps>['$props']> = {}) {
  return mount(ShowStudentReps, {
    props: {
      types,
      categoryType: null,
      unit: null,
      tabs: [],
      activeTab: 'student-representatives',
      ...props,
    },
    global: { stubs },
  });
}

const names = (wrapper: ReturnType<typeof mountPage>) =>
  wrapper.findAll('.mock-rep-card').map((card) => card.attributes('data-name'));

describe('ShowStudentReps', () => {
  it('groups bodies by type and gathers single bodies in one section', () => {
    const wrapper = mountPage();

    expect(wrapper.findAll('h2').map((heading) => heading.text())).toEqual([
      'Tarybos 2',
      'Kitos institucijos 1',
    ]);
    expect(names(wrapper)).toHaveLength(3);
  });

  it('shows the first six bodies of a long type until asked for all', async () => {
    const wrapper = mountPage({
      types: [
        {
          ...types[0]!,
          institutions: Array.from({ length: 9 }, (_, index) => body(`Komitetas ${index}`)),
        },
      ],
    });

    expect(names(wrapper)).toHaveLength(6);
    await wrapper.get('button[aria-expanded]').trigger('click');
    expect(names(wrapper)).toHaveLength(9);
  });

  it.each([
    ['MIF', ['MIF taryba']],
    ['Petras', ['Etikos komisija']],
  ])('finds bodies by name or representative (%s)', async (query, expected) => {
    const wrapper = mountPage();
    await wrapper.get('[data-slot="public-search-input"] input').setValue(query);

    expect(names(wrapper)).toEqual(expected);
  });

  it('searches the bodies hidden behind the limit too', async () => {
    const wrapper = mountPage({
      types: [
        {
          ...types[0]!,
          institutions: Array.from({ length: 9 }, (_, index) => body(`Komitetas ${index}`)),
        },
      ],
    });
    await wrapper.get('[data-slot="public-search-input"] input').setValue('Komitetas 8');

    expect(names(wrapper)).toEqual(['Komitetas 8']);
  });

  it('offers a way out when nothing matches', async () => {
    const wrapper = mountPage();
    await wrapper.get('[data-slot="public-search-input"] input').setValue('NėraTokio');

    expect(names(wrapper)).toEqual([]);
    expect(wrapper.text()).toContain('Rezultatų nerasta');
    expect(wrapper.text()).toContain('common.clear_search');
  });

  it('asks for every unit in place when the filter is cleared', async () => {
    const wrapper = mountPage({ unit: 'mif' });
    await wrapper.get('select').setValue('visi');

    expect(router.visit).toHaveBeenCalledWith(
      expect.stringContaining('padalinys=visi'),
      expect.objectContaining({ only: ['types', 'unit'] }),
    );
  });
});
