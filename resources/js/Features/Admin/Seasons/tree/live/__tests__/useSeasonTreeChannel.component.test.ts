import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import type { CarriedOrnament } from '../types';
import { useSeasonTreeChannel, type TreeMember } from '../useSeasonTreeChannel';

const echo = vi.hoisted(() => ({ join: vi.fn(), leave: vi.fn() }));
vi.mock('@/echo', () => ({ initEcho: () => echo }));

function subscription() {
  let acknowledge: (data: {
    me: { id: string; info: TreeMember };
    members: Record<string, TreeMember>;
  }) => void;
  return {
    subscription: { subscribed: false },
    on: vi.fn().mockImplementation(function (
      this: unknown,
      _event: string,
      callback: typeof acknowledge,
    ) {
      acknowledge = callback;
      return this;
    }),
    joining: vi.fn().mockReturnThis(),
    leaving: vi.fn().mockReturnThis(),
    listen: vi.fn().mockReturnThis(),
    listenForWhisper: vi.fn().mockReturnThis(),
    whisper: vi.fn(),
    acknowledge(id: string, info: TreeMember) {
      this.subscription.subscribed = true;
      acknowledge({ me: { id, info }, members: { [id]: info } });
    },
  };
}

function setup() {
  let live!: ReturnType<typeof useSeasonTreeChannel>;
  const wrapper = mount(
    defineComponent({
      setup() {
        live = useSeasonTreeChannel(2026);
        return () => h('div');
      },
    }),
  );
  return { live, unmount: () => wrapper.unmount() };
}

const turtle = { id: 'turtle-member', name: 'Turtle', profile_photo_path: null, alias: true };

describe('season tree whispers', () => {
  afterEach(() => {
    vi.useRealTimers();
    vi.resetAllMocks();
  });

  it('rejoins if the subscription acknowledges a stale signed identity', async () => {
    const stale = subscription();
    const fresh = subscription();
    echo.join.mockReturnValueOnce(stale).mockReturnValueOnce(fresh);
    const { live, unmount } = setup();

    await live.connect(true);
    stale.acknowledge('real-user', turtle);
    live.whisperPoke('ornament', 1, 'turtle-visit', true);
    expect(stale.whisper).not.toHaveBeenCalled();

    await flushPromises();
    fresh.acknowledge(turtle.id, turtle);
    live.whisperPoke('ornament', 1, 'turtle-visit', true);
    expect(fresh.whisper).toHaveBeenCalledWith('poke', {
      id: 'ornament',
      direction: 1,
      by: 'turtle-visit',
      alias: true,
    });
    fresh.subscription.subscribed = false;
    live.whisperPoke('ornament', 1, 'turtle-visit', true);
    expect(fresh.whisper).toHaveBeenCalledTimes(1);
    unmount();
  });

  it('discards a pending carry when the ornament is dropped', async () => {
    const current = subscription();
    echo.join.mockReturnValueOnce(current);
    const { live, unmount } = setup();
    await live.connect(true);
    current.acknowledge(turtle.id, turtle);
    vi.useFakeTimers();
    const carry: CarriedOrnament = {
      kind: 'bulb',
      color: '#ffffff',
      second_color: null,
      finish: 'plywood',
      cord: 'twine',
      border: 'straw',
      string_length: 48,
      x: 0.5,
      y: 0.5,
      user: { id: 'turtle-visit', name: 'Turtle', alias: true },
    };

    void live.whisperCarry(carry);
    void live.whisperCarry({ ...carry, x: 0.6 });
    live.whisperDrop(carry.user.id);
    await vi.advanceTimersByTimeAsync(50);

    expect(current.whisper.mock.calls).toEqual([
      ['carry', carry],
      ['drop', { userId: carry.user.id }],
    ]);
    unmount();
  });
});
