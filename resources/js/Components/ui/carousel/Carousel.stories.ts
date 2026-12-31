import { expect, userEvent, waitFor, within } from 'storybook/test';
import { ref, watch } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '.';
import type { UnwrapRefCarouselApi } from './interface';

const ACTIVITIES = [
  { title: 'Atstovavimas', summary: 'Studentų balsas fakultetų ir universiteto tarybose' },
  { title: 'Bendruomenė', summary: 'Integracija, kuratoriai ir pirmakursių stovyklos' },
  { title: 'Renginiai', summary: 'Diskusijos, forumai ir tradicinės šventės' },
  { title: 'Konsultacijos', summary: 'Pagalba akademiniais ir socialiniais klausimais' },
  { title: 'Projektai', summary: 'Tarpfakultetinės iniciatyvos ir tyrimai' },
  { title: 'Mokymasis', summary: 'Mokymai ir žinių bazė naujiems atstovams' },
];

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
  decorators: [() => ({ template: '<div class="mx-auto max-w-xl px-14 py-16"><story /></div>' })],
  render: (args) => ({
    components: { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious },
    setup: () => ({ args, slides: ACTIVITIES.slice(0, 3) }),
    template: `
      <Carousel :key="args.orientation" :orientation="args.orientation" aria-label="VU SA veiklos">
        <CarouselContent :class="args.orientation === 'vertical' && 'h-52'">
          <CarouselItem v-for="slide in slides" :key="slide.title">
            <div class="flex h-48 flex-col items-center justify-center gap-1.5 border border-border bg-card p-6 text-center">
              <span class="text-lg font-semibold text-foreground">{{ slide.title }}</span>
              <span class="max-w-xs text-sm text-muted-foreground">{{ slide.summary }}</span>
            </div>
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

/** Responsive slide widths (`basis-1/2`, `sm:basis-1/3`) show several elements at once. */
export const MultiplePerView = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious },
    setup: () => ({ slides: ACTIVITIES }),
    template: `
      <Carousel :opts="{ align: 'start' }" aria-label="VU SA sritys">
        <CarouselContent class="-ml-3">
          <CarouselItem v-for="(slide, index) in slides" :key="slide.title" class="basis-1/2 pl-3 sm:basis-1/3">
            <div class="flex h-36 flex-col justify-between border border-border bg-card p-4">
              <span class="text-xs font-medium text-muted-foreground tabular-nums">0{{ index + 1 }}</span>
              <div>
                <p class="text-sm font-semibold text-foreground">{{ slide.title }}</p>
                <p class="mt-1 line-clamp-2 text-xs text-muted-foreground">{{ slide.summary }}</p>
              </div>
            </div>
          </CarouselItem>
        </CarouselContent>
        <CarouselPrevious />
        <CarouselNext />
      </Carousel>
    `,
  }),
});

/** Stacked slides with rotated top and bottom controls. */
export const Vertical = meta.story({
  args: { orientation: 'vertical' },
});

/** Looping carousel using `@init-api` to drive slide indicators and a position counter. */
export const LoopWithIndicators = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious },
    setup() {
      const api = ref<UnwrapRefCarouselApi>();
      const current = ref(0);
      const slides = ACTIVITIES.slice(0, 4);

      watch(api, (instance, _prev, onCleanup) => {
        if (!instance) return;
        const onSelect = () => {
          current.value = instance.selectedScrollSnap();
        };
        onSelect();
        instance.on('select', onSelect);
        onCleanup(() => instance.off('select', onSelect));
      });

      return { api, current, slides };
    },
    template: `
      <div class="space-y-4">
        <Carousel :opts="{ loop: true }" aria-label="Svarbiausios veiklos" @init-api="api = $event">
          <CarouselContent>
            <CarouselItem v-for="(slide, index) in slides" :key="slide.title">
              <div class="flex h-44 flex-col justify-between border border-border bg-card p-6">
                <span class="text-xs font-medium text-muted-foreground tabular-nums">{{ index + 1 }} / {{ slides.length }}</span>
                <div>
                  <p class="text-lg font-semibold text-foreground">{{ slide.title }}</p>
                  <p class="mt-1 text-sm text-muted-foreground">{{ slide.summary }}</p>
                </div>
              </div>
            </CarouselItem>
          </CarouselContent>
          <CarouselPrevious />
          <CarouselNext />
        </Carousel>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2" role="group" aria-label="Skaidrės">
            <button
              v-for="(slide, index) in slides"
              :key="slide.title"
              type="button"
              :class="[
                'h-2 transition-all',
                current === index ? 'w-7 bg-brand-fill' : 'w-2.5 bg-muted-foreground/30 hover:bg-muted-foreground/60',
              ]"
              :aria-label="\`Eiti į \${index + 1} skaidrę\`"
              :aria-current="current === index ? 'true' : undefined"
              @click="api?.scrollTo(index)"
            />
          </div>
          <span class="text-xs text-muted-foreground tabular-nums" data-slot="carousel-counter">
            {{ current + 1 }} / {{ slides.length }}
          </span>
        </div>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const next = canvasElement.querySelector<HTMLButtonElement>('[data-slot="carousel-next"]')!;
    const counter = canvasElement.querySelector('[data-slot="carousel-counter"]')!;

    await waitFor(() => expect(next).toBeEnabled());
    await expect(counter).toHaveTextContent('1 / 4');

    await userEvent.click(next);
    await waitFor(() => expect(counter).toHaveTextContent('2 / 4'));

    await userEvent.click(canvas.getByRole('button', { name: 'Eiti į 4 skaidrę' }));
    await waitFor(() => expect(counter).toHaveTextContent('4 / 4'));
  },
});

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
