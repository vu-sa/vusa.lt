import { mount, type VueWrapper } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { reactive } from 'vue';

import CardStackDisplay from '../RCCardStack/CardStackDisplay.vue';
import CarouselSlideDeckDisplay from '../RCCarouselSlideDeck/CarouselSlideDeckDisplay.vue';
import PhotoGalleryGridDisplay from '../RCPhotoGalleryGrid/PhotoGalleryGridDisplay.vue';
import { createContentItem } from '../Types';
import CardStackEditor from '../Types/CardStackEditor.vue';
import CarouselSlideDeckEditor from '../Types/CarouselSlideDeckEditor.vue';
import ImageGridDisplay from '../Types/ImageGridDisplay.vue';
import PhotoGalleryGridEditor from '../Types/PhotoGalleryGridEditor.vue';

/**
 * Regression coverage for the three content types that shipped broken:
 * their editors bound v-model to refs that were never declared, and
 * CardStackDisplay read a nested `.cards` property that doesn't exist
 * on the array-shaped json_content.
 */

/** $t is mocked to return the key verbatim (see tests/setup.ts), so buttons render their i18n key as text. */
function findButtonByText(wrapper: VueWrapper, key: string) {
  const match = wrapper.findAll('button').find((b) => b.text().includes(key));
  if (!match) throw new Error(`No button found containing text "${key}"`);
  return match;
}

describe('card-stack', () => {
  it('seeds 1 card by default and adds a card via v-model when empty', async () => {
    const item = createContentItem('card-stack');
    expect(item.json_content).toHaveLength(1);

    const wrapper = mount(CardStackEditor, {
      props: { modelValue: [], options: item.options },
    });

    await findButtonByText(wrapper, 'add_first_card').trigger('click');
    expect((wrapper.emitted('update:modelValue')?.at(-1)?.[0] as unknown[]).length).toBe(1);
  });

  it('display renders populated cards and cycles the active index', async () => {
    const element = {
      type: 'card-stack',
      json_content: [
        { icon: 'users', title: 'A', description: 'a' },
        { icon: 'star', title: 'B', description: 'b' },
      ],
      options: { autoplay: false, autoplayDelay: 5000, hintText: '' },
    };
    const wrapper = mount(CardStackDisplay, { props: { element } });
    expect(wrapper.findAll('h3')).toHaveLength(2);
    const indicators = wrapper.findAll('button');
    expect(indicators[0]!.classes()).toContain('bg-brand-fill');
    await indicators[1]!.trigger('click');
    expect(indicators[0]!.classes()).not.toContain('bg-brand-fill');
    expect(indicators[1]!.classes()).toContain('bg-brand-fill');
  });

  it('renders an icon badge above the title when a card has one, and centers the text when it does not', () => {
    const element = {
      type: 'card-stack',
      json_content: [
        { icon: 'book-open', title: 'With icon', description: 'a' },
        { title: 'Without icon', description: 'b' },
      ],
      options: { autoplay: false, autoplayDelay: 5000, hintText: '' },
    };
    const wrapper = mount(CardStackDisplay, { props: { element } });
    const cards = wrapper.findAll('.absolute.inset-0');

    // Card with an icon: a badge renders, and the text group isn't given the
    // vertical-centering classes (it flows naturally below the badge).
    expect(cards[0]!.find('svg').exists()).toBe(true);
    expect(cards[0]!.find('h3').element.parentElement?.className).not.toContain('justify-center');

    // Card with no icon: no badge, and the text group centers vertically instead of
    // sitting bunched at the top of the card.
    expect(cards[1]!.find('svg').exists()).toBe(false);
    expect(cards[1]!.find('h3').element.parentElement?.className).toContain('justify-center');
  });
});

