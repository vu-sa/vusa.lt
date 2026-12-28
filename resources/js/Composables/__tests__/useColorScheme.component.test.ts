import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, expect, it } from 'vite-plus/test';
import { defineComponent, h, nextTick } from 'vue';

import { useColorScheme } from '../useColorScheme';

const KEY = 'vueuse-color-scheme';

beforeEach(() => localStorage.setItem(KEY, 'dark'));
afterEach(() => {
  localStorage.removeItem(KEY);
  document.documentElement.classList.remove('dark');
});

it('stores the theme as chosen, even when it matches the device', async () => {
  let theme!: ReturnType<typeof useColorScheme>;
  const wrapper = mount(
    defineComponent({
      setup: () => {
        theme = useColorScheme();
        return () => h('i');
      },
    }),
  );
  expect(theme.isDark.value).toBe(true);

  // The test device is light, which `useDark` would have stored as `auto`.
  theme.isDark.value = false;
  await nextTick();
  expect(localStorage.getItem(KEY)).toBe('light');
  expect(document.documentElement.classList.contains('dark')).toBe(false);

  theme.scheme.value = 'auto';
  await nextTick();
  expect(localStorage.getItem(KEY)).toBe('auto');
  wrapper.unmount();
});
