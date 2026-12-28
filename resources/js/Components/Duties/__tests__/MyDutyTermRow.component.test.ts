import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { createMockPage } from '@/tests/helpers/createMockPage';

import MyDutyTermRow from '../MyDutyTermRow.vue';
import type { MyDutyTerm } from '../MyDutyTermRow.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const makeTerm = (overrides: Partial<MyDutyTerm> = {}): MyDutyTerm => ({
  id: 't1',
  dutyName: 'Studentų atstovas',
  dutyHref: '/mano/duties/1',
  institutionName: 'VU MIF taryba',
  institutionIsActive: true,
  institutionHref: '/mano/institutions/1',
  tenant: 'VU SA MIF',
  representsTenant: null,
  startDate: '2026-02-01',
  endDate: null,
  isExOfficio: false,
  roles: [
    { title: 'Koordinavimas', description: 'Padėk atstovams ir koordinuok posėdžius.' },
    { title: 'Komunikacija', description: null },
  ],
  ...overrides,
});

beforeEach(() => {
  vi.clearAllMocks();
  vi.mocked(usePage).mockReturnValue(createMockPage() as ReturnType<typeof usePage>);
});

describe('MyDutyTermRow', () => {
  it('renders duty, institution, tenant, dates and qualifiers without an li root', () => {
    const wrapper = mount(MyDutyTermRow, {
      props: {
        term: makeTerm({
          institutionIsActive: false,
          isExOfficio: true,
          representsTenant: 'VU SA ChGF',
        }),
      },
    });

    expect(wrapper.element.tagName).not.toBe('LI');
    expect(wrapper.text()).toContain('Studentų atstovas');
    expect(wrapper.text()).toContain('VU MIF taryba');
    expect(wrapper.text()).toContain('VU SA MIF');
    expect(wrapper.text()).toContain('2026-02-01');
    expect(wrapper.text()).toContain('access.term.ex_officio');
    expect(wrapper.text()).toContain('access.term.represents');
    expect(wrapper.find('[data-slot="institution-inactive-mark"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('starts closed by default and expands or collapses responsibilities on button click', async () => {
    const wrapper = mount(MyDutyTermRow, {
      props: { term: makeTerm() },
    });

    const toggle = wrapper.get('[data-testid="term-toggle"]');
    expect(toggle.element.tagName).toBe('BUTTON');
    expect(toggle.attributes('aria-expanded')).toBe('false');
    expect(wrapper.find('[data-testid="term-responsibility"]').exists()).toBe(false);

    await toggle.trigger('click');

    expect(toggle.attributes('aria-expanded')).toBe('true');
    expect(toggle.find('svg').classes()).toContain('rotate-180');
    expect(wrapper.findAll('[data-testid="term-responsibility"]')).toHaveLength(2);
    expect(wrapper.get('[data-testid="term-responsibility-description"]').text()).toBe(
      'Padėk atstovams ir koordinuok posėdžius.',
    );

    await toggle.trigger('click');

    expect(toggle.attributes('aria-expanded')).toBe('false');
    expect(wrapper.find('[data-testid="term-responsibility"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('starts open when defaultOpen is set', () => {
    const wrapper = mount(MyDutyTermRow, {
      props: { term: makeTerm(), defaultOpen: true },
    });

    expect(wrapper.get('[data-testid="term-toggle"]').attributes('aria-expanded')).toBe('true');
    expect(wrapper.findAll('[data-testid="term-responsibility"]')).toHaveLength(2);
    wrapper.unmount();
  });

  it('renders no chevron and no toggle button when there are no responsibilities to open', () => {
    const wrapper = mount(MyDutyTermRow, {
      props: { term: makeTerm({ roles: [] }), defaultOpen: true },
    });

    expect(wrapper.find('[data-testid="term-toggle"]').exists()).toBe(false);
    expect(wrapper.find('button').exists()).toBe(false);
    expect(wrapper.find('[data-slot="my-duty-term-responsibilities"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('keeps duty and institution links outside the toggle button', () => {
    const wrapper = mount(MyDutyTermRow, {
      props: { term: makeTerm() },
    });

    const toggle = wrapper.get('[data-testid="term-toggle"]');
    expect(toggle.find('a').exists()).toBe(false);
    expect(wrapper.find('a[href="/mano/duties/1"]').exists()).toBe(true);
    expect(wrapper.find('a[href="/mano/institutions/1"]').exists()).toBe(true);
    wrapper.unmount();
  });
});
