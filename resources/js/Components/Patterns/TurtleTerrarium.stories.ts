import { expect, fireEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';

import TurtleMascot from './TurtleMascot.vue';
import TurtleTerrarium from './TurtleTerrarium.vue';

/**
 * The turtle of an `EmptyState` without an icon. It nibbles at a mouse close to its head, hides when its
 * shell is pressed, basks under the lamp and walks to the leaves (up to three) dropped by clicking beside it. In the
 * dark theme it sleeps until the lamp is lit. The page loader's turtle is `Shared/Brand/Turtle loader`.
 */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Empty state turtle',
  component: TurtleTerrarium,
  subcomponents: { TurtleMascot },
  globals: { surface: 'admin' },
  args: { hour: 12, class: 'pt-16' },
  argTypes: { hour: { control: { type: 'range', min: 0, max: 23 } } },
  parameters: { controls: { include: ['hour'] } },
  decorators: [
    () => ({
      template:
        '<div class="flex h-72 justify-center overflow-hidden"><div class="w-72 origin-top scale-200"><story /></div></div>',
    }),
  ],
});

export default meta;

const turtleIn = (canvasElement: HTMLElement) =>
  canvasElement.querySelector<SVGSVGElement>('svg.turtle')!;
const slotIn = (canvasElement: HTMLElement, slot: string) =>
  canvasElement.querySelector(`[data-slot="${slot}"]`);

const pointAt = (turtle: SVGSVGElement, x: number, y: number) => {
  const box = turtle.getBoundingClientRect();
  return fireEvent.pointerMove(window, {
    pointerType: 'mouse',
    clientX: box.left + (x / 64) * box.width,
    clientY: box.top + (y / 37) * box.height,
  });
};

export const Default = meta.story();

export const EarlyMorning = meta.story({ args: { hour: 7 } });

export const LateEvening = meta.story({ args: { hour: 23 } });

export const NibblesAtThePointer = meta.story({
  play: async ({ canvasElement }) => {
    const turtle = turtleIn(canvasElement);

    await pointAt(turtle, -30, 20);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'watching'), {
      timeout: 3000,
    });

    await pointAt(turtle, 0, 18);
    await waitFor(() => expect(turtle).toHaveAttribute('data-state', 'nibbling'), {
      timeout: 3000,
    });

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

export const LampWakesItInTheDark = meta.story({
  globals: { theme: 'dark' },
  play: async ({ canvasElement, userEvent }) => {
    const turtle = turtleIn(canvasElement);
    await waitFor(() => expect(turtle).toHaveAttribute('data-mood', 'asleep'));

    await userEvent.click(slotIn(canvasElement, 'turtle-lamp')!);
    await waitFor(() => expect(turtle).toHaveAttribute('data-mood', 'basking'));
  },
});

export const EatsDroppedLeaves = meta.story({
  play: async ({ canvasElement }) => {
    const turtle = turtleIn(canvasElement);
    const scene = slotIn(canvasElement, 'turtle-terrarium')!;
    const box = scene.getBoundingClientRect();
    const leaves = () => canvasElement.querySelectorAll('[data-slot="turtle-leaf"]');
    const dropAt = (share: number) =>
      fireEvent.click(scene, {
        clientX: box.left + box.width * share,
        clientY: box.top + box.height * 0.8,
      });

    await dropAt(0.2);
    await dropAt(0.9);
    await waitFor(() => expect(leaves()).toHaveLength(2));

    await waitFor(() => expect(turtle).toHaveAttribute('data-busy', 'eating'), { timeout: 8000 });
    await waitFor(() => expect(leaves()).toHaveLength(1), { timeout: 5000 });
  },
});
