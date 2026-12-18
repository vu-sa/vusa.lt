import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';

import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import DonutShareChart from '../DonutShareChart.vue';
import InstitutionUnitChart from '../InstitutionUnitChart.vue';
import LollipopRateChart from '../LollipopRateChart.vue';
import SegmentedBarChart from '../SegmentedBarChart.vue';
import StatisticsFilterBar from '../StatisticsFilterBar.vue';
import TenantTypeGrid from '../TenantTypeGrid.vue';
import { splitColumns } from '../statisticsLayout';
import type { StatisticsInstitution, StatisticsTenant, StatisticsType } from '../types';
import { unitLabel } from '../unitLabel';
import VerticalColumnChart from '../VerticalColumnChart.vue';

const types: StatisticsType[] = [
  { id: 13, title: 'SPK', per_body: true },
  { id: 22, title: 'Dekanatas', per_body: false },
  { id: 30, title: 'Taryba', per_body: false },
  { id: 40, title: 'Rinkimų komisija', per_body: false },
];

const institution = (
  id: string,
  typeId: number | null,
  state: StatisticsInstitution['state'],
  meetings: number,
  vacant = 0,
  duties = 2,
  activityStatus: StatisticsInstitution['activity_status'] = 'current',
): StatisticsInstitution => ({
  id,
  name: `Institucija ${id}`,
  type_id: typeId,
  state,
  activity_status: activityStatus,
  meetings_count: meetings,
  active_representatives: 1,
  representatives: [{ id: `rep-${id}`, name: `Atstovas ${id}`, profile_photo_path: null }],
  duties_total: duties,
  duties_vacant: vacant,
});

const representatives = {
  total: 10,
  active_last_30_days: 6,
  active_last_7_days: 2,
  active_8_to_30_days: 4,
  inactive_over_30_days: 3,
  never_logged_in: 1,
};

