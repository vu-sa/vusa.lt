import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';

import AgendaTemplatePanel from '../AgendaTemplatePanel.vue';
import type { TemplateRecord, TemplateStatistics } from '../types';

const record = (values: Partial<TemplateRecord>): TemplateRecord => ({
  title: 'Vardenis Pavardenis — profesorius (atestacija)',
  url: '/mano/agendaItems/1',
  date: '2026-10-10',
  institution: 'Komisija',
  tenant_id: 1,
  values: { position: 'professor' },
  decision: 'positive',
  student_vote: 'positive',
  passed: null,
  ...values,
});

function mountPanel(items: TemplateRecord[], single = false) {
  const template: TemplateStatistics = {
    key: 'staff_evaluation',
    label: 'Atestacija',
    dimensions: [
      {
        key: 'position',
        label: 'Pareigos',
        options: [
          { value: 'professor', label: 'Profesorius' },
          { value: 'assistant', label: 'Asistentas' },
        ],
      },
    ],
    items,
    plain: 3,
  };

  return mount(AgendaTemplatePanel, {
    props: { template, tenants: [{ id: 1, shortname: 'MIF' }], single },
  });
}

describe('AgendaTemplatePanel', () => {
  it('groups items in the field’s order and splits those the students voted otherwise on', () => {
    const wrapper = mountPanel([
      record({ values: { position: 'assistant' }, decision: 'negative' }),
      record({}),
      record({ values: { position: null }, decision: null }),
    ]);
    const groups = wrapper.getComponent(StateClusters).props('groups');

    expect(groups.map(({ key, figure }) => [key, figure])).toEqual([
      ['professor', '1'],
      ['assistant', '1'],
      ['unknown', '1'],
    ]);
    expect(groups[1]!.marks[0]).toMatchObject({
      state: 'bad',
      second: 'good',
      title: 'Vardenis Pavardenis — profesorius (atestacija)',
      href: '/mano/agendaItems/1',
    });
    expect(groups[0]!.marks[0]!.second).toBeUndefined();
    expect(groups[2]!.marks[0]).toMatchObject({ state: 'open', second: undefined });
  });

  it('offers units only when several are compared', () => {
    expect(
      mountPanel([record({})])
        .getComponent(ChartPanel)
        .props('views')
        .map(({ id }) => id),
    ).toEqual(['position', 'unit']);
    expect(
      mountPanel([record({})], true)
        .getComponent(ChartPanel)
        .props('views')
        .map(({ id }) => id),
    ).toEqual(['position']);
  });

  it('gives a percentage only from ten decisions up', () => {
    expect(mountPanel([record({}), record({ decision: 'negative' })]).text()).toContain('1 / 2');
    expect(mountPanel(Array.from({ length: 10 }, () => record({}))).text()).toContain('100%');
  });

  it('keeps the count of items without a template when nothing uses it yet', () => {
    const wrapper = mountPanel([]);

    expect(wrapper.findComponent(StateClusters).exists()).toBe(false);
    expect(wrapper.text()).toContain('visak.statistics.panels.template.empty');
  });
});
