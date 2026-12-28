import { describe, expect, it } from 'vite-plus/test';
import { mount } from '@vue/test-utils';

import { commonStubs } from '@/tests/stubs';

import GanttLegendModal from '../GanttLegendModal.vue';
import { ganttColors } from '../ganttColors';

describe('GanttLegendModal', () => {
  it('shows every meeting colour the chart draws, from the chart palette', () => {
    const wrapper = mount(GanttLegendModal, { props: { isOpen: true }, global: { stubs: commonStubs } });

    const fills = wrapper.findAll('[data-slot="gantt-legend-meeting-statuses"] svg > path').map(path => path.attributes('fill'));

    expect(fills).toEqual([
      ganttColors.meetingAligned,
      ganttColors.meetingMixed,
      ganttColors.meetingMisaligned,
      ganttColors.meetingComplete,
      ganttColors.meetingIncomplete,
      ganttColors.meetingNoItems,
      ganttColors.meetingUnauthorized,
    ]);
  });
});
