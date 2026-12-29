import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { effectScope } from 'vue';

import { useTurtleVisitor } from '../useTurtleVisitor';

const mouse = { pointerType: 'mouse' } as PointerEvent;
const touch = { pointerType: 'touch' } as PointerEvent;

const scope = effectScope();
const setup = () => scope.run(() => useTurtleVisitor())!;

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

it('only hints at the switch for a mouse that is elsewhere or passing by', () => {
  const { switchState, move, leave } = setup();

  move(mouse, false);
  vi.advanceTimersByTime(6000);
  expect(switchState.value).toBe('hint');

  move(mouse, true);
  vi.advanceTimersByTime(2000);
  move(mouse, false);
  vi.advanceTimersByTime(2000);
  expect(switchState.value).toBe('hint');

  leave(mouse);
  expect(switchState.value).toBe('hidden');
});

it('shows the switch to a mouse that lingers close to it, and for a while after it leaves', () => {
  const { switchState, move, leave } = setup();

  move(mouse, true);
  vi.advanceTimersByTime(1500);
  move(mouse, true);
  vi.advanceTimersByTime(1000);
  expect(switchState.value).toBe('shown');

  move(mouse, false);
  vi.advanceTimersByTime(3000);
  move(mouse, true);
  vi.advanceTimersByTime(6000);
  expect(switchState.value).toBe('shown');

  move(mouse, false);
  vi.advanceTimersByTime(1000);
  leave(mouse);
  vi.advanceTimersByTime(2900);
  expect(switchState.value).toBe('shown');
  vi.advanceTimersByTime(100);
  expect(switchState.value).toBe('hidden');
});

it('shows the switch for five seconds after the last tap', () => {
  const { switchState, move, leave, tap } = setup();
  const press = () => {
    move(touch, true);
    leave(touch);
    tap();
  };

  press();
  vi.advanceTimersByTime(4000);
  press();
  vi.advanceTimersByTime(4900);
  expect(switchState.value).toBe('shown');
  vi.advanceTimersByTime(100);
  expect(switchState.value).toBe('hidden');
});
