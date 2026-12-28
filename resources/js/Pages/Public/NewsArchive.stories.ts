import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { publicPage } from '@/mocks/publicPageStory';
import { publicSearchRoutes } from '@/mocks/publicSearch';
import { renderPage } from '@/mocks/renderPage';

import NewsArchive from './NewsArchive.vue';

type State = 'results' | 'loading' | 'empty';

const articles = [
  {
    title: 'Prasideda socialinių stipendijų prašymų teikimas',
    short: 'Prašymus gali teikti iki rugsėjo 30 dienos VU informacinėje sistemoje.',
    tags: ['Akademinė informacija'],
    published: '2026-09-14T09:00:00Z',
  },
  {
    title: 'Pirmakursių stovyklos: pirmasis žingsnis į studentišką gyvenimą',
    short: 'Trys dienos gamtoje su būsimais kurso draugais.',
    tags: ['Renginiai'],
    published: '2026-08-20T09:00:00Z',
  },
  {
    title: 'Renkami studentų atstovai fakultetų tarybose',
    short: 'Kandidatuok ir padėk priimti sprendimus, kurie keičia studijas.',
    tags: ['Atstovavimas'],
    published: '2026-05-04T09:00:00Z',
  },
  {
    title: 'Atnaujinta studijų rezultatų vertinimo tvarka',
    short: 'Trumpai apie tai, kas keičiasi nuo rudens semestro.',
    tags: ['Akademinė informacija'],
    published: '2025-11-18T09:00:00Z',
  },
].map((article, index) => ({
  id: index + 1,
  title: article.title,
  short: article.short,
  permalink: `naujiena-${index + 1}`,
  image: `/images/placeholders/foto${(index % 3) + 1}.jpg`,
  publish_time: article.published,
  lang: 'lt',
  tag_names: article.tags,
}));

const documents = articles.map((article) => ({
  ...article,
  id: String(article.id),
  publish_time: Date.parse(article.publish_time) / 1000,
  year: Number(article.publish_time.slice(0, 4)),
  tenant_id: 1,
  tenant_shortname: 'VU SA',
}));

const paginated = (data: typeof articles) => ({
  data,
  current_page: 1,
  last_page: 1,
  per_page: 15,
  total: data.length,
  path: '',
  links: [],
});

/** The archive opens with the server's list, then searches and filters in the browser. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...publicPage({
    component: 'Public/NewsArchive',
    path: 'lt/naujienos',
    otherLangURL: '/en/news',
    pageProps: { tenantSwitchTarget: 'same-page' },
  }),
  title: 'Public/News/Archive',
  component: NewsArchive,
  globals: { surface: 'public' },
  argTypes: { state: { control: 'inline-radio', options: ['results', 'loading', 'empty'] } },
  args: { state: 'results' },
  render: renderPage<{ state: State }>(NewsArchive, {
    props: ({ state }) => ({
      news: state === 'results' ? paginated(articles) : undefined,
      currentTag: null,
      allTenants: [
        { id: 1, shortname: 'VU SA' },
        { id: 3, shortname: 'VU SA MIF' },
      ],
    }),
    apiRoutes: ({ state }) =>
      publicSearchRoutes(
        state === 'loading' ? 'pending' : { public_news: state === 'results' ? documents : [] },
      ),
  }),
});

export default meta;

export const Results = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(await canvas.findByRole('searchbox'), 'stovyklos');
    await expect(await canvas.findByText(/Pirmakursių/)).toBeVisible();
  },
});

export const Loading = meta.story({ args: { state: 'loading' } });

export const Empty = meta.story({ args: { state: 'empty' } });

export const Phone = meta.story({ ...phoneStory });
