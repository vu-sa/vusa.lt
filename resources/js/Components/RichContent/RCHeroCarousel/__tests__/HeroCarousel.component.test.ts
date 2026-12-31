import { mount, type VueWrapper } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, nextTick } from 'vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import type { HeroCarousel } from '@/Types/contentParts';
import { publishedContentKey } from '@/Types/media';

import { ACTIVE_HOTSPOT_KEY, useActiveHotspot } from '../../Editor/Fullscreen/useActiveHotspot';
import { createContentItem } from '../../Types';
import HeroCarouselEditor from '../../Types/HeroCarouselEditor.vue';
import HeroCarouselDisplay from '../HeroCarouselDisplay.vue';

/**
 * Embla layout is stubbed because jsdom cannot measure slide geometry.
 */

function makeElement(
  jsonOverrides: Partial<HeroCarousel['json_content'][number]>[] = [],
  options: Partial<HeroCarousel['options']> = {},
): HeroCarousel {
  return {
    json_content: [
      {
        eyebrow: 'VU SA kviečia',
        title: 'Pirmasis',
        subtitle: 'Paantraštė',
        description: {
          type: 'doc',
          content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Aprašymas' }] }],
        },
        imageSrc: '/img-1.webp',
        imageAlt: 'Alt 1',
        align: 'start',
        buttons: [{ text: 'Tapk nariu', link: '/lt/narys', variant: 'default', color: 'red' }],
        ...jsonOverrides[0],
      },
      {
        title: 'Antrasis',
        description: { type: 'doc', content: [] },
        imageSrc: '/img-2.webp',
        imageAlt: 'Alt 2',
        ...jsonOverrides[1],
      },
    ],
    options: {
      autoplay: false,
      autoplayDelay: 8000,
      showArrows: true,
      showIndicators: true,
      scrim: 'medium',
      ...options,
    },
  };
}

const stubs = {
  Carousel: { template: '<div class="carousel-stub"><slot /></div>' },
  CarouselContent: { template: '<div><slot /></div>' },
  CarouselItem: { template: '<div class="carousel-item-stub"><slot /></div>' },
  SmartLink: { template: '<a :href="href"><slot /></a>' },
  teleport: true,
};

function findButtonByText(wrapper: VueWrapper, key: string) {
  const match = wrapper.findAll('button').find((b) => b.text().includes(key));
  if (!match) throw new Error(`No button found containing text "${key}"`);
  return match;
}

