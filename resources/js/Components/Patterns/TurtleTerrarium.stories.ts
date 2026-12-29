import { expect, fireEvent, type userEvent as UserEventApi, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { createStartFmProvider } from '@/Composables/useStartFm';

import TurtleMascot from './TurtleMascot.vue';
import TurtleTerrarium from './TurtleTerrarium.vue';

/**
 * The turtle of an `EmptyState` without an icon. It nibbles at a mouse close to its head, hides when its
 * shell is pressed, basks under the lamp and walks to the leaves (up to three) dropped by clicking beside it.
 * It is awake in the light theme and sleeps in the dark one until the lamp is lit. The lamp's switch beside
 * it shows faintly around the mouse, and fully once the mouse lingers close to it or after a tap. It hears
 * START FM through headphones, lying down with its eyes closed in the dark theme. The page loader's turtle is `Shared/Brand/Turtle loader`.
 */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Empty state turtle',
  component: TurtleTerrarium,
  subcomponents: { TurtleMascot },
  globals: { surface: 'admin' },
  args: { class: 'pt-16' },
  decorators: [
    () => ({
      template:
        '<div class="flex h-72 justify-center overflow-hidden"><div class="w-72 origin-top scale-200"><story /></div></div>',
    }),
  ],
});

export default meta;

/** The radio as if it played, without the live stream. */
const radioOn = () => ({
  setup() {
    createStartFmProvider().status.value = 'playing';
  },
  template: '<story />',
});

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

/** The switch only takes a click while someone is there. */
const lightLamp = async (
  canvasElement: HTMLElement,
  userEvent: ReturnType<typeof UserEventApi.setup>,
) => {
  const scene = slotIn(canvasElement, 'turtle-terrarium')!;
  await userEvent.hover(scene);
  await waitFor(() => expect(scene).not.toHaveAttribute('data-switch', 'hidden'));
  await userEvent.click(slotIn(canvasElement, 'turtle-switch')!);
};

export const Default = meta.story();

export const SwitchFadesIn = meta.story({
  play: async ({ canvasElement, userEvent }) => {
    const scene = slotIn(canvasElement, 'turtle-terrarium')!;
    await expect(scene).toHaveAttribute('data-switch', 'hidden');

    await userEvent.hover(scene);
    await waitFor(() => expect(scene).toHaveAttribute('data-switch', 'hint'));
    const box = slotIn(canvasElement, 'turtle-switch')!.getBoundingClientRect();
    await fireEvent.pointerMove(scene, {
      pointerType: 'mouse',
      clientX: box.left + box.width / 2,
      clientY: box.top + box.height / 2,
    });
    await waitFor(() => expect(scene).toHaveAttribute('data-switch', 'shown'), { timeout: 4000 });
    await expect(scene).toHaveAttribute('data-lamp', 'off');
  },
});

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

    await lightLamp(canvasElement, userEvent);
    await waitFor(() => expect(turtle).toHaveAttribute('data-mood', 'basking'));
  },
});

export const ListensToTheRadio = meta.story({ decorators: [radioOn] });

export const ListensUnderTheLamp = meta.story({
  decorators: [radioOn],
  play: async ({ canvasElement, userEvent }) => {
    await lightLamp(canvasElement, userEvent);
    await waitFor(() => expect(turtleIn(canvasElement)).toHaveAttribute('data-mood', 'basking'));
    await expect(slotIn(canvasElement, 'turtle-headphones')).toBeInTheDocument();
  },
});

export const ListensLyingDownInTheDark = meta.story({
  globals: { theme: 'dark' },
  decorators: [radioOn],
  play: async ({ canvasElement }) => {
    await waitFor(() => expect(turtleIn(canvasElement)).toHaveAttribute('data-mood', 'lounging'));
    await expect(slotIn(canvasElement, 'turtle-headphones')).toBeInTheDocument();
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
