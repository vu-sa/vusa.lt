import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import ChangeMark from '../ChangeMark.vue';

const render = (props: InstanceType<typeof ChangeMark>['$props']) => {
  const mark = mount(ChangeMark, { props }).get('[data-slot="change-mark"]');

  return {
    better: mark.attributes('data-better'),
    classes: mark.classes(),
    text: mark.get('[aria-hidden="true"]:not(svg)').text(),
  };
};

describe('ChangeMark', () => {
  it('colours by whether the change is good, not by its direction', () => {
    expect(render({ by: 3 }).classes).toContain('text-status-success');
    expect(render({ by: -3 }).classes).toContain('text-status-danger');
    expect(render({ by: -3, lowerIsBetter: true }).classes).toContain('text-status-success');
    expect(render({ by: 3, lowerIsBetter: true }).better).toBe('false');
  });

  it('tells percentages from percentage points', () => {
    expect(render({ by: 12, unit: '%' }).text).toBe('12%');
    expect(render({ by: 2, unit: 'points' }).text).toBe('2 charts.points');
  });

  it('adds a percentage to a count unless it started from only a few', () => {
    expect(render({ by: -10, from: 40 }).text).toBe('10 (25%)');
    expect(render({ by: 2, from: 3 }).text).toBe('2');
  });
});
