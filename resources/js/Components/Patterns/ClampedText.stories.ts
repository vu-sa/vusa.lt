import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';

import ClampedText from './ClampedText.vue';

/** Longer plain text on a record page, cut to three lines until the reader asks for the rest. */
const meta = preview.meta({
  title: 'Admin UI/Record parts/Clamped text',
  component: ClampedText,
  globals: { surface: 'admin' },
  args: {
    text: 'Svarstomi pasirenkamųjų dalykų pakeitimai nuo kitų mokslo metų. '.repeat(12).trim(),
  },
  render: (args) => ({
    components: { ClampedText },
    setup: () => ({ args }),
    template: '<div class="max-w-md"><ClampedText v-bind="args" /></div>',
  }),
});

export default meta;

export const Long = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { expanded: false }));
    await expect(canvas.getByRole('button', { expanded: true })).toBeVisible();
  },
});

/** Nothing is cut, so there is no button. */
export const Short = meta.story({ tags: ['variant'], args: { text: 'Trumpas aprašymas.' } });
