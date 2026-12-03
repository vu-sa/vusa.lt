import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';

import InstitutionUnitChart from '../InstitutionUnitChart.vue';
import TenantTypeMatrix from '../TenantTypeMatrix.vue';
import type { StatisticsInstitution, StatisticsTenant, StatisticsType } from '../types';

const types: StatisticsType[] = [
  { id: 13, title: 'SPK' },
  { id: 22, title: 'Dekanatas' },
  { id: 30, title: 'Taryba' },
];

const institution = (id: string, typeId: number, state: StatisticsInstitution['state'], meetings: number, vacant = 0, duties = 2): StatisticsInstitution => ({
  id,
  name: `Institucija ${id}`,
  type_id: typeId,
  state,
  meetings_count: meetings,
  active_representatives: 1,
  duties_total: duties,
  duties_vacant: vacant,
});

const representatives = { total: 10, active_last_30_days: 6, active_last_7_days: 2, never_logged_in: 1 };

const tenants: StatisticsTenant[] = [
  {
    id: 1,
    shortname: 'CHGF',
    cells: [
      { type_id: 13, state: 'met', meetings_count: 5, institutions_total: 3, met: 2, declared_none: 0, no_info: 1, duties_total: 6, duties_vacant: 2 },
      { type_id: 22, state: 'no_info', meetings_count: 0, institutions_total: 1, met: 0, declared_none: 0, no_info: 1, duties_total: 1, duties_vacant: 0 },
    ],
    representatives,
    duties_total: 7,
    duties_vacant: 2,
    // The untyped body sits in no column but still counts in the totals.
    institutions: [institution('s1', 13, 'met', 3), institution('s2', 13, 'met', 2), { ...institution('u', 13, 'met', 1), type_id: null }],
  },
  {
    id: 2,
    shortname: 'FLF',
    cells: [
      { type_id: 13, state: 'declared_none', meetings_count: 0, institutions_total: 1, met: 0, declared_none: 1, no_info: 0, duties_total: 1, duties_vacant: 1 },
      { type_id: 30, state: 'met', meetings_count: 2, institutions_total: 1, met: 1, declared_none: 0, no_info: 0, duties_total: 3, duties_vacant: 0 },
    ],
    representatives,
    duties_total: 4,
    duties_vacant: 1,
    institutions: [institution('t', 30, 'met', 2)],
  },
];

describe('TenantTypeMatrix', () => {
  it('puts every tenant against every type, with a worded state and totals that include untyped bodies', () => {
    const wrapper = mount(TenantTypeMatrix, { props: { types, tenants } });

    expect(wrapper.findAll('tbody tr')).toHaveLength(2);
    expect(wrapper.get('[data-cell="1-13"]').text()).toContain('5');
    expect(wrapper.get('[data-cell="1-13"]').text()).toContain('visak.statistics.states.met');
    expect(wrapper.get('[data-cell="1-22"]').text()).toContain('–');
    expect(wrapper.get('[data-cell="1-22"] [data-state]').attributes('data-state')).toBe('no_info');
    expect(wrapper.get('[data-cell="1-30"]').find('[data-state]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="matrix-grand-total"]').text()).toBe('8');
    expect(wrapper.get('tbody tr a').attributes('href')).toBe('#tenant-1');
    expect(wrapper.get('[data-vacancies="1"]').text()).toBe('2 / 7');
    expect(wrapper.get('tfoot').text()).toContain('3 / 11');
  });
});

describe('InstitutionUnitChart', () => {
  const institutions = [
    institution('a', 13, 'no_info', 0, 2, 2),
    institution('b', 13, 'met', 4, 1, 3),
    institution('c', 13, 'declared_none', 0),
    institution('d', 22, 'met', 1),
  ];

  it('draws one square per institution, met first, with the meeting count only on met bodies', () => {
    const wrapper = mount(InstitutionUnitChart, { props: { types, institutions, label: 'CHGF' } });

    const spk = wrapper.get('[data-type="13"]');
    const units = spk.findAll('[data-unit]');
    expect(units.map(unit => unit.attributes('data-state'))).toEqual(['met', 'declared_none', 'no_info']);
    expect(units[0]!.find('text').text()).toBe('4');
    expect(units[1]!.find('text').exists()).toBe(false);
    expect(wrapper.find('[data-type="30"]').exists()).toBe(false);
  });

  it('marks a body nobody holds a duty in apart from one with some empty duties', () => {
    const wrapper = mount(InstitutionUnitChart, { props: { types, institutions, label: 'CHGF' } });

    expect(wrapper.get('[data-unit="a"] rect').attributes('data-unstaffed')).toBe('true');
    expect(wrapper.find('[data-unit="a"] [data-vacancy-mark]').exists()).toBe(false);
    expect(wrapper.find('[data-unit="b"] [data-vacancy-mark]').exists()).toBe(true);
    expect(wrapper.find('[data-unit="c"] [data-vacancy-mark]').exists()).toBe(false);
    expect(wrapper.findAll('[data-slot="institution-vacancies"]')).toHaveLength(2);
  });

  it('lists every name outside the SVG, so nothing depends on hover', () => {
    const wrapper = mount(InstitutionUnitChart, { props: { types, institutions, label: 'CHGF' } });

    const names = wrapper.get('[data-slot="unit-chart-names"]');
    expect(names.findAll('li')).toHaveLength(4);
    expect(names.text()).toContain('Institucija b');
  });
});

describe('InstitutionUnitChart without a type column', () => {
  it('gives a body typed only with the root its own row instead of dropping it', () => {
    const untyped: StatisticsInstitution = { ...institution('x', 13, 'met', 2), type_id: null };
    const wrapper = mount(InstitutionUnitChart, { props: { types, institutions: [untyped], label: 'CHGF', hideLegend: true } });

    expect(wrapper.find('[data-type="other"] [data-unit="x"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="unit-chart-legend"]').exists()).toBe(false);
  });
});
