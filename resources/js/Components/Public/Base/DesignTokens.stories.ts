import { expect, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import DesignTokens from '@/Components/Shared/DesignTokens.vue';

/**
 * Every colour, typeface and corner on vusa.lt, read from `resources/css`. Swatches paint with the
 * page's own variables, so switch Theme in the toolbar to see the dark values.
 */
const meta = preview.meta({
  title: 'Public/Foundations/Design tokens',
  component: DesignTokens,
  globals: { surface: 'public' },
  parameters: { controls: { disable: true } },
});

export default meta;

export const Colours = meta.story({
  args: { show: 'colours', surface: 'public' },
  play: async ({ canvasElement }) => {
    // A token the sheet cannot paint would leave a see-through swatch.
    await waitFor(() =>
      expect(canvasElement.querySelectorAll('[data-token]').length).toBeGreaterThan(30),
    );
    const unpainted = [...canvasElement.querySelectorAll<HTMLElement>('[data-token]')]
      .filter((swatch) => getComputedStyle(swatch).backgroundColor === 'rgba(0, 0, 0, 0)')
      .map((swatch) => swatch.dataset.token);
    await expect(unpainted).toEqual([]);
  },
});

export const TypeAndCorners = meta.story({ args: { show: 'type', surface: 'public' } });
