import { useColorMode } from '@vueuse/core';
import { computed } from 'vue';

export type ColorScheme = 'light' | 'dark' | 'auto';

/**
 * The person's theme in this browser, under the key app.blade.php reads before first paint. Write through this:
 * `useDark` stores `auto` whenever the choice happens to match the device, which then follows the device's changes.
 */
export function useColorScheme() {
  const { store, state } = useColorMode({ modes: { light: '', dark: 'dark' } });

  const scheme = computed<ColorScheme>({
    get: () => (store.value === 'dark' || store.value === 'auto' ? store.value : 'light'),
    set: (next) => {
      store.value = next;
    },
  });
  const isDark = computed<boolean>({
    get: () => state.value === 'dark',
    set: (dark) => {
      store.value = dark ? 'dark' : 'light';
    },
  });

  return { scheme, isDark };
}
