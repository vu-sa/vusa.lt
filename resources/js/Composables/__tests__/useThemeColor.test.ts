import { afterEach, beforeEach, describe, expect, it } from 'vite-plus/test';

import { initThemeColor } from '../useThemeColor';

beforeEach(() => {
  document.documentElement.className = '';
  document.head.innerHTML = '<meta name="theme-color" content="#f5f3ef">';
});

afterEach(() => {
  document.head.innerHTML = '';
});

describe('initThemeColor', () => {
  it('keeps the browser chrome colour in sync with the app theme', async () => {
    initThemeColor();

    document.documentElement.classList.add('dark');
    await Promise.resolve();

    expect(document.querySelector('meta[name="theme-color"]')?.getAttribute('content')).toBe(
      '#090807',
    );

    document.documentElement.classList.remove('dark');
    await Promise.resolve();

    expect(document.querySelector('meta[name="theme-color"]')?.getAttribute('content')).toBe(
      '#f5f3ef',
    );
  });
});
