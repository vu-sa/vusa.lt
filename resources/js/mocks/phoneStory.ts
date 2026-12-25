/**
 * Spread into a story that shows a phone layout. The viewport narrows the canvas; Docs pages ignore it,
 * so there the story gets its own iframe, which `.storybook/preview.ts` makes phone-wide.
 */
export const phoneStory = {
  globals: { viewport: { value: 'phone', isRotated: false } },
  parameters: { docs: { story: { inline: false, height: '640px' } } },
};