describe('carousel-slide-deck', () => {
  it('seeds 1 slide by default and adds a slide via v-model when empty', async () => {
    const item = createContentItem('carousel-slide-deck');
    expect(item.json_content).toHaveLength(1);

    const wrapper = mount(CarouselSlideDeckEditor, {
      props: { modelValue: [], options: item.options },
      global: { stubs: { TiptapEditor: true } },
    });

    await findButtonByText(wrapper, 'add_first_slide').trigger('click');
    expect((wrapper.emitted('update:modelValue')?.at(-1)?.[0] as unknown[]).length).toBe(1);
  });

  it('editor renders pre-existing slides that omit the optional decorations field (seeded data)', () => {
    // RichContentDemoPagesSeeder stores carousel slides without a `decorations` key
    // (the field is optional on the type). The decorations DynamicListInput must
    // tolerate that undefined value rather than throwing on `items.length`.
    const wrapper = mount(CarouselSlideDeckEditor, {
      props: {
        modelValue: [
          {
            icon: 'users',
            badge: 'Badge',
            title: 'Title',
            description: '',
            imageSrc: '/images/x.webp',
            imageAlt: '',
            imageLeft: true,
            // deliberately no `decorations`
          },
        ],
        options: {
          autoplay: false,
          autoplayDelay: 8000,
          showNavigation: true,
          showThumbnails: true,
        },
      },
      global: { stubs: { TiptapEditor: true } },
    });

    // Mounting itself is the regression — previously the decorations
    // DynamicListInput threw on `items.length` when `decorations` was absent.
    // The empty-state copy confirms that sub-list rendered safely.
    expect(wrapper.text()).toContain('no_decorations');
  });

  it('renders the slide description from Tiptap JSON', () => {
    const element = {
      type: 'carousel-slide-deck',
      json_content: [
        {
          icon: 'info',
          badge: 'Badge',
          title: 'Title',
          description: {
            type: 'doc',
            content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Hi' }] }],
          },
          imageSrc: '/images/x.webp',
          imageAlt: '',
          imageLeft: false,
          decorations: [],
        },
      ],
      options: { autoplay: false, autoplayDelay: 8000, showNavigation: true, showThumbnails: true },
    };
    const wrapper = mount(CarouselSlideDeckDisplay, {
      props: { element },
      global: {
        stubs: {
          Carousel: { template: '<div><slot /></div>' },
          CarouselContent: { template: '<div><slot /></div>' },
          CarouselItem: { template: '<div><slot /></div>' },
          CarouselNext: true,
          CarouselPrevious: true,
        },
      },
    });
    expect(wrapper.text()).toContain('Hi');
  });

  it('display reads FormData-mangled "0" strings as off (legacy rows saved via forceFormData)', () => {
    // Plain truthiness would see showNavigation: "0" as truthy and render arrows.
    const element = {
      type: 'carousel-slide-deck',
      json_content: [
        {
          icon: 'info',
          badge: 'B',
          title: 'T',
          description: '',
          imageSrc: '/x.webp',
          imageAlt: '',
          imageLeft: false,
        },
      ],
      options: { autoplay: '0', autoplayDelay: '8000', showNavigation: '0', showThumbnails: '0' },
    };
    // Slot-rendering stubs so the slide itself (its image) still renders; arrows
    // stay stubbed so their presence/absence is directly assertable.
    const wrapper = mount(CarouselSlideDeckDisplay, {
      props: { element },
      global: {
        stubs: {
          Carousel: { template: '<div><slot /></div>' },
          CarouselContent: { template: '<div><slot /></div>' },
          CarouselItem: { template: '<div><slot /></div>' },
          CarouselNext: true,
          CarouselPrevious: true,
        },
      },
    });

    expect(wrapper.find('carousel-previous-stub').exists()).toBe(false);
    expect(wrapper.find('carousel-next-stub').exists()).toBe(false);
    // Only the slide's own image renders — the thumbnail strip stays hidden.
    expect(wrapper.findAll('img')).toHaveLength(1);
  });
});

