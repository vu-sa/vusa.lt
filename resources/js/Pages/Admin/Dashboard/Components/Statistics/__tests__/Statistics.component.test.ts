import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';

import InstitutionUnitChart from '../InstitutionUnitChart.vue';
import StatisticsFilterBar from '../StatisticsFilterBar.vue';
import TenantTypeGrid from '../TenantTypeGrid.vue';
import { splitColumns } from '../statisticsLayout';
import type { StatisticsInstitution, StatisticsTenant, StatisticsType } from '../types';
import { unitLabel } from '../unitLabel';

const types: StatisticsType[] = [
  { id: 13, title: 'SPK', per_body: true },
  { id: 22, title: 'Dekanatas', per_body: false },
  { id: 30, title: 'Taryba', per_body: false },
  { id: 40, title: 'Rinkimų komisija', per_body: false },
];

const institution = (id: string, typeId: number | null, state: StatisticsInstitution['state'], meetings: number, vacant = 0, duties = 2): StatisticsInstitution => ({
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

const tenant = (id: number, shortname: string, institutions: StatisticsInstitution[]): StatisticsTenant => ({
  id,
  shortname,
  cells: [],
  representatives,
  duties_total: institutions.reduce((sum, body) => sum + body.duties_total, 0),
  duties_vacant: institutions.reduce((sum, body) => sum + body.duties_vacant, 0),
  institutions,
});

const tenants: StatisticsTenant[] = [
  tenant(1, 'VU SA CHGF', [
    institution('spk-1', 13, 'met', 3),
    institution('spk-2', 13, 'no_info', 0, 2, 2),
    institution('dek-1', 22, 'declared_none', 0),
    institution('tar-1', 30, 'met', 2, 1, 3),
  ]),
  tenant(2, 'VU SA FF', [
    institution('spk-3', 13, 'met', 1),
    institution('tar-2', 30, 'no_info', 0),
    institution('x', null, 'met', 1),
    institution('dek-2', 22, 'met', 2),
    institution('dek-3', 22, 'no_info', 0, 2, 2),
  ]),
];

const totals = { meetings_count: 7, duties_total: 15, duties_vacant: 3, representatives: { ...representatives, total: 18 } };

describe('splitColumns', () => {
  it('draws per-body types apart, sums the rest into the grid and drops types nobody has', () => {
    const { single, multi } = splitColumns(types, tenants, 'Kitos');

    expect(single.map(column => column.id)).toEqual([22, 30, null]);
    expect(multi.map(column => column.id)).toEqual([13]);
  });
});

describe('unitLabel', () => {
  it('drops the shared prefix but keeps the central unit named', () => {
    expect(unitLabel('VU SA CHGF')).toBe('CHGF');
    expect(unitLabel('VU SA')).toBe('VU SA');
  });
});

describe('TenantTypeGrid', () => {
  const mountGrid = () => mount(TenantTypeGrid, {
    props: { columns: splitColumns(types, tenants, 'Kitos').single, tenants, totals, label: 'Grid' },
  });

  it('puts a square per unit and type, with a dot where the unit has none and per-body types left out', () => {
    const wrapper = mountGrid();
    const chgf = wrapper.get('[data-tenant="1"]');

    expect(chgf.get('[data-unit="1-22"]').attributes('data-state')).toBe('declared_none');
    expect(chgf.get('[data-unit="1-22"] text').text()).toBe('0');
    expect(chgf.get('[data-unit="1-30"] text').text()).toBe('2');
    expect(chgf.find('[data-unit="1-30"] [data-vacancy-mark]').exists()).toBe(true);
    expect(chgf.findAll('[data-missing]')).toHaveLength(1);
    expect(wrapper.get('[data-unit="2-30"]').find('text').exists()).toBe(false);
    expect(wrapper.find('[data-unit="1-13"]').exists()).toBe(false);
  });

  it('sums several bodies of a type into one stacked square, marked when one of them has no reps', () => {
    const square = mountGrid().get('[data-unit="2-22"]');

    expect(square.attributes('data-state')).toBe('met');
    expect(square.attributes('data-bodies')).toBe('2');
    expect(square.find('[data-stacked]').exists()).toBe(true);
    expect(square.find('text').text()).toBe('2');
    expect(square.find('[data-vacancy-mark]').exists()).toBe(true);
    expect(square.find('rect[data-unstaffed]').exists()).toBe(false);
  });

  it('counts every body of the unit in its meetings, and totals from the payload', () => {
    const wrapper = mountGrid();

    expect(wrapper.get('[data-tenant="1"] [data-figure="meetings"]').text()).toBe('5');
    expect(wrapper.get('[data-tenant="1"] [data-figure="unrepresented"]').text()).toBe('1 / 4');
    expect(wrapper.get('[data-tenant="1"] [data-figure="vacant"]').text()).toBe('3 / 9');
    expect(wrapper.get('[data-total-figure="unrepresented"]').text()).toBe('2 / 9');
    expect(wrapper.get('[data-column-total="22"]').text()).toBe('1/2');
    expect(wrapper.get('[data-column-total="30"]').text()).toBe('1/2');
    expect(wrapper.get('[data-total-figure="active"]').text()).toBe('6 / 18');
  });
});

describe('InstitutionUnitChart', () => {
  const rows = [
    { key: '1', label: 'CHGF', institutions: [institution('a', 13, 'no_info', 0, 2, 2), institution('b', 13, 'met', 4, 1, 3), institution('c', 13, 'declared_none', 0), institution('d', 13, 'met', 5, 0, 0)] },
    { key: '2', label: 'FF', institutions: [] },
  ];

  it('draws a row per unit that has such bodies, met first and unrepresented bodies, duty-less ones too, last', () => {
    const wrapper = mount(InstitutionUnitChart, { props: { rows, label: 'SPK' } });

    expect(wrapper.findAll('[data-row]')).toHaveLength(1);
    const units = wrapper.get('[data-row="1"]').findAll('[data-unit]');
    expect(units.map(unit => unit.attributes('data-unit'))).toEqual(['b', 'c', 'd', 'a']);
    expect(wrapper.get('[data-unit="d"] rect').attributes('data-unstaffed')).toBe('true');
    expect(wrapper.get('[data-unit="a"] rect').attributes('data-unstaffed')).toBe('true');
  });

  it('lists every name outside the SVG, so nothing depends on hover', () => {
    const wrapper = mount(InstitutionUnitChart, { props: { rows, label: 'SPK' } });

    const names = wrapper.get('[data-slot="unit-chart-names"]');
    expect(names.findAll('li')).toHaveLength(4);
    expect(names.findAll('[data-slot="institution-vacancies"]')).toHaveLength(2);
  });
});

describe('StatisticsFilterBar', () => {
  const props = {
    cadences: [{ id: 'c1', label: '2026–2027' }, { id: 'c0', label: '2025–2026' }],
    cadenceId: 'c1',
    part: 'whole' as const,
    tenants: [{ id: 1, shortname: 'CHGF' }, { id: 2, shortname: 'FF' }],
    filteredTenantIds: [2],
    types: [{ id: 22, title: 'Dekanatas' }, { id: 30, title: 'Taryba' }],
    filteredTypeIds: [30],
    canClear: true,
  };

  it('keeps every filter open and asks for the semester and units the index way', async () => {
    const wrapper = mount(StatisticsFilterBar, { props });

    expect(wrapper.get('[data-testid="statistics-cadence-trigger"]').text()).toContain('2026–2027');
    expect(wrapper.get('[data-testid="statistics-tenants-trigger"]').text()).toContain('1');
    expect(wrapper.get('[data-testid="statistics-types-trigger"]').text()).toContain('1');
    await wrapper.get('[data-filter-id="spring"]').trigger('click');
    await wrapper.get('[data-testid="statistics-clear"]').trigger('click');

    expect(wrapper.emitted('part')).toEqual([['spring']]);
    expect(wrapper.emitted('clear')).toHaveLength(1);
  });
});
