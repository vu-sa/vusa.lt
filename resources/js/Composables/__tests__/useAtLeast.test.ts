import { useMediaQuery } from '@vueuse/core';
import { describe, expect, it, vi } from 'vite-plus/test';
import { computed, ref } from 'vue';

import { useAtLeast, useBelow } from '@/Composables/useAtLeast';
import { useIsMobile } from '@/Composables/useIsMobile';

vi.mock('@vueuse/core', () => ({ useMediaQuery: vi.fn() }));

describe('viewport width helpers', () => {
  it.each([
    ['sm', '40rem'],
    ['md', '48rem'],
    ['lg', '64rem'],
    ['xl', '80rem'],
  ] as const)('uses the Tailwind %s boundary', (breakpoint, width) => {
    const matches = ref(false);
    vi.mocked(useMediaQuery).mockReturnValue(computed(() => matches.value));
    const wide = useAtLeast(breakpoint);
    expect(useMediaQuery).toHaveBeenLastCalledWith(`(min-width: ${width})`);
    const narrow = useBelow(breakpoint);
    expect(useMediaQuery).toHaveBeenLastCalledWith(`(width < ${width})`);
    expect(wide.value).toBe(false);
    expect(narrow.value).toBe(false);

    matches.value = true;
    expect(wide.value).toBe(true);
    expect(narrow.value).toBe(true);
  });

  it('uses a below-md query for mobile', () => {
    vi.mocked(useMediaQuery).mockReturnValue(computed(() => false));

    expect(useIsMobile().value).toBe(false);
    expect(useMediaQuery).toHaveBeenLastCalledWith('(width < 48rem)');
  });
});
