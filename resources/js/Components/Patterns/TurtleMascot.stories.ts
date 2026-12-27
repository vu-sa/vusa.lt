import { expect, fireEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';

import TurtleMascot from './TurtleMascot.vue';

/**
 * The turtle of an `EmptyState` without an icon. Bring the mouse close to its head and it nibbles;
 * press the shell and it hides for a moment. The page loader's walking turtle is `Shared/Brand/Turtle loader`.
 */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Empty state turtle',
  component: TurtleMascot,
  globals: { surface: 'admin' },
  args: { class: 'h-40' },
  decorators: [() => ({ template: '<div class="flex justify-center p-16"><story /></div>' })],
});

export default meta;

const turtleIn = (canvasElement: HTMLElement) => canvasElement.querySelector<SVGSVGElement>('svg.turtle')!;

const pointAt = (turtle: SVGSVGElement, x: number, y: number) => {
  const box = turtle.getBoundingClientRect();
  return fireEvent.pointerMove(window, {
    pointerType: 'mouse',
    clientX: box.left + x / 64 * box.width,
    clientY: box.top + y / 37 * box.height,
  });
};

export const Default = meta.story();

export const NibblesAtThePointer = meta.story({
  play: async ({ canvasElement }) => {
    const turtle = turtleIn(canvasElement);

    await pointAt(turtle, -30, 20);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'watching'), { timeout: 3000 });

    await pointAt(turtle, 0, 18);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'nibbling'), { timeout: 3000 });

    await pointAt(turtle, 40, 15);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'idle'), { timeout: 3000 });
  },
});

export const HidesInItsShell = meta.story({
  play: async ({ canvasElement, userEvent }) => {
    const turtle = turtleIn(canvasElement);

    await userEvent.click(turtle.querySelector('[data-slot="turtle-shell"] .shell')!);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'hidden'));
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'idle'), { timeout: 4000 });
  },
});
