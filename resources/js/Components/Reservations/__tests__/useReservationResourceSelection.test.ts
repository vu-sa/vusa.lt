import { describe, expect, it } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import { reservationRecord } from '../reservationStoryFixtures';
import {
  decisionPivotIds,
  useReservationResourceSelection,
} from '../useReservationResourceSelection';

function setupSelection() {
  const record = reservationRecord(
    {
      name: 'Conference',
      items: [
        { name: 'Projector' },
        { name: 'Screen' },
        { name: 'Speaker', state: 'reserved', unit: 'vusa' },
      ],
    },
    'managerOfTwo',
  );
  const target = ref(record.decisionTarget);
  const filter = ref('all');
  const selection = useReservationResourceSelection(
    () => target.value,
    () => filter.value,
  );
  const ids = target.value.resources.map(({ pivot }) => String(pivot.id));

  return { target, filter, selection, ids };
}

describe('reservation resource selection', () => {
  it('only offers decisions that cover every selected pivot', () => {
    const { selection, ids } = setupSelection();
    selection.toggle(ids.slice(0, 2));
    expect(selection.choices.value.map((choice) => choice.decision)).toContain('approved');
    expect(decisionPivotIds(selection.target.value, 'approved')).toEqual(ids.slice(0, 2));

    selection.toggle(ids.slice(2));
    expect(selection.choices.value.map((choice) => choice.decision)).toEqual(['resolved']);
    expect(selection.target.value.resources.map(({ pivot }) => String(pivot.id))).toEqual(ids);
  });

  it('drops changed pivots and clears selection mode when the tenant filter changes', async () => {
    const { selection, target, filter, ids } = setupSelection();
    selection.active.value = true;
    selection.toggle(ids);
    target.value.resources[0]!.pivot.state = 'reserved';
    await nextTick();
    expect([...selection.selected.value.keys()]).toEqual(ids.slice(1));

    filter.value = 'vusa';
    await nextTick();
    expect(selection.active.value).toBe(false);
    expect(selection.target.value.resources).toEqual([]);
  });
});
