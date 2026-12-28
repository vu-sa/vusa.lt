import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref } from 'vue';

import type { LiveUpdate } from '@/Plugins/inertiaLive';

const bus = vi.hoisted(() => ({ send: (_update: unknown) => {} }));
vi.mock('@/Plugins/inertiaLive', async () => {
  const { ref: vueRef } = await import('vue');

  return {
    liveUpdatesHeld: vueRef(false),
    onLiveUpdate: (listener: (update: unknown) => void) => {
      bus.send = listener;
      return () => {};
    },
  };
});

const { useLiveChanges } = await import('../useLiveChanges');
const { liveUpdatesHeld } = await import('@/Plugins/inertiaLive');

const ona = { id: '1', name: 'Ona' };
const jonas = { id: '2', name: 'Jonas' };
const update = (actor: LiveUpdate['actor'], channel = 'records.meeting.1'): LiveUpdate => ({
  channel,
  actor,
  at: '2026-12-26T10:00:00+02:00',
});

function setup() {
  const rows = ref([
    { id: 'a', title: 'A' },
    { id: 'b', title: 'B' },
  ]);
  const scope = effectScope();
  const live = scope.run(() =>
    useLiveChanges(
      () => 'records.meeting.1',
      () => rows.value,
    ),
  )!;

  return { rows, live, scope };
}

describe('useLiveChanges', () => {
  beforeEach(() => vi.useFakeTimers());
  afterEach(() => {
    liveUpdatesHeld.value = false;
    vi.useRealTimers();
  });

  it('names who changed the record and marks only the changed and new rows', async () => {
    const { rows, live, scope } = setup();
    bus.send(update(ona));
    bus.send(update(jonas));
    bus.send(update(ona));
    expect(live.change.value?.actors).toEqual([ona, jonas]);

    rows.value = [
      { id: 'a', title: 'A' },
      { id: 'b', title: 'B2' },
      { id: 'c', title: 'C' },
    ];
    await nextTick();
    expect([...live.changedIds.value]).toEqual(['b', 'c']);
    expect(live.change.value?.tally).toEqual({ added: 1, changed: 1, moved: 0, removed: 0 });

    await vi.advanceTimersByTimeAsync(2400);
    expect(live.changedIds.value.size).toBe(0);
    await vi.advanceTimersByTimeAsync(8000);
    expect(live.change.value).toBeNull();
    scope.stop();
  });

  it('marks only the row that moved, not those it passed', async () => {
    const { rows, live, scope } = setup();
    rows.value = ['a', 'b', 'c', 'd'].map((id) => ({ id, title: id }));
    await nextTick();
    bus.send(update(ona));
    rows.value = ['d', 'a', 'b', 'c'].map((id) => ({ id, title: id }));
    await nextTick();
    expect([...live.changedIds.value]).toEqual(['d']);
    expect(live.change.value?.tally).toEqual({ added: 0, changed: 0, moved: 1, removed: 0 });
    scope.stop();
  });

  it("marks nothing for the reader's own save or another record", async () => {
    const { rows, live, scope } = setup();
    bus.send(update(ona, 'records.meeting.2'));
    rows.value = [{ id: 'a', title: 'mano' }];
    await nextTick();
    expect(live.change.value).toBeNull();
    expect(live.changedIds.value.size).toBe(0);
    scope.stop();
  });

  it('does not mark a row the reader saves while a change is held back', async () => {
    const { rows, live, scope } = setup();
    liveUpdatesHeld.value = true;
    bus.send(update(ona));
    rows.value = [
      { id: 'a', title: 'mano' },
      { id: 'b', title: 'B' },
    ];
    await nextTick();
    expect(live.changedIds.value.size).toBe(0);

    liveUpdatesHeld.value = false;
    rows.value = [
      { id: 'a', title: 'mano' },
      { id: 'b', title: 'Onos' },
    ];
    await nextTick();
    expect([...live.changedIds.value]).toEqual(['b']);
    scope.stop();
  });

  it('keeps saying that the record was deleted', async () => {
    const { live, scope } = setup();
    bus.send(update(jonas));
    bus.send({ ...update(ona), deleted: true });
    await vi.advanceTimersByTimeAsync(60_000);
    expect(live.change.value).toMatchObject({ actors: [ona], deleted: true });
    scope.stop();
  });

  it('keeps the mark for as long as the change is held back', async () => {
    const { live, scope } = setup();
    liveUpdatesHeld.value = true;
    bus.send(update(ona));
    await vi.advanceTimersByTimeAsync(60_000);
    expect(live.waiting.value).toBe(true);

    liveUpdatesHeld.value = false;
    await vi.advanceTimersByTimeAsync(10_000);
    expect(live.change.value).toBeNull();
    scope.stop();
  });
});
