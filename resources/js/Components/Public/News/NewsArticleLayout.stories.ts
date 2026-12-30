import { computed } from 'vue';

import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';
import type { ImageData } from '@/Types/media';

import NewsArticleLayout from './NewsArticleLayout.vue';
import NewsCard from './NewsCard.vue';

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
] as const;

type LayoutProps = InstanceType<typeof NewsArticleLayout>['$props'];

const photo = (url: string | undefined): ImageData => ({
  id: null,
  url: url!,
  thumb: url!,
  srcset: null,
  width: null,
  height: null,
  focal_point: null,
  alt: null,
  author: null,
});

const related: NonNullable<LayoutProps['relatedArticles']> = [
  {
    id: 2,
    title: 'Gyvenimas VU bendrabutyje: ką svarbu žinoti prieš įsikraustant?',
    lang: 'lt',
    short: '<p>Praktiniai patarimai pirmakursiams (-ėms).</p>',
    publish_time: '2026-08-12T07:33:47.000000Z',
    permalink: 'bendrabutis',
    url: '/lt/naujiena/bendrabutis',
    image_media: photo(PLACEHOLDER_IMAGES[1]),
    image: PLACEHOLDER_IMAGES[1]!,
  },
  {
    id: 3,
    title: 'Pirmakursių stovyklos: pirmasis žingsnis į studentišką gyvenimą',
    lang: 'lt',
    short: '<p>Stovyklos prasideda rugpjūčio pabaigoje.</p>',
    publish_time: '2026-08-08T15:04:05.000000Z',
    permalink: 'stovyklos',
    url: '/lt/naujiena/stovyklos',
    image_media: photo(PLACEHOLDER_IMAGES[2]),
    image: PLACEHOLDER_IMAGES[2]!,
  },
  {
    id: 4,
    title: 'VU SA padaliniai planavo ateinančių metų tikslus',
    lang: 'lt',
    short: '<p>Metinis planavimo susitikimas subūrė visų fakultetų atstovus (-es).</p>',
    publish_time: '2026-08-02T15:04:13.000000Z',
    permalink: 'planavimas',
    url: '/lt/naujiena/planavimas',
    image_media: photo(PLACEHOLDER_IMAGES[0]),
    image: PLACEHOLDER_IMAGES[0]!,
  },
];

const baseArticle = {
  id: 1,
  title: 'Pradedama kandidatų (-čių) į VU Senato studentų (-čių) atstovus (-es) registracija',
  short:
    '<p>VU SA skelbia studentų (-čių) atstovų (-ių) rinkimus į Vilniaus universiteto Senatą ir kviečia VU studentus (-es) kelti savo kandidatūras.</p>',
  publish_time: '2026-09-01T09:00:00.000000Z',
  image: PLACEHOLDER_IMAGES[0]!,
  image_author: 'Ugniaus Bagdonavičiaus nuotr.',
  image_media: {
    id: 1,
    url: PLACEHOLDER_IMAGES[0],
    thumb: PLACEHOLDER_IMAGES[0],
    srcset: `${PLACEHOLDER_IMAGES[0]} 4928w`,
    width: 4928,
    height: 3264,
    focal_point: null,
    alt: null,
    author: 'Ugniaus Bagdonavičiaus nuotr.',
  },
  reading_time: 4,
  tenant: 'VU SA',
  highlights: [
    'Kandidatuoti gali kiekvienas VU studentas (-ė).',
    'Registracija vyksta iki rugsėjo 20 d.',
  ],
  tags: [
    { id: 1, name: 'Rinkimai', alias: 'rinkimai' },
    { id: 2, name: 'Senatas', alias: 'senatas' },
  ],
} satisfies LayoutProps['article'];

const BODY = `
  <div class="rc-prose">
    <p>Vilniaus universiteto Studentų atstovybė (VU SA) skelbia studentų atstovų rinkimus į
    Vilniaus universiteto Senatą – aukščiausią akademinės savivaldos organą, kuriame priimami
    svarbiausi universiteto sprendimai.</p>
    <h2>Kas gali kandidatuoti?</h2>
    <p>Senatas svarsto ir tvirtina studijų programas, nustato akademinės etikos gaires bei
    sprendžia klausimus, tiesiogiai liečiančius studijų kokybę.</p>
    <blockquote><p>Kiekvienas studentas gali kelti savo kandidatūrą ir tiesiogiai prisidėti prie
    universiteto ateities.</p></blockquote>
  </div>
`;

