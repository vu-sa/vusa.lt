import { expect, within } from 'storybook/test';
import { computed, onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';
import type { NewsItem } from '@/Types/contentParts';

import NewsElement from './NewsElement.vue';

const pageProps = {
  app: { subdomain: 'www', name: 'VU SA', url: 'http://www.vusa.test', path: 'lt' },
  auth: { user: null, can: {} },
  tenant: { alias: 'vusa', shortname: 'VU SA', subdomain: 'www' },
  flash: {},
  errors: {},
};

const PLACEHOLDER_IMAGES = [
  '/images/placeholders/foto1.jpg',
  '/images/placeholders/foto2.jpg',
  '/images/placeholders/foto3.jpg',
  '/images/placeholders/foto4.jpg',
];

const articles: NewsItem[] = [
  {
    id: 1,
    title: '„AD ASTRA“ kviečia atrasti daugiau nei studijas',
    lang: 'lt',
    short:
      '<p>Rugsėjo 4 d. VU Didžiajame kieme septintąjį kartą vyks integracijos festivalis, kuriame studentai susipažįsta su iniciatyvomis ir viena kita.</p>',
    publish_time: '2026-08-19T16:26:31.000000Z',
    permalink: 'ad-astra',
    image: PLACEHOLDER_IMAGES[0]!,
  },
  {
    id: 2,
    title: 'Gyvenimas VU bendrabutyje: ką svarbu žinoti prieš įsikraustant?',
    lang: 'lt',
    short: '<p>Praktiniai patarimai pirmakursiams.</p>',
    publish_time: '2026-08-12T07:33:47.000000Z',
    permalink: 'bendrabutis',
    image: PLACEHOLDER_IMAGES[1]!,
  },
  {
    id: 3,
    title: 'Pirmakursių stovyklos: pirmasis žingsnis į studentišką gyvenimą',
    lang: 'lt',
    short: '<p>Stovyklos prasideda rugpjūčio pabaigoje.</p>',
    publish_time: '2026-08-08T15:04:05.000000Z',
    permalink: 'stovyklos',
    image: PLACEHOLDER_IMAGES[2]!,
  },
  {
    id: 4,
    title: 'VU SA padaliniai planavo ateinančių metų tikslus',
    lang: 'lt',
    short: '<p>Metinis planavimo susitikimas subūrė visų fakultetų atstovus.</p>',
    publish_time: '2026-08-02T15:04:13.000000Z',
    permalink: 'planavimas',
    image: PLACEHOLDER_IMAGES[3]!,
  },
];

interface NewsElementStoryArgs {
  title: string;
  itemCount: number;
}

/**
 * The `news` block: one featured article beside a hairline list of recent posts.
 * Data is passed through `resolved` (the server payload) so no network fetch runs in Storybook.
 */
const meta = preview.type<{ args: NewsElementStoryArgs }>().meta({
  title: 'Public/Blocks/News',
  component: NewsElement,
  globals: { surface: 'public' },
  decorators: [withPageProps(pageProps)],
  argTypes: {
    title: {
      control: 'text',
      description: 'Authored section title (empty uses default eyebrow/title)',
    },
    itemCount: {
      control: { type: 'range', min: 0, max: 4, step: 1 },
      description: 'Number of resolved news items',
    },
  },
  args: {
    element: { json_content: { title: '' } } as never,
    title: '',
    itemCount: 4,
  },
  parameters: { controls: { include: ['title', 'itemCount'] } },
  render: (args) => ({
    components: { NewsElement },
    setup() {
      const element = computed(() => ({ json_content: { title: args.title } }));
      const resolved = computed(() => ({ type: 'news', items: articles.slice(0, args.itemCount) }));

      return { element, resolved };
    },
    template: '<NewsElement :element="element" :resolved="resolved" />',
  }),
});

export default meta;

/** Newest article featured, next three as hairline rows. */
export const Default = meta.story();

/** An authored title matching the default suppresses the eyebrow. */
export const WithAuthoredTitle = meta.story({
  tags: ['variant'],
  args: { title: 'Naujienos' },
});

/** Single article with no list beside it. */
export const SingleArticle = meta.story({
  args: { itemCount: 1 },
});

/** Empty state renders a sentence rather than an empty grid. */
export const Empty = meta.story({
  args: { itemCount: 0 },
});

/** Fallback client fetch while waiting for the API response. */
export const Pending = meta.story({
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '540px' } },
  },
  render: () => ({
    components: { NewsElement },
    setup() {
      const fetchSpy = stubApi(undefined, { 'api.v1.tenants.news.index': 'pending' });
      onBeforeUnmount(() => {
        fetchSpy.mockRestore();
      });

      return { element: { json_content: { title: '' }, options: null } };
    },
    template: '<NewsElement :element="element" />',
  }),
});

/** Fallback client fetch error state when the API responds with an error. */
export const Failed = meta.story({
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '300px' } },
  },
  render: () => ({
    components: { NewsElement },
    setup() {
      const fetchSpy = stubApi(undefined, { 'api.v1.tenants.news.index': 'failed' });
      onBeforeUnmount(() => {
        fetchSpy.mockRestore();
      });

      return { element: { json_content: { title: '' }, options: null } };
    },
    template: '<NewsElement :element="element" />',
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await expect(await within(canvasElement).findByRole('alert')).toBeVisible();
  },
});
