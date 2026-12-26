import { afterEach, describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';

import { isReducedMotionActive } from '@/Composables/useAccessibilityPreferences';
import { usePaneGlide } from '@/Composables/usePaneGlide';

vi.mock('@/Composables/useAccessibilityPreferences', () => ({ isReducedMotionActive: vi.fn(() => false) }));

function pane(top: number, height: number) {
  const element = document.createElement('nav');
  const size = { top, height };
  Object.defineProperty(element, 'offsetTop', { get: () => size.top });
  Object.defineProperty(element, 'offsetHeight', { get: () => size.height });
  const animate = vi.fn(() => ({ cancel: vi.fn() }));
  Object.assign(element, { animate });

  return { element, size, animate };
}

describe('usePaneGlide', () => {
  afterEach(() => vi.mocked(isReducedMotionActive).mockReturnValue(false));

  it('moves an open pane from its old place and height to the new ones', () => {
    const { element, size, animate } = pane(10, 100);
    const { remember, glideTo } = usePaneGlide(ref(element));

    remember();
    size.height = 160;
    glideTo(40);

    expect(animate).toHaveBeenCalledWith([
      expect.objectContaining({ top: '10px', height: '100px' }),
      expect.objectContaining({ top: '40px', height: '160px' }),
    ], expect.anything());
  });

  it('leaves a pane that has only just opened to its own entrance', () => {
    const { element, animate } = pane(10, 100);
    const target = ref<HTMLElement | null>(null);
    const { remember, glideTo } = usePaneGlide(target);

    remember();
    target.value = element;
    glideTo(40);

    expect(animate).not.toHaveBeenCalled();
  });

  it('does not move under reduced motion', () => {
    vi.mocked(isReducedMotionActive).mockReturnValue(true);
    const { element, animate } = pane(10, 100);
    const { remember, glideTo } = usePaneGlide(ref(element));

    remember();
    glideTo(40);

    expect(animate).not.toHaveBeenCalled();
  });
});
