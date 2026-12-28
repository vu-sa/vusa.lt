import { Users } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import ChartPanel from '../ChartPanel.vue';
import { tableToCsv } from '../charts/exportChart';
import MeetingRhythm from '../charts/MeetingRhythm.vue';
import RateProfile from '../charts/RateProfile.vue';
import { wholeShares } from '../charts/shares';
import UnitLine from '../charts/UnitLine.vue';

describe('ChartPanel', () => {
  const views = [
    { id: 'line', label: 'Palyginimas' },
    { id: 'votes', label: 'Balsavimai' },
  ];
  const mountPanel = () =>
    mount(ChartPanel, {
      props: {
        title: 'Balsavimai',
        views,
        table: [
          ['', 'Sutapo'],
          ['MIF', 12],
        ],
      },
      slots: {
        default: '<template #default="{ view }"><p data-testid="view">{{ view }}</p></template>',
      },
    });

  it('switches between the views and the table', async () => {
    const wrapper = mountPanel();
    expect(wrapper.get('[data-testid="view"]').text()).toBe('line');

    const buttons = wrapper.findAll('[data-export="hide"] button');
    await buttons[1]!.trigger('click');
    expect(wrapper.get('[data-testid="view"]').text()).toBe('votes');

    const table = wrapper.get('[data-testid="chart-table-toggle"]');
    await table.trigger('click');
    expect(wrapper.find('[data-testid="view"]').exists()).toBe(false);
    expect(wrapper.get('tbody').text()).toContain('MIF');

    await table.trigger('click');
    expect(wrapper.get('[data-testid="view"]').text()).toBe('votes');
  });

  it('follows a first view that arrives later until the reader chooses', async () => {
    const wrapper = mountPanel();
    await wrapper.setProps({ views: [{ id: 'areas', label: 'Plotai' }, ...views] });
    expect(wrapper.get('[data-testid="view"]').text()).toBe('areas');

    await wrapper.findAll('[data-export="hide"] button')[1]!.trigger('click');
    await wrapper.setProps({ views: [{ id: 'other', label: 'Kita' }, ...views] });
    expect(wrapper.get('[data-testid="view"]').text()).toBe('line');
  });

  it('falls back to the first view when the chosen one is no longer offered', async () => {
    const wrapper = mountPanel();
    await wrapper.findAll('[data-export="hide"] button')[0]!.trigger('click');
    await wrapper.setProps({ views: [views[1]!] });
    expect(wrapper.get('[data-testid="view"]').text()).toBe('votes');
  });
});

describe('MeetingRhythm', () => {
  const row = {
    key: '1',
    label: 'Taryba',
    size: 2,
    meetings: [
      { date: '2026-07-01', tone: 'a' as const, note: '' },
      { date: '2026-07-08', tone: 'b' as const, note: '' },
      { date: '2026-07-11', tone: 'a' as const, note: '' },
    ],
  };
  const period = { from: '2026-07-01', to: '2026-07-21', label: 'Posėdžiai' };

  it('draws one cell per started week and only leaves weeks without meetings pale', () => {
    const wrapper = mount(MeetingRhythm, { props: { rows: [row], heat: 'size', ...period } });
    const fills = wrapper.findAll('rect').map((cell) => cell.attributes('style'));
    expect(fills).toHaveLength(3);
    expect(fills[2]).not.toBe(fills[1]);
  });

  it('counts the longest break, the one since the last meeting included', () => {
    const gapOf = (to: string) =>
      mount(MeetingRhythm, { props: { rows: [row], ...period, to } })
        .get('[data-longest-gap]')
        .attributes('data-longest-gap');

    expect(gapOf('2026-07-12')).toBe('7');
    expect(gapOf('2026-07-21')).toBe('10');
  });
});

it('RateProfile draws no position for a rate without data', () => {
  const rate = { label: 'Posėdžiauja', hint: '', icon: Users };
  const wrapper = mount(RateProfile, {
    props: {
      rates: [
        { ...rate, key: 'met', value: null, before: null, average: 60 },
        { ...rate, key: 'aligned', value: 40, before: null, average: null },
      ],
    },
  });
  const [empty, known] = wrapper.findAll('li.grid');
  expect(empty!.text()).toContain('–');
  expect(empty!.findAll('[data-slot=rate-now]')).toHaveLength(0);
  expect(known!.findAll('[data-slot=rate-now]')).toHaveLength(1);
});

it('UnitLine selects a unit by pointer and keyboard', async () => {
  const wrapper = mount(UnitLine, {
    props: { units: [{ key: '7', label: 'MIF', value: 80 }], average: null, label: 'Atitikimas' },
  });
  const chip = wrapper.get('[role="button"]');
  await chip.trigger('click');
  await chip.trigger('keydown', { key: 'Enter' });
  expect(wrapper.emitted('select')).toEqual([['7'], ['7']]);
});

it('whole shares always add up to a hundred', () => {
  expect(wholeShares([1, 1, 1])).toEqual([34, 33, 33]);
  expect(wholeShares([0, 0])).toEqual([0, 0]);
});

it('CSV keeps quotes and separators inside their cell', async () => {
  expect(
    await tableToCsv([
      ['Institucija', 'Posėdžiai'],
      ['„A"; B', 3],
    ]).text(),
  ).toContain('"„A""; B";"3"');
});
