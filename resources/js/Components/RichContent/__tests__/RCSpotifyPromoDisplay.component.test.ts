import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const darkRef = ref(false);
afterEach(() => {
  darkRef.value = false;
});
vi.mock('@vueuse/core', async (importOriginal) => {
  const actual = (await importOriginal()) as Record<string, unknown>;
  return { ...actual, useDark: () => darkRef };
});

import type { SpotifyEmbed } from '@/Types/contentParts';
import { publishedContentKey } from '@/Types/media';

import { resolveBand } from '../bandLayout';
import RCSpotifyPromoDisplay from '../RCSpotifyPromoDisplay.vue';
import { createContentItem, getContentType } from '../Types';

function makeElement(
  overrides: Partial<SpotifyEmbed['json_content']> = {},
  optionOverrides: SpotifyEmbed['options'] = {},
): SpotifyEmbed {
  const item = createContentItem('spotify-embed');
  return {
    json_content: { ...item.json_content, ...overrides },
    options: { ...item.options, variant: 'promo', ...optionOverrides },
  } as SpotifyEmbed;
}

/** Chrome now comes entirely from the `band` prop (bandLayout.ts) — the display itself
 *  no longer computes a default. `slot: 0` mirrors a standalone preview. Per-type
 *  interfaces like `SpotifyEmbed` carry no `type` field of their own (that discriminator
 *  lives on the wrapping `ContentPart`), so `resolveBand` needs it supplied separately. */
function mountDisplay(element: SpotifyEmbed, anchorId?: number) {
  return mount(RCSpotifyPromoDisplay, {
    props: {
      element,
      anchorId,
      band: resolveBand({ type: 'spotify-embed', options: element.options }, 0),
    },
    global: { stubs: { SmartLink: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
  });
}

describe('RCSpotifyPromoDisplay', () => {
  it.each(['https://example.org/player', 'http://www.mixcloud.com/startfm/episode/'])(
    'omits an unsupported player at %s',
    async (url) => {
      const wrapper = mountDisplay(makeElement({ url }));
      await nextTick();
      expect(wrapper.find('iframe').exists()).toBe(false);
    },
  );
  it.each([
    ['the saved HTML on a public page', true, 'Išsaugotas'],
    ['the unsaved text in the editor preview', false, 'Gyvas'],
  ])('shows %s', async (_, published, expected) => {
    const body = {
      type: 'doc' as const,
      content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Gyvas' }] }],
    };
    const wrapper = mount(RCSpotifyPromoDisplay, {
      props: {
        element: { ...makeElement({ body }), rendered_texts: { body: '<p>Išsaugotas</p>' } },
      },
      global: { provide: published ? { [publishedContentKey as symbol]: true } : {} },
    });

    await vi.waitFor(() => expect(wrapper.find('.rc-prose p').exists()).toBe(true));
    expect(wrapper.get('.rc-prose p').text()).toBe(expected);
  });

  it('spotify-embed registry entry stays self-consistent with the promo variant added', () => {
    const entry = getContentType('spotify-embed');
    expect(entry.value).toBe('spotify-embed');
    expect(() => entry.defaultContent()).not.toThrow();
    expect(() => entry.defaultOptions!()).not.toThrow();
    expect(entry.defaultOptions!()).toEqual({ variant: 'inline' });
  });

  it('renders the title and does not throw with no url', () => {
    darkRef.value = false;
    const wrapper = mountDisplay(makeElement({ title: 'Studentų garso banga' }));

    expect(wrapper.text()).toContain('Studentų garso banga');
    expect(wrapper.find('iframe').exists()).toBe(false);
  });

  it('renders a Spotify iframe with the light theme param', async () => {
    darkRef.value = false;
    const wrapper = mountDisplay(makeElement({ url: 'https://open.spotify.com/show/abc' }));
    await nextTick();

    const iframe = wrapper.find('iframe');
    expect(iframe.exists()).toBe(true);
    expect(iframe.attributes('src')).toBe('https://open.spotify.com/embed/show/abc?theme=1');
    expect(iframe.attributes('title')).toBe('Spotify');
  });

  it('renders a Mixcloud widget iframe instead of the Spotify one for a mixcloud.com URL', async () => {
    darkRef.value = true;
    const wrapper = mountDisplay(
      makeElement({ url: 'https://www.mixcloud.com/startfm/tiesiogiai-is-vu-sa/' }),
    );
    await nextTick();

    const iframe = wrapper.find('iframe');
    expect(iframe.attributes('src')).toContain('player-widget.mixcloud.com');
    expect(iframe.attributes('src')).toContain('light=0');
    expect(iframe.attributes('title')).toBe('Mixcloud');
  });

  // Bleed is now derived purely from width (bandLayout.ts's `resolveBand`), not a
  // separate authored option — spotify-embed's registry `defaultWidth` is `prose` (the
  // common inline case), so a promo embed only bleeds once an author explicitly widens
  // it to `full` via the block's width picker.
  it('bleeds to the viewport at full width, the same "new section" treatment EventCalendarElement uses', () => {
    const wrapper = mountDisplay(makeElement({}, { width: 'full' }));

    expect(wrapper.find('section').classes()).toContain('rc-viewport');
  });

  it('has no band chrome once narrowed off full width', () => {
    const wrapper = mountDisplay(makeElement({}, { width: 'content' }));

    const classes = wrapper.find('section').classes();
    expect(classes).not.toContain('rc-viewport');
    expect(classes).not.toContain('rc-band');
  });

  it('puts the embed panel first when textLeft is false', () => {
    const wrapper = mountDisplay(makeElement({}, { textLeft: false }));

    const panel = wrapper.find('.bg-ink');
    expect(panel.classes()).toContain('order-first');
  });

  it('renders a stable anchor id from anchorId', () => {
    const wrapper = mountDisplay(makeElement(), 42);

    expect(wrapper.find('#rc-42').exists()).toBe(true);
  });

  it('renders inline editable text when editable is true', () => {
    const wrapper = mount(RCSpotifyPromoDisplay, {
      props: {
        element: makeElement({ title: 'Podcast title', eyebrow: 'START FM' }),
        editable: true,
        blockKey: 'spotify-test',
        band: resolveBand({ type: 'spotify-embed', options: { variant: 'promo' } }, 0),
      },
      global: {
        stubs: {
          SmartLink: { props: ['href'], template: '<a :href="href"><slot /></a>' },
          RCInlineText: {
            props: ['modelValue'],
            template: '<span class="inline-text-mock">{{ modelValue }}</span>',
          },
          HeroButtonsEditable: true,
          RichContentTiptapHTML: true,
        },
      },
    });

    expect(wrapper.findAll('.inline-text-mock').length).toBeGreaterThanOrEqual(2);
  });
});