describe('photo-gallery', () => {
  it('exposes gallery layout options as labelled pressed controls', async () => {
    const item = reactive(createContentItem('photo-gallery'));
    const wrapper = mount(PhotoGalleryGridEditor, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs: { TiptapImageButton: true } },
    });

    const columns = wrapper.find('[aria-label="rich-content.columns"]');
    const twoColumns = columns.findAll('button').find((button) => button.text() === '2')!;
    await twoColumns.trigger('click');

    expect(twoColumns.attributes('aria-pressed')).toBe('true');
    expect((item.options as { columns: string }).columns).toBe('2');
    expect(wrapper.find('label[for]').text()).toContain('rich-content.enable_lightbox');
  });

  it('editor adds an image via v-model', async () => {
    // photo-gallery now shares RCImageTileGrid with image-grid: adding a tile goes
    // through the TiptapImageButton picker (stubbed here to emit immediately) instead
    // of DynamicListInput's old "append a blank row" button.
    const stubs = {
      TiptapImageButton: {
        emits: ['submit:object'],
        template:
          "<button class=\"image-btn-stub\" @click=\"$emit('submit:object', { src: '/new.jpg', alt: 'New alt', title: '' })\"><slot /></button>",
      },
    };
    const item = createContentItem('photo-gallery');
    expect(item.json_content).toHaveLength(1);

    const wrapper = mount(PhotoGalleryGridEditor, {
      props: { modelValue: [], options: item.options },
      global: { stubs },
    });

    await findButtonByText(wrapper, 'add_first_image').trigger('click');
    expect((wrapper.emitted('update:modelValue')?.at(-1)?.[0] as unknown[]).length).toBe(1);
  });

  it('display distributes images round-robin and opens the lightbox at the clicked index', async () => {
    const element = {
      type: 'photo-gallery',
      json_content: Array.from({ length: 6 }, (_, i) => ({
        src: `/img-${i}.webp`,
        alt: `img ${i}`,
        heightClass: 'h-52',
        decorations: [],
      })),
      options: { columns: '3' as const, gap: 'medium' as const, showLightbox: true },
    };
    const wrapper = mount(PhotoGalleryGridDisplay, {
      props: { element },
      global: {
        stubs: {
          VueEasyLightbox: {
            props: ['index', 'visible'],
            template: '<div data-testid="lightbox" :data-index="index" :data-visible="visible" />',
          },
        },
      },
    });

    // Round-robin distribution over 3 columns puts images in DOM order
    // [0, 3, 1, 4, 2, 5] (column-major). The 4th tile in the DOM is therefore
    // original image #4 — clicking it must open the lightbox at index 4, not
    // at the column-length-sum the buggy version computed.
    const tiles = wrapper.findAll('.group.cursor-pointer');
    expect(tiles).toHaveLength(6);
    await tiles[3]!.trigger('click');
    expect(wrapper.find('[data-testid="lightbox"]').attributes('data-index')).toBe('4');
  });

  it('updates a gallery image from its full-screen hotspot', async () => {
    const wrapper = mount(PhotoGalleryGridDisplay, {
      props: {
        element: {
          type: 'photo-gallery',
          json_content: [{ src: '/old.webp', alt: 'Old', heightClass: 'h-52', decorations: [] }],
          options: { columns: '2', gap: 'medium', showLightbox: true },
        },
        editable: true,
        blockKey: 'gallery-1',
      },
      global: {
        stubs: {
          RCImageHotspot: {
            emits: ['update:image'],
            template:
              "<button class=\"gallery-hotspot\" @click=\"$emit('update:image', { src: '/new.webp', alt: 'New', title: '' })\" />",
          },
          VueEasyLightbox: true,
        },
      },
    });

    await wrapper.find('.gallery-hotspot').trigger('click');
    const updated = wrapper.emitted('update:element')?.at(-1)?.[0] as {
      json_content: { src: string; alt: string }[];
    };
    expect(updated.json_content[0]).toMatchObject({ src: '/new.webp', alt: 'New' });
  });

  it('does not mount the lightbox while editing', () => {
    const wrapper = mount(PhotoGalleryGridDisplay, {
      props: {
        element: {
          type: 'photo-gallery',
          json_content: [
            { src: '/photo.webp', alt: 'Photo', heightClass: 'h-52', decorations: [] },
          ],
          options: { columns: '2', gap: 'medium', showLightbox: true },
        },
        editable: true,
      },
      global: {
        stubs: {
          RCImageHotspot: true,
          VueEasyLightbox: { template: '<div data-testid="lightbox" />' },
        },
      },
    });

    expect(wrapper.find('[data-testid="lightbox"]').exists()).toBe(false);
  });

  it('shows an add-image hotspot after the first gallery image', async () => {
    const wrapper = mount(PhotoGalleryGridDisplay, {
      props: {
        element: {
          type: 'photo-gallery',
          json_content: [
            { src: '/photo.webp', alt: 'Photo', heightClass: 'h-52', decorations: [] },
          ],
          options: { columns: '2', gap: 'medium', showLightbox: true },
        },
        editable: true,
      },
      global: { stubs: { RCImageHotspot: true, VueEasyLightbox: true } },
    });
    // RCAddPlaceholder is lazy-loaded (see PhotoGalleryGridDisplay.vue) — resolving that
    // dynamic import can take longer than a single flush, so poll for it.
    await vi.waitFor(() => {
      if (!wrapper.find('button[aria-label="rich-content.add_image"]').exists())
        throw new Error('not ready');
    });

    expect(wrapper.find('button[aria-label="rich-content.add_image"]').exists()).toBe(true);
  });
});

describe('image-grid', () => {
  const lightboxStub = {
    props: ['index', 'visible', 'imgs'],
    template:
      '<div data-testid="lightbox" :data-index="index" :data-visible="visible" :data-count="imgs.length" />',
  };
  const element = {
    json_content: [
      { colspan: 'col-span-2' as const, image: '/a.webp', alt: 'A' },
      { colspan: 'col-span-2' as const, image: '', alt: '' },
      { colspan: 'col-span-2' as const, image: '/b.webp', alt: 'B' },
    ],
    options: null,
  };

  it('opens the clicked photo full screen, skipping empty tiles', async () => {
    const wrapper = mount(ImageGridDisplay, {
      props: { element },
      global: { stubs: { VueEasyLightbox: lightboxStub } },
    });
    expect(wrapper.find('[data-testid="lightbox"]').exists()).toBe(false);

    const buttons = wrapper.findAll('button');
    expect(buttons).toHaveLength(2);
    await buttons[1]!.trigger('click');

    expect(wrapper.get('[data-testid="lightbox"]').attributes()).toMatchObject({
      'data-index': '1',
      'data-visible': 'true',
      'data-count': '2',
    });
  });

  it('updates an image from its full-screen hotspot', async () => {
    const wrapper = mount(ImageGridDisplay, {
      props: {
        element: {
          json_content: [{ colspan: 'col-span-2', image: '/old.webp', alt: 'Old' }],
          options: null,
        },
        editable: true,
        blockKey: 'grid-1',
      },
      global: {
        stubs: {
          RCImageHotspot: {
            emits: ['update:image'],
            template:
              "<button class=\"grid-hotspot\" @click=\"$emit('update:image', { src: '/new.webp', alt: 'New', title: '' })\" />",
          },
        },
      },
    });

    await wrapper.find('.grid-hotspot').trigger('click');
    const updated = wrapper.emitted('update:element')?.at(-1)?.[0] as {
      json_content: { image: string; alt: string }[];
    };
    expect(updated.json_content[0]).toMatchObject({ image: '/new.webp', alt: 'New' });
  });
});
