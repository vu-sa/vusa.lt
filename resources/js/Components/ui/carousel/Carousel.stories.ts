import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '.';

/**
 * Slides seen one after another, for photos and highlights that nobody has to see.
 * Use a list or a grid for anything a visitor needs to find.
 */
const meta = preview.type<{ args: { orientation: 'horizontal' | 'vertical' } }>().meta({
  title: 'Shared/Controls/Carousel',
  component: Carousel,
  subcomponents: { CarouselContent, CarouselItem, CarouselPrevious, CarouselNext },
  argTypes: { orientation: { control: 'inline-radio', options: ['horizontal', 'vertical'] } },
  args: { orientation: 'horizontal' },
  parameters: { controls: { include: ['orientation'] } },
  decorators: [() => ({ template: '<div class="mx-auto max-w-md px-14 py-16"><story /></div>' })],
  render: (args) => ({
    components: { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious },
    setup: () => ({ args, slides: ['Atstovavimas', 'Bendruomenė', 'Renginiai'] }),
    template: `
      <Carousel :key="args.orientation" :orientation="args.orientation" aria-label="VU SA veiklos">
        <CarouselContent :class="args.orientation === 'vertical' && 'h-52'">
          <CarouselItem v-for="slide in slides" :key="slide">
            <div class="flex h-48 items-center justify-center border border-border bg-card text-lg font-semibold">{{ slide }}</div>
          </CarouselItem>
        </CarouselContent>
        <CarouselPrevious />
        <CarouselNext />
      </Carousel>
    `,
  }),
});

export default meta;

export const Default = meta.story();

/** Arrows turn the slides while the carousel has focus. */
export const Keyboard = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const carousel = within(canvasElement).getByRole('region', { name: 'VU SA veiklos' });
    const previous = carousel.querySelector<HTMLButtonElement>('[data-slot="carousel-previous"]')!;
    const next = carousel.querySelector<HTMLButtonElement>('[data-slot="carousel-next"]')!;
    await waitFor(() => expect(next).toBeEnabled());
    await expect(previous).toBeDisabled();

    carousel.focus();
    await userEvent.keyboard('{ArrowRight}');
    await waitFor(() => expect(previous).toBeEnabled());
    await userEvent.keyboard('{ArrowRight}');
    await waitFor(() => expect(next).toBeDisabled());
  },
});
