import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { studySetsByTenant, studySetTenants } from '@/mocks/publicContentFixtures';
import ShowStudySets from '@/Pages/Public/ShowStudySets.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

const ALL = [
  'Skaitmeninė humanitarika ir tekstynai',
  'Duomenų analizės pagrindai',
  'Programų kokybė ir testavimas',
];

function mountPage() {
  // PublicLayout provides the breadcrumb state the page writes into.
  const Host = defineComponent({
    setup() {
      createBreadcrumbState('public');
      return () => h(ShowStudySets, { tenants: studySetTenants, studySetsByTenant });
    },
  });

  const wrapper = mount(Host, { global: { stubs: { PublicBreadcrumbs: true } } });
  const sets = () => wrapper.findAll('[data-slot="study-set"]');

  return {
    wrapper,
    sets,
    names: () => ALL.filter((name) => sets().some((set) => set.text().includes(name))),
    courses: () =>
      wrapper.findAll('[data-slot="study-set-course"]').map((course) => course.get('p').text()),
    filter: (index: number) => wrapper.findAllComponents({ name: 'PublicFilterPopover' })[index]!,
  };
}

describe('Public/ShowStudySets.vue', () => {
  beforeEach(() => {
    vi.mocked(usePage).mockReturnValue(createMockPage());
  });

  afterEach(() => {
    window.history.replaceState(null, '', '/');
  });

  it('lists every faculty closed, and opens a set to its courses and reviews', async () => {
    const { wrapper, names, courses, sets } = mountPage();
    expect(names()).toEqual(ALL);
    expect(courses()).toEqual([]);

    await sets()
      .find((set) => set.text().includes('Duomenų analizės'))!
      .get('button')
      .trigger('click');
    expect(courses()).toHaveLength(3);
    expect(wrapper.text()).not.toContain('doc. dr. R. Kalinauskas');

    await wrapper.get('[aria-controls="course-course-1-reviews"]').trigger('click');
    expect(wrapper.text()).toContain('doc. dr. R. Kalinauskas');
  });

  it('starts from ?faculty= and keeps the address in step with the filter', async () => {
    window.history.replaceState(null, '', '/?faculty=4,999');
    const { names, filter } = mountPage();
    expect(names()).toEqual([ALL[0]]);

    await filter(0).vm.$emit('toggle', '3');
    expect(names()).toEqual(ALL);
    expect(new URLSearchParams(window.location.search).get('faculty')).toBe('4,3');

    await filter(0).vm.$emit('clear');
    expect(window.location.search).toBe('');
  });

  it('prefers the unit of the current subdomain to ?faculty=', () => {
    window.history.replaceState(null, '', '/?faculty=4');
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ tenant: { alias: 'mif', type: 'padalinys' } }),
    );

    expect(mountPage().names()).toEqual(ALL.slice(1));
  });

  it('opens the sets a search finds, by course name too', async () => {
    const { wrapper, names, courses } = mountPage();
    await wrapper.get('input[type="search"]').setValue('mašininį');

    expect(names()).toEqual(['Duomenų analizės pagrindai']);
    expect(courses()).toHaveLength(3);
  });

  it("shows only the chosen semester's courses", async () => {
    const { courses, filter } = mountPage();
    await filter(1).vm.$emit('toggle', 'autumn');

    expect(courses()).toEqual([
      'Tekstynų lingvistikos įvadas',
      'Taikomoji statistika su R',
      'Programų sistemų testavimas',
    ]);
  });
});
