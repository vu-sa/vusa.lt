import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vite-plus/test';
import { defineComponent, nextTick } from 'vue';

import { provideGanttSettings, type GanttSettings } from '../useGanttSettings';

function settings(): GanttSettings {
  let provided: GanttSettings | undefined;
  mount(
    defineComponent({
      setup() {
        provided = provideGanttSettings();
        return () => null;
      },
    }),
  );
  return provided!;
}

describe('useGanttSettings', () => {
  beforeEach(() => localStorage.clear());

  it('keeps a stored "no padalinys sections" choice as ungrouped', () => {
    localStorage.setItem('gantt-settings', JSON.stringify({ showTenantHeaders: false }));

    expect(settings().groupBy.value).toBe('none');
  });

  it('groups by padalinys by default and remembers a new choice', async () => {
    const first = settings();
    expect(first.groupBy.value).toBe('tenant');

    first.groupBy.value = 'type';
    await nextTick();

    expect(JSON.parse(localStorage.getItem('gantt-settings')!)).toMatchObject({ groupBy: 'type' });
  });

  it('sorts by name by default, remembers a new order and ignores an unknown stored one', async () => {
    const first = settings();
    expect(first.sortBy.value).toBe('name');

    first.sortBy.value = 'last_activity';
    await nextTick();
    expect(JSON.parse(localStorage.getItem('gantt-settings')!)).toMatchObject({
      sortBy: 'last_activity',
    });

    localStorage.setItem('gantt-settings', JSON.stringify({ sortBy: 'popularity' }));
    expect(settings().sortBy.value).toBe('name');
  });

  it('starts at the new zoom while preserving other preferences', async () => {
    localStorage.setItem(
      'gantt-settings',
      JSON.stringify({ dayWidthPx: 9, groupBy: 'type', labelWidth: 250 }),
    );

    const current = settings();
    expect(current.dayWidthPx.value).toBe(1.5);
    expect(current.groupBy.value).toBe('type');
    expect(current.labelWidth.value).toBe(250);
    current.setDayWidth(4);
    await nextTick();
    expect(settings().dayWidthPx.value).toBe(4);
  });

  it('snaps a stored zoom to the nearest stop the slider can show', () => {
    localStorage.setItem('gantt-zoom:v2', '12');

    expect(settings().dayWidthPx.value).toBe(9);
  });
});
