import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref, type EffectScope } from 'vue';

import { createStartFmTrack, readTrack, splitTrack } from '../useStartFmTrack';

const answer = (title: string) =>
  Promise.resolve(new Response(JSON.stringify({ icestats: { source: [{ title }] } })));

let scope: EffectScope;
beforeEach(() => {
  vi.useFakeTimers();
  vi.mocked(fetch).mockReset();
  scope = effectScope();
});
afterEach(() => {
  scope.stop();
  vi.useRealTimers();
});

describe('readTrack', () => {
  it.each([
    [{ icestats: { source: [{ title: '\uFEFFWu-Tang Clan - Tearz' }] } }, 'Wu-Tang Clan - Tearz'],
    [{ icestats: { source: { title: 'Vienas' } } }, 'Vienas'],
    [{ icestats: { source: [{}, { title: ' ' }, { title: 'Antras' }] } }, 'Antras'],
    [{ icestats: {} }, null],
    [null, null],
  ])('%j → %s', (status, track) => {
    expect(readTrack(status)).toBe(track);
  });
});

it('splits the artist from the title only where there are both', () => {
  expect(splitTrack('A - B - C')).toEqual({ artist: 'A', title: 'B - C' });
  expect(splitTrack('Ryto laida')).toEqual({ artist: null, title: 'Ryto laida' });
});

describe('createStartFmTrack', () => {
  it('asks only while the radio plays, and follows the songs', async () => {
    const active = ref(false);
    const track = scope.run(() => createStartFmTrack(active))!;
    await vi.advanceTimersByTimeAsync(60_000);
    expect(fetch).not.toHaveBeenCalled();

    vi.mocked(fetch).mockImplementation(() => answer('A - Pirma'));
    active.value = true;
    await nextTick();
    await flushPromises();
    expect(track.value).toBe('A - Pirma');

    vi.mocked(fetch).mockImplementation(() => answer('B - Antra'));
    await vi.advanceTimersByTimeAsync(15_000);
    expect(track.value).toBe('B - Antra');

    active.value = false;
    await nextTick();
    expect(track.value).toBeNull();
    const asked = vi.mocked(fetch).mock.calls.length;
    await vi.advanceTimersByTimeAsync(60_000);
    expect(fetch).toHaveBeenCalledTimes(asked);
  });

  it('keeps the name through one failure, drops it after two and recovers', async () => {
    vi.mocked(fetch).mockImplementation(() => answer('A - Pirma'));
    const track = scope.run(() => createStartFmTrack(ref(true)))!;
    await flushPromises();
    vi.mocked(fetch).mockRejectedValue(new TypeError('offline'));
    await vi.advanceTimersByTimeAsync(15_000);
    expect(track.value).toBe('A - Pirma');
    await vi.advanceTimersByTimeAsync(15_000);
    expect(track.value).toBeNull();
    vi.mocked(fetch).mockImplementation(() => answer('B - Antra'));
    await vi.advanceTimersByTimeAsync(15_000);
    expect(track.value).toBe('B - Antra');
  });
});
