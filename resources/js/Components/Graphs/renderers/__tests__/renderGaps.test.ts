import * as d3 from 'd3';
import { expect, it } from 'vite-plus/test';

import type { GanttColors } from '../../ganttColors';
import { renderGaps } from '../renderGaps';

it('draws a one-day check-in as a whole day', () => {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  const day = new Date(2026, 2, 15);

  renderGaps({
    g: d3.select(svg).append('g'),
    x: d3
      .scaleTime()
      .domain([new Date(2026, 2, 10), new Date(2026, 2, 20)])
      .range([0, 1000]),
    gaps: [{ institution_id: 'a', rowKey: 'a', fromDate: day, untilDate: day }],
    colors: {} as GanttColors,
    rowCenter: () => 10,
    rowTop: () => 0,
    rowHeightFor: () => 20,
  });

  expect(Number(svg.querySelector('.check-in-bar')?.getAttribute('width'))).toBeCloseTo(100);
});