describe('HeroCarouselDisplay', () => {
  it('stops autoplay when reduced motion is enabled and resumes when disabled', async () => {
    vi.useFakeTimers();
    const preferences = useAccessibilityPreferences();
    preferences.reset();
    const api = { selectedScrollSnap: () => 0, on: vi.fn(), off: vi.fn(), scrollNext: vi.fn() };
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { autoplay: true }) },
      global: {
        stubs: {
          ...stubs,
          Carousel: defineComponent({
            emits: ['init-api'],
            mounted() {
              this.$emit('init-api', api);
            },
            template: '<div><slot /></div>',
          }),
        },
      },
    });

    try {
      await nextTick();
      await vi.advanceTimersByTimeAsync(8000);
      expect(api.scrollNext).toHaveBeenCalledOnce();

      preferences.reduceMotion.value = true;
      await nextTick();
      await vi.advanceTimersByTimeAsync(16000);
      expect(api.scrollNext).toHaveBeenCalledOnce();

      preferences.reduceMotion.value = false;
      await nextTick();
      await vi.advanceTimersByTimeAsync(8000);
      expect(api.scrollNext).toHaveBeenCalledTimes(2);
    } finally {
      wrapper.unmount();
      preferences.reset();
      vi.useRealTimers();
    }
  });

  it('renders slide eyebrow, title as h2, subtitle, description and buttons', async () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    expect(wrapper.findAll('h2')).toHaveLength(2);
    const h2 = wrapper.find('h2');
    expect(h2.text()).toBe('Pirmasis');
    expect(h2.classes()).toEqual(
      expect.arrayContaining([
        'u-display',
        'text-white',
        'text-3xl',
        '@xl/rc-block:text-5xl',
        '@min-[52rem]/rc-block:text-6xl',
      ]),
    );
    expect(wrapper.text()).toContain('VU SA kviečia');
    expect(wrapper.text()).toContain('Paantraštė');
    await vi.waitFor(() => expect(wrapper.text()).toContain('Aprašymas'));

    const link = wrapper.findAll('a').find((a) => a.text().includes('Tapk nariu'));
    expect(link?.attributes('href')).toBe('/lt/narys');
  });

  it.each([
    ['the saved HTML on a public page', true, 'Išsaugotas'],
    ['the unsaved text in the editor preview', false, 'Aprašymas'],
  ])('shows %s', async (_, published, expected) => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: {
        element: { ...makeElement(), rendered_texts: { '0.description': '<p>Išsaugotas</p>' } },
      },
      global: { stubs, provide: published ? { [publishedContentKey as symbol]: true } : {} },
    });

    await vi.waitFor(() => expect(wrapper.find('.rc-prose p').exists()).toBe(true));
    expect(wrapper.get('.rc-prose p').text()).toBe(expected);
  });

  it('steps a long title down in size, ignoring its markup', () => {
    const title =
      'susipažinkite: nauji (-os) <strong>STUDENTŲ (-ČIŲ) ATSTOVai (-ės)</strong> vu SENATE';
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ title }]) },
      global: { stubs },
    });

    const classes = wrapper.find('h2').classes();
    expect(classes).toEqual(
      expect.arrayContaining([
        'text-[1.75rem]',
        '@xl/rc-block:text-4xl',
        '@min-[52rem]/rc-block:text-5xl',
      ]),
    );
    expect(classes).not.toContain('@min-[52rem]/rc-block:text-6xl');
  });

  it('sets the description on a fixed-white rc-prose so it stays readable on the photo scrim in light mode', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    const description = wrapper.find('.rc-prose');
    expect(description.classes()).toContain('rc-prose-invert');
  });

  it('renders outline buttons with dark mode styling so they stay readable on the photo scrim in light mode', () => {
    const element = makeElement([
      {
        buttons: [{ text: 'Plačiau', link: '/lt/placiau', variant: 'outline' }],
      },
    ]);
    const wrapper = mount(HeroCarouselDisplay, { props: { element }, global: { stubs } });

    const button = wrapper.findAll('button').find((b) => b.text().includes('Plačiau'));
    expect(button?.classes()).toContain('border-white/25');
    expect(button?.classes()).toContain('text-white');
  });

  it('loads the active carousel image eagerly and leaves other slides lazy', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    const images = wrapper.findAll('img');
    expect(images[0]!.attributes('loading')).toBe('eager');
    expect(images[0]!.attributes('fetchpriority')).toBe('high');
    expect(images[1]!.attributes('loading')).toBe('lazy');
    expect(images[1]!.attributes('fetchpriority')).toBeUndefined();
  });

  it('marks non-active slides inert and applies per-slide text alignment classes', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ align: 'center' as const }]) },
      global: { stubs },
    });

    const items = wrapper.findAll('.carousel-item-stub');
    expect(items[0]!.attributes('inert')).toBeUndefined();
    expect(items[1]!.attributes('inert')).toBeDefined();

    const textBlocks = items.map((item) => item.find('.relative.z-10'));
    expect(textBlocks[0]!.classes()).toContain('items-center');
    expect(textBlocks[0]!.classes()).toContain('justify-center');
    expect(textBlocks[1]!.classes()).toContain('items-start');
  });

  it('centers the button row too when the slide is center-aligned', () => {
    const centered = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ align: 'center' as const }]) },
      global: { stubs },
    });
    const centeredButtonRow = centered.findAll('.carousel-item-stub')[0]!.find('.mt-7');
    expect(centeredButtonRow.classes()).toContain('items-center');
    expect(centeredButtonRow.classes()).toContain('@xl/rc-block:justify-center');

    const start = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });
    const startButtonRow = start.findAll('.carousel-item-stub')[0]!.find('.mt-7');
    expect(startButtonRow.classes()).toContain('items-start');
    expect(startButtonRow.classes()).not.toContain('@xl/rc-block:justify-center');
  });

  it('centers the narrower subtitle and description boxes too, not just the button row', () => {
    const centered = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ align: 'center' as const }]) },
      global: { stubs },
    });
    const slide = centered.findAll('.carousel-item-stub')[0]!;
    expect(slide.find('.mt-5').classes()).toContain('mx-auto');
    expect(slide.find('.mt-3').classes()).toContain('mx-auto');

    const start = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });
    const startSlide = start.findAll('.carousel-item-stub')[0]!;
    expect(startSlide.find('.mt-5').classes()).not.toContain('mx-auto');
    expect(startSlide.find('.mt-3').classes()).not.toContain('mx-auto');
  });

  it('adds a radial vignette behind center-aligned text only, on top of the edge-anchored scrims', () => {
    const centered = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ align: 'center' as const }]) },
      global: { stubs },
    });
    const centeredSlide = centered.findAll('.carousel-item-stub')[0]!;
    expect(centeredSlide.find('.bg-radial').exists()).toBe(true);

    const start = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });
    const startSlide = start.findAll('.carousel-item-stub')[0]!;
    expect(startSlide.find('.bg-radial').exists()).toBe(false);
  });

  it('applies the scrim strength option to the photo, not an extra overlay', () => {
    const light = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { scrim: 'light' }) },
      global: { stubs },
    });
    expect(light.find('img').classes()).toContain('opacity-100');

    const strong = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { scrim: 'strong' }) },
      global: { stubs },
    });
    expect(strong.find('img').classes()).toContain('opacity-65');

    const dark = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { scrim: 'dark' }) },
      global: { stubs },
    });
    expect(dark.find('img').classes()).toContain('opacity-55');
  });

  it('lets a slide override the carousel-wide scrim strength', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement([{ scrim: 'dark' }], { scrim: 'light' }) },
      global: { stubs },
    });
    expect(wrapper.find('img').classes()).toContain('opacity-55');
  });

  it('renders one labelled dot per slide with aria-current on the active one', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    // $t is mocked to return the key verbatim (tests/setup.ts).
    const dots = wrapper.findAll('button[aria-label="accessibility.carousel_go_to_slide"]');
    expect(dots).toHaveLength(2);
    expect(dots[0]!.attributes('aria-current')).toBe('true');
    expect(dots[1]!.attributes('aria-current')).toBeUndefined();
  });

  it('runs the band to the viewport edges with no inset panel', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    // Without `rc-viewport` a hero inside a narrower canvas is clamped to its measure.
    expect(wrapper.find('section').classes()).toContain('rc-viewport');
    expect(wrapper.find('.rounded-2xl').exists()).toBe(false);
  });

  it('puts dots and arrows in one bottom bar aligned to the content measure', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    const bar = wrapper.find('.absolute.inset-x-0.bottom-0 .max-w-7xl');
    expect(bar.exists()).toBe(true);
    expect(bar.findAll('button[aria-label="accessibility.carousel_go_to_slide"]')).toHaveLength(2);
    expect(bar.findAll('button[aria-label="accessibility.carousel_previous_slide"]')).toHaveLength(
      0,
    );
    // The arrows label themselves through a visually-hidden span rather than aria-label.
    expect(bar.text()).toContain('accessibility.carousel_previous_slide');
    expect(bar.text()).toContain('accessibility.carousel_next_slide');
  });

  it('applies the default md panel height and honors the height option', () => {
    const defaultHeight = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });
    expect(defaultHeight.find('.carousel-item-stub div').classes()).toContain('min-h-[34rem]');

    const small = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { height: 'sm' }) },
      global: { stubs },
    });
    expect(small.find('.carousel-item-stub div').classes()).toContain('min-h-[28rem]');

    const large = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { height: 'lg' }) },
      global: { stubs },
    });
    expect(large.find('.carousel-item-stub div').classes()).toContain('min-h-[40rem]');
  });

  it('uses a smaller bottom offset for bottom-aligned copy in the small height preset', () => {
    const small = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { height: 'sm' }) },
      global: { stubs },
    });
    const medium = mount(HeroCarouselDisplay, {
      props: { element: makeElement([], { height: 'md' }) },
      global: { stubs },
    });

    // jsdom cannot lay out Tailwind utilities, so assert the responsive padding wiring.
    expect(small.find('.carousel-item-stub .relative.z-10').classes()).toEqual(
      expect.arrayContaining(['pb-16', '@xl/rc-block:pb-20']),
    );
    expect(medium.find('.carousel-item-stub .relative.z-10').classes()).toEqual(
      expect.arrayContaining(['pb-20', '@xl/rc-block:pb-24']),
    );
  });

  it('renders a static hero without carousel stub when there is only one slide', () => {
    const element = makeElement();
    element.json_content = [element.json_content[0]!];
    const wrapper = mount(HeroCarouselDisplay, { props: { element }, global: { stubs } });

    expect(wrapper.find('.carousel-stub').exists()).toBe(false);
    expect(wrapper.find('h2').text()).toBe('Pirmasis');
    expect(wrapper.text()).not.toContain('accessibility.carousel_previous_slide');
    expect(wrapper.text()).not.toContain('accessibility.carousel_next_slide');
    expect(wrapper.findAll('button[aria-label="accessibility.carousel_go_to_slide"]')).toHaveLength(
      0,
    );
  });

  it('renders carousel stub and controls when there are multiple slides', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement() },
      global: { stubs },
    });

    expect(wrapper.find('.carousel-stub').exists()).toBe(true);
    expect(wrapper.findAll('.carousel-item-stub')).toHaveLength(2);
    expect(wrapper.findAll('button[aria-label="accessibility.carousel_go_to_slide"]')).toHaveLength(
      2,
    );
  });

  it('renders an empty state with add slide button when editable and 0 slides', async () => {
    const element = makeElement();
    element.json_content = [];
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element, editable: true },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('rich-content.no_slides');
    const addBtn = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.add_slide'));
    expect(addBtn).toBeDefined();

    await addBtn!.trigger('click');
    const emitted = wrapper.emitted('update:element')?.at(-1)?.[0] as HeroCarousel;
    expect(emitted.json_content).toHaveLength(1);
  });

  it('allows removing a slide when editable and more than 1 slide', async () => {
    const hotspots = useActiveHotspot();
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement(), editable: true },
      global: {
        stubs: { ...stubs, TiptapEditor: true },
        provide: { [ACTIVE_HOTSPOT_KEY]: hotspots },
      },
    });

    const removeBtn = wrapper.find('button[aria-label="rich-content.remove_slide"]');
    expect(removeBtn.exists()).toBe(true);

    await removeBtn.trigger('click');
    const emitted = wrapper.emitted('update:element')?.at(-1)?.[0] as HeroCarousel;
    expect(emitted.json_content).toHaveLength(1);
    expect(emitted.json_content[0]!.title).toBe('Antrasis');
  });

  it('reads FormData-mangled "0" strings as off (legacy rows saved via forceFormData)', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: {
        element: makeElement([], {
          showArrows: '0' as unknown as boolean,
          showIndicators: '0' as unknown as boolean,
        }),
      },
      global: { stubs },
    });

    // Plain truthiness would see "0" as truthy and wrongly render both.
    expect(wrapper.text()).not.toContain('accessibility.carousel_previous_slide');
    expect(wrapper.text()).not.toContain('accessibility.carousel_next_slide');
    expect(wrapper.findAll('button[aria-label="accessibility.carousel_go_to_slide"]')).toHaveLength(
      0,
    );
  });

  it('renders an empty deck without throwing', () => {
    const element = makeElement();
    element.json_content = [];
    const wrapper = mount(HeroCarouselDisplay, { props: { element }, global: { stubs } });
    expect(wrapper.exists()).toBe(true);
  });

  it('anchors the section for ToC scroll targets', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: { element: makeElement(), anchorId: 42 },
      global: { stubs },
    });
    expect(wrapper.find('#rc-42').exists()).toBe(true);
  });

  it('honors showArrows: false and showIndicators: false even when editable is true', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: {
        element: makeElement([], { showArrows: false, showIndicators: false }),
        editable: true,
      },
      global: {
        stubs: { ...stubs, TiptapEditor: true },
        provide: { [ACTIVE_HOTSPOT_KEY]: useActiveHotspot() },
      },
    });

    expect(wrapper.text()).not.toContain('accessibility.carousel_previous_slide');
    expect(wrapper.text()).not.toContain('accessibility.carousel_next_slide');
    expect(wrapper.findAll('button[aria-label="accessibility.carousel_go_to_slide"]')).toHaveLength(
      0,
    );
  });

  it('renders empty image placeholder button when editable and slide has no image', () => {
    const wrapper = mount(HeroCarouselDisplay, {
      props: {
        element: makeElement([{ imageSrc: '' }]),
        editable: true,
      },
      global: {
        stubs: { ...stubs, TiptapEditor: true },
        provide: { [ACTIVE_HOTSPOT_KEY]: useActiveHotspot() },
      },
    });

    expect(wrapper.text()).toContain('rich-content.slide_image');
    expect(wrapper.text()).toContain('rich-content.select_image');
  });
});