const tenant = (id: number, shortname: string, institutions: StatisticsInstitution[]): StatisticsTenant => ({
  id,
  shortname,
  meetings_count: institutions.reduce((sum, body) => sum + body.meetings_count, 0),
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

const totals = { meetings_count: 9, duties_total: 15, duties_vacant: 3, representatives: { ...representatives, total: 18 } };

describe('splitColumns', () => {
  it('separates per-body types for their own chart while keeping them at the end of grid columns and dropping unused types', () => {
    const { single, multi, grid } = splitColumns(types, tenants, 'Kitos');

    expect(single.map(column => column.id)).toEqual([22, 30, null]);
    expect(multi.map(column => column.id)).toEqual([13]);
    expect(grid.map(column => column.id)).toEqual([22, 30, null, 13]);
    expect(grid[3]?.perBody).toBe(true);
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
    props: { columns: splitColumns(types, tenants, 'Kitos').grid, tenants, totals, label: 'Grid' },
  });

  it('puts a square per unit and type including SPK separated by a hairline, with a dot where the unit has none', () => {
    const wrapper = mountGrid();
    const chgf = wrapper.get('[data-tenant="1"]');

    expect(chgf.get('[data-unit="1-22"]').attributes('data-state')).toBe('declared_none');
    expect(chgf.get('[data-unit="1-22"] text').text()).toBe('0');
    expect(chgf.get('[data-unit="1-30"] text').text()).toBe('2');
    expect(chgf.find('[data-unit="1-30"] [data-vacancy-mark]').exists()).toBe(true);
    expect(chgf.findAll('[data-missing]')).toHaveLength(1);
    expect(wrapper.get('[data-unit="2-30"]').find('text').exists()).toBe(false);
    expect(wrapper.find('[data-unit="1-13"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="grid-multi-separator"]').exists()).toBe(true);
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

  it('highlights the row and column on hover with rep avatars, avoids native title, and pins popover on click', async () => {
    const wrapper = mountGrid();
    const square = wrapper.get('[data-unit="1-13"]');

    expect(square.find('title').exists()).toBe(false);

    await square.trigger('pointerenter', { clientX: 100, clientY: 120 });
    expect(wrapper.find('[data-slot="grid-row-highlight"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="grid-column-highlight"]').exists()).toBe(true);
    expect(document.body.querySelector('[data-slot="tooltip-representatives"]')?.textContent).toContain('Atstovas spk-1');

    await square.trigger('click');
    const popover = document.body.querySelector('[data-slot="unit-square-popover"]');
    expect(popover?.textContent).toContain('Institucija spk-1');
    expect(popover?.textContent).toContain('Institucija spk-2');
    expect(popover?.textContent).toContain('Atstovas spk-1');

    wrapper.unmount();
  });

  it('supports expanded 2-row micro-squares (expanding column span above 4 bodies) and status coloring', () => {
    const manyBodies = Array.from({ length: 6 }, (_, i) => institution(`spk-${i}`, 13, 'met', i + 1, 0, 2, i === 0 ? 'overdue' : 'current'));
    const expandedTenants = [tenant(1, 'VU SA CHGF', manyBodies)];
    const cols = splitColumns(types, expandedTenants, 'Kitos').grid;

    const summed = mount(TenantTypeGrid, { props: { columns: cols, tenants: expandedTenants, totals, label: 'Grid', viewMode: 'summed', colorMode: 'status' } });
    const expanded = mount(TenantTypeGrid, { props: { columns: cols, tenants: expandedTenants, totals, label: 'Grid', viewMode: 'expanded', colorMode: 'status' } });

    expect(summed.get('[data-unit="1-13"]').attributes('data-state')).toBe('overdue');
    const expandedUnits = expanded.findAll('[data-tenant="1"] [data-unit]');
    expect(expandedUnits).toHaveLength(6);
    // Good states (current) come first in status mode, matching period mode ordering.
    expect(expandedUnits[0]?.attributes('data-state')).toBe('current');
    expect(expandedUnits[expandedUnits.length - 1]?.attributes('data-state')).toBe('overdue');
    expect(Number(expanded.get('svg').attributes('width'))).toBeGreaterThan(Number(summed.get('svg').attributes('width')));
  });

  it('shows filled seat coverage and active rep meters instead of duplicate unrepresented and vacant columns', () => {
    const wrapper = mountGrid();

    expect(wrapper.get('[data-tenant="1"] [data-figure="meetings"]').text()).toBe('5');
    expect(wrapper.get('[data-tenant="1"] [data-figure="coverage"]').text()).toBe('6 / 9');
    expect(wrapper.find('[data-tenant="1"] [data-meter="coverage"]').exists()).toBe(true);
    expect(wrapper.find('[data-tenant="1"] [data-meter="active"]').exists()).toBe(true);
    expect(wrapper.find('[data-figure="unrepresented"]').exists()).toBe(false);
    expect(wrapper.find('[data-figure="vacant"]').exists()).toBe(false);
    expect(wrapper.get('[data-column-total="22"]').text()).toBe('1/3');
    expect(wrapper.get('[data-column-total="30"]').text()).toBe('1/2');
    expect(wrapper.get('[data-column-total="13"]').text()).toBe('2/3');
    expect(wrapper.get('[data-total-figure="coverage"]').text()).toBe('12 / 15');
    expect(wrapper.get('[data-total-figure="active"]').text()).toBe('6 / 18');
  });

  it('renders short_name horizontally (unrotated) while rotating full titles and keeping full titles in tooltips/popovers', async () => {
    const shortTypes: StatisticsType[] = [
      { id: 13, title: 'Studijų programos komitetas', short_name: 'SPK', per_body: true },
      { id: 22, title: 'Dekanatas', short_name: null, per_body: false },
      { id: 30, title: 'Fakulteto taryba', short_name: 'Taryba', per_body: false },
    ];
    const wrapper = mount(TenantTypeGrid, {
      props: { columns: splitColumns(shortTypes, tenants, 'Kitos').grid, tenants, totals, label: 'Grid' },
    });

    const spkHeading = wrapper.get('[data-column-heading="13"]');
    const tarybaHeading = wrapper.get('[data-column-heading="30"]');
    const otherHeading = wrapper.get('[data-column-heading="other"]');
    const dekanatasHeading = wrapper.get('[data-column-heading="22"]');

    expect(spkHeading.text()).toBe('SPK');
    expect(spkHeading.attributes('transform')).toBeUndefined();
    expect(tarybaHeading.text()).toBe('Taryba');
    expect(tarybaHeading.attributes('transform')).toBeUndefined();
    expect(otherHeading.text()).toBe('Kitos');
    expect(otherHeading.attributes('transform')).toBeUndefined();
    expect(dekanatasHeading.text()).toBe('Dekanatas');
    expect(dekanatasHeading.attributes('transform')).toContain('rotate(-40');

    await wrapper.get('[data-unit="1-13"]').trigger('pointerenter', { clientX: 100, clientY: 120 });
    expect(document.body.querySelector('[data-slot="statistics-tooltip"]')?.textContent).toContain('Studijų programos komitetas');

    await wrapper.get('[data-unit="1-13"]').trigger('click');
    expect(document.body.querySelector('[data-slot="unit-square-popover"]')?.textContent).toContain('Studijų programos komitetas');

    wrapper.unmount();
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

  it('lists every name outside the SVG as links and opens a popover when a square is clicked', async () => {
    const wrapper = mount(InstitutionUnitChart, { props: { rows, label: 'SPK' } });

    const names = wrapper.get('[data-slot="unit-chart-names"]');
    expect(names.findAll('li')).toHaveLength(4);
    expect(names.findAll('[data-slot="institution-coverage"]')).toHaveLength(3);

    await wrapper.get('[data-unit="b"]').trigger('click');
    const popover = document.body.querySelector('[data-slot="unit-square-popover"]');
    expect(popover?.textContent).toContain('Institucija b');

    wrapper.unmount();
  });
});

describe('SegmentedBarChart', () => {
  it('renders tinted segments, inline legend, totals row, and tooltip on row focus', async () => {
    const wrapper = mount(SegmentedBarChart, {
      props: {
        label: 'Test bars',
        series: [
          { key: 'a', label: 'A series', tone: 'success' },
          { key: 'b', label: 'B series', tone: 'attention' },
        ],
        rows: [
          { key: 'r1', label: 'Row 1', values: { a: 6, b: 4 } },
          { key: 'r2', label: 'Row 2', values: { a: 2, b: 0 } },
        ],
        totals: { key: 'total', label: 'Total', values: { a: 8, b: 4 } },
      },
    });

    expect(wrapper.find('[data-slot="chart-legend"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-bar-row]')).toHaveLength(2);
    expect(wrapper.find('[data-slot="segmented-bar-totals"]').exists()).toBe(true);
    expect(wrapper.get('[data-bar-row="r1"]').findAll('[data-segment]')).toHaveLength(2);

    await wrapper.get('[data-bar-row="r1"]').trigger('pointerenter', { clientX: 50, clientY: 60 });
    expect(document.body.querySelector('[data-slot="statistics-tooltip"]')?.textContent).toContain('Row 1');

    wrapper.unmount();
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

describe('StatisticsPanel', () => {
  it('renders top headline with OverviewChart summary, badge, footer, and toggles collapsible body', async () => {
    const wrapper = mount(StatisticsPanel, {
      props: {
        title: 'SPK',
        badge: 'Dabar',
        headline: '12 / 15',
        summary: '12 iš 15 posėdžiavo.',
        footnote: 'Pastaba apačioje.',
        collapsible: true,
        startCollapsed: true,
      },
      slots: {
        default: '<div data-testid="panel-body">Chart</div>',
      },
    });

    expect(wrapper.find('[data-slot="statistics-panel-badge"]').text()).toBe('Dabar');
    expect(wrapper.find('[data-slot="statistics-panel-collapsed-summary"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="panel-body"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="statistics-panel-footer"]').exists()).toBe(false);

    await wrapper.get('[data-slot="statistics-panel-toggle"]').trigger('click');
    expect(wrapper.emitted('update:open')).toEqual([[true]]);
    expect(wrapper.find('[data-testid="panel-body"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="chart-summary"]').text()).toContain('12 iš 15 posėdžiavo.');
    expect(wrapper.find('[data-slot="statistics-panel-footer"]').text()).toContain('Pastaba apačioje.');
  });
});

describe('DonutShareChart', () => {
  it('renders donut slices, center total, share rows, and shows tooltip on hover', async () => {
    const wrapper = mount(DonutShareChart, {
      props: {
        label: 'Formatas',
        centerLabel: 'posėdžiai',
        segments: [
          { key: 'in_person', label: 'Gyvas', value: 6, tone: 'cat-1' },
          { key: 'remote', label: 'Nuotolinis', value: 4, tone: 'cat-3' },
        ],
      },
    });

    expect(wrapper.get('[data-slot="donut-total"]').text()).toBe('10');
    expect(wrapper.findAll('[data-donut-slice]')).toHaveLength(2);
    expect(wrapper.findAll('[data-donut-row]')).toHaveLength(2);
    expect(wrapper.get('[data-donut-row="in_person"]').text()).toContain('60%');

    await wrapper.get('[data-donut-row="remote"]').trigger('pointerenter', { clientX: 80, clientY: 90 });
    expect(document.body.querySelector('[data-slot="statistics-tooltip"]')?.textContent).toContain('Nuotolinis');

    wrapper.unmount();
  });
});

describe('VerticalColumnChart', () => {
  it('renders stacked vertical columns, badges, reference line, and hover tooltip', async () => {
    const wrapper = mount(VerticalColumnChart, {
      props: {
        label: 'Pareigybės',
        series: [
          { key: 'filled', label: 'Užimtos', tone: 'success' },
          { key: 'vacant', label: 'Neužimtos', tone: 'danger' },
        ],
        rows: [
          { key: '1', label: 'IF', values: { filled: 8, vacant: 2 }, badge: '-2', badgeTone: 'danger' },
          { key: '2', label: 'FF', values: { filled: 5, vacant: 0 }, badge: '5' },
        ],
        referenceValue: 6,
        referenceLabel: 'Vidurkis: 6',
      },
    });

    expect(wrapper.findAll('[data-column]')).toHaveLength(2);
    expect(wrapper.get('[data-column="1"]').findAll('[data-segment]')).toHaveLength(2);
    expect(wrapper.get('[data-column="1"] [data-slot="column-top-label"]').text()).toBe('-2');
    expect(wrapper.find('[data-slot="column-reference-line"]').exists()).toBe(true);

    await wrapper.get('[data-column="1"]').trigger('pointerenter', { clientX: 60, clientY: 70 });
    expect(document.body.querySelector('[data-slot="statistics-tooltip"]')?.textContent).toContain('IF');

    wrapper.unmount();
  });
});

describe('LollipopRateChart', () => {
  it('renders rate dots, average benchmark line, and tooltip on hover', async () => {
    const wrapper = mount(LollipopRateChart, {
      props: {
        label: 'Savalaikiškumas',
        averagePct: 75,
        averageLabel: 'Vidurkis: 75%',
        items: [
          {
            key: '1',
            label: 'IF',
            pct: 90,
            numerator: 9,
            denominator: 10,
            tone: 'success',
            entries: [{ key: 'within_week', label: 'Per 7 d.', value: 9, tone: 'success' }],
          },
          {
            key: '2',
            label: 'FF',
            pct: 40,
            numerator: 2,
            denominator: 5,
            tone: 'danger',
            entries: [{ key: 'within_week', label: 'Per 7 d.', value: 2, tone: 'success' }],
          },
        ],
      },
    });

    expect(wrapper.findAll('[data-lollipop]')).toHaveLength(2);
    expect(wrapper.find('[data-slot="lollipop-average-line"]').text()).toContain('Vidurkis: 75%');

    await wrapper.get('[data-lollipop="1"]').trigger('pointerenter', { clientX: 60, clientY: 70 });
    expect(document.body.querySelector('[data-slot="statistics-tooltip"]')?.textContent).toContain('90% (9 / 10)');

    wrapper.unmount();
  });
});
