import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref } from 'vue';

import { useCollectionControls } from '@/Composables/useCollectionControls';

describe('useCollectionControls', () => {
  it('closes the mobile filters when the viewport widens', async () => {
    const scope = effectScope();
    const desktop = ref(false);
    const filtersOpen = ref(false);
    const loadFacets = vi.fn();
    const { sheetOpen, toggleFilters } = scope.run(() =>
      useCollectionControls(desktop, filtersOpen, loadFacets),
    )!;

    try {
      toggleFilters();
      await nextTick();
      expect(sheetOpen.value).toBe(true);
      expect(loadFacets).toHaveBeenCalledTimes(1);

      desktop.value = true;
      await nextTick();
      expect(sheetOpen.value).toBe(false);
      expect(filtersOpen.value).toBe(false);

      desktop.value = false;
      await nextTick();
      expect(sheetOpen.value).toBe(false);
      expect(loadFacets).toHaveBeenCalledTimes(1);
    } finally {
      scope.stop();
    }
  });
});