describe('HeroCarouselEditor', () => {
  it('adds a slide via v-model', async () => {
    const item = createContentItem('hero-carousel');
    const wrapper = mount(HeroCarouselEditor, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs: { TiptapEditor: true } },
    });

    await findButtonByText(wrapper, 'add_first_slide').trigger('click');
    const emitted = wrapper
      .emitted('update:modelValue')
      ?.at(-1)?.[0] as HeroCarousel['json_content'];
    expect(emitted).toHaveLength(1);
    expect(emitted[0]).toMatchObject({ title: '', align: 'start', buttons: [] });
  });

  it('shows switches checked/unchecked from FormData-mangled "1"/"0" strings (legacy rows)', async () => {
    // The editor mutates the options object in place (defineModel only emits on
    // whole-value replacement), so assert against the same reference it holds.
    const options: HeroCarousel['options'] = {
      autoplay: '1',
      autoplayDelay: '8000',
      showArrows: '1',
      showIndicators: '0',
      scrim: 'medium',
    } as unknown as HeroCarousel['options'];

    const wrapper = mount(HeroCarouselEditor, {
      props: { modelValue: [], options },
      global: { stubs: { TiptapEditor: true } },
    });

    const switches = wrapper.findAll('[role="switch"]');
    expect(switches).toHaveLength(3);
    expect(switches[0]!.attributes('aria-checked')).toBe('true');
    expect(switches[1]!.attributes('aria-checked')).toBe('true');
    expect(switches[2]!.attributes('aria-checked')).toBe('false');

    // Toggling must write a real boolean back into the options object.
    await switches[2]!.trigger('click');
    expect(options.showIndicators).toBe(true);
  });

  it('adds a button to an existing slide via v-model', async () => {
    const wrapper = mount(HeroCarouselEditor, {
      props: {
        modelValue: [
          {
            eyebrow: '',
            title: 'T',
            subtitle: '',
            description: { type: 'doc', content: [] },
            imageSrc: '/x.webp',
            imageAlt: '',
            align: 'start',
            buttons: [],
          },
        ],
        options: {
          autoplay: true,
          autoplayDelay: 8000,
          showArrows: true,
          showIndicators: true,
          scrim: 'medium',
        },
      },
      global: { stubs: { TiptapEditor: true } },
    });

    await findButtonByText(wrapper, 'add_first_button').trigger('click');
    const emitted = wrapper
      .emitted('update:modelValue')
      ?.at(-1)?.[0] as HeroCarousel['json_content'];
    expect(emitted[0]!.buttons).toHaveLength(1);
    expect(emitted[0]!.buttons![0]).toMatchObject({ variant: 'default' });
    expect(emitted[0]!.buttons![0]).not.toHaveProperty('color');
  });

  it('emits update:options on switch toggle via patchOption', async () => {
    const wrapper = mount(HeroCarouselEditor, {
      props: {
        modelValue: [],
        options: {
          autoplay: true,
          autoplayDelay: 8000,
          showArrows: true,
          showIndicators: true,
          scrim: 'medium',
        },
      },
      global: { stubs: { TiptapEditor: true } },
    });

    const switches = wrapper.findAll('[role="switch"]');
    // switches: [autoplay, showArrows, showIndicators]
    await switches[1]!.trigger('click');
    const emitted = wrapper.emitted('update:options');
    expect(emitted).toBeTruthy();
    const lastOptions = emitted!.at(-1)![0] as HeroCarousel['options'];
    expect(lastOptions.showArrows).toBe(false);
  });

  it('renders a select_image button even when slide already has an image', () => {
    const wrapper = mount(HeroCarouselEditor, {
      props: {
        modelValue: [
          {
            eyebrow: '',
            title: 'T',
            subtitle: '',
            description: { type: 'doc', content: [] },
            imageSrc: '/existing.webp',
            imageAlt: '',
            align: 'start',
            buttons: [],
          },
        ],
        options: {
          autoplay: true,
          autoplayDelay: 8000,
          showArrows: true,
          showIndicators: true,
          scrim: 'medium',
        },
      },
      global: { stubs: { TiptapEditor: true } },
    });

    // Image selector button is present alongside focal point and delete buttons
    expect(wrapper.text()).toContain('rich-content.select_image');
    expect(wrapper.text()).toContain('rich-content.set_focal_point');
    expect(wrapper.text()).toContain('rich-content.delete_image');
  });
});
