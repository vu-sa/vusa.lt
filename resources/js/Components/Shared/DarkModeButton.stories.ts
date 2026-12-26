import { expect, userEvent, within } from 'storybook/test';
import { onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import { useColorScheme } from '@/Composables/useColorScheme';
import { applyThemeImmediately } from '@/Composables/useThemeColor';

import DarkModeButton from './DarkModeButton.vue';

/**
 * Compact ghost icon button that switches between light and dark themes across vusa.lt and Mano VU SA.
 * Use the account Appearance settings page when the user also needs the automatic system-theme choice.
 */
const meta = preview.meta({
  title: 'Shared/Controls/Dark mode button',
  component: DarkModeButton,
  argTypes: {
    size: { control: 'inline-radio', options: ['icon', 'icon-sm', 'sm', 'default'] },
  },
  args: {
    size: 'icon',
  },
  parameters: { controls: { include: ['size'] } },
  decorators: [
    () => ({
      setup() {
        const { scheme, isDark } = useColorScheme();
        const initialScheme = scheme.value;
        const initialDark = isDark.value;

        onBeforeUnmount(() => {
          scheme.value = initialScheme;
          applyThemeImmediately(initialDark);
        });
      },
      template: '<div class="bg-background p-6"><story /></div>',
    }),
  ],
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const button = canvas.getByRole('button', { name: /Tamsaus režimo perjungimas/ });
    const initialName = button.textContent;
    await userEvent.click(button);
    await expect(button.textContent).not.toBe(initialName);
    await userEvent.click(button);
    await expect(button.textContent).toBe(initialName);
  },
});

export const Sizes = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { DarkModeButton },
    template: `
      <div class="flex items-center gap-3">
        <DarkModeButton size="icon-sm" />
        <DarkModeButton size="icon" />
        <DarkModeButton size="sm" />
        <DarkModeButton size="default" />
      </div>
    `,
  }),
});
