import { expect, userEvent, within } from 'storybook/test';
import { onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import AccessibilitySettings from './AccessibilitySettings.vue';

/**
 * Shared reader-preferences panel for text size, high contrast, link underlines and reduced motion across vusa.lt and Mano VU SA.
 * Mount inside Public/Base/AccessibilityMenu on the public site or the account appearance controls in admin.
 */
const meta = preview.meta({
  title: 'Shared/Controls/Accessibility settings',
  component: AccessibilitySettings,
  // Writes font-scale and contrast classes onto `<html>`, which Docs previews share.
  tags: ['!autodocs'],
  parameters: { controls: { disable: true } },
  decorators: [
    () => ({
      setup() {
        const preferences = useAccessibilityPreferences();
        preferences.reset();
        onBeforeUnmount(() => preferences.reset());
      },
      template:
        '<div class="max-w-sm border border-border bg-card text-foreground"><story /></div>',
    }),
  ],
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Padidinti teksto dydį' }));
    const resetButton = await canvas.findByRole('button', { name: 'Atstatyti' });
    await expect(resetButton).toBeVisible();
    await userEvent.click(resetButton);
    await expect(canvas.queryByRole('button', { name: 'Atstatyti' })).not.toBeInTheDocument();
  },
});

export const Modified = meta.story({
  decorators: [
    () => ({
      setup() {
        const preferences = useAccessibilityPreferences();
        preferences.fontScale.value = 'l';
        preferences.underlineLinks.value = true;
      },
      template: '<story />',
    }),
  ],
});