interface ArticleStoryArgs {
  otherLangURL: string;
  minimal: boolean;
  showRelated: boolean;
}

/**
 * Full public news article layout (`.band-masthead`, hero photo, reading-size control, highlights,
 * related grid) plus `NewsCard` at both `lg` and `sm` sizes.
 */
const meta = preview.type<{ args: ArticleStoryArgs }>().meta({
  title: 'Public/News/Article layout',
  component: NewsArticleLayout,
  subcomponents: { NewsCard },
  globals: { surface: 'public' },
  decorators: [withPageProps(pageProps)],
  argTypes: {
    otherLangURL: {
      control: 'text',
      description: 'URL of translated counterpart (shows language chip when set)',
    },
    minimal: {
      control: 'boolean',
      description: 'Strip optional tags, photo credit, and highlights',
    },
    showRelated: { control: 'boolean', description: 'Show related articles section at the bottom' },
  },
  args: {
    article: baseArticle,
    otherLangURL: '',
    minimal: false,
    showRelated: true,
  },
  parameters: { controls: { include: ['otherLangURL', 'minimal', 'showRelated'] } },
  render: (args) => ({
    components: { NewsArticleLayout },
    setup() {
      const article = computed(() =>
        args.minimal
          ? {
              ...baseArticle,
              tags: [],
              image_author: null,
              image_media: { ...baseArticle.image_media, author: null },
              highlights: [],
            }
          : baseArticle,
      );

      return { args, article, related, body: BODY };
    },
    template: `
      <NewsArticleLayout
        :article="article"
        :related-articles="args.showRelated ? related : []"
        :other-lang-u-r-l="args.otherLangURL || undefined"
      >
        <div v-html="body" />
      </NewsArticleLayout>
    `,
  }),
});

export default meta;

/** Full article: tags, photo credit, reading time, highlights, and related news. */
export const Article = meta.story();

/** With a counterpart in the other language, the switch joins the meta row as a hairline chip. */
export const WithLanguageSwitch = meta.story({
  tags: ['variant'],
  args: { otherLangURL: '/en/news/senate-elections' },
});

/** Sparse archive entry: no tags, photo credit, or highlights — leaves no empty gaps. */
export const Minimal = meta.story({
  args: { minimal: true, showRelated: false },
});

/** `NewsCard` at both sizes: `lg` leads a band; `sm` fills a multi-column grid. */
export const Cards = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { NewsCard },
    setup: () => ({ related }),
    template: `
      <div class="mx-auto max-w-7xl px-5 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-x-8 gap-y-10 lg:grid-cols-2">
          <NewsCard :news="related[0]" size="lg" />
          <div class="grid gap-x-8 gap-y-10 sm:grid-cols-2">
            <NewsCard v-for="item in related" :key="item.id" :news="item" />
          </div>
        </div>
      </div>
    `,
  }),
});

/** Interactive single `NewsCard` playground for size and excerpt controls. */
export const Playground = meta
  .type<{ args: { size: 'sm' | 'lg' | 'featured' | 'compact'; showExcerpt: boolean } }>()
  .story({
    argTypes: {
      size: { control: 'select', options: ['sm', 'lg', 'featured', 'compact'] },
      showExcerpt: { control: 'boolean' },
    },
    args: { size: 'lg', showExcerpt: true },
    parameters: { controls: { include: ['size', 'showExcerpt'] } },
    render: (args) => ({
      components: { NewsCard },
      setup: () => ({ args, item: related[0] }),
      template: `
      <div class="mx-auto px-5 py-8 sm:px-6" :class="args.size === 'featured' || args.size === 'lg' ? 'max-w-4xl' : 'max-w-md'">
        <NewsCard :news="item" :size="args.size" :show-excerpt="args.showExcerpt" />
      </div>
    `,
    }),
  });
