import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import {
  knowledgeMaterials,
  knowledgeSubjectOptions,
  knowledgeSubjects,
  primaryKnowledgeItem,
  wikiSummaries,
} from '@/mocks/learningFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowKnowledgeItem from './ShowKnowledgeItem.vue';

type State = 'editor' | 'reader' | 'noComments' | 'long';

const paragraph =
  '<p>Komitetas renkasi ne rečiau kaip kartą per semestrą ir svarsto studijų programos pakeitimus, studentų grįžtamąjį ryšį bei kokybės klausimus.</p>'.repeat(
    3,
  );
const longItem = {
  ...primaryKnowledgeItem,
  description: `<h2>Sudėtis</h2>${paragraph}<h3>Studentų atstovai</h3>${paragraph}<h2>Posėdžiai</h2>${paragraph}<h2>Sprendimai</h2>${paragraph}`,
};

/**
 * Representatives read a single Wiki term or material page, tick it as learned, open its source document and share insights.
 * Use the knowledge item form to edit the article's content, audiences and sources.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'knowledgeItems.show' }),
  title: 'Admin/Learning and wiki/Knowledge item',
  component: ShowKnowledgeItem as Component,
  globals: { surface: 'admin' },
  argTypes: {
    state: { control: 'inline-radio', options: ['editor', 'reader', 'noComments', 'long'] },
  },
  args: { state: 'editor' },
  render: renderPage<{ state: State }>(ShowKnowledgeItem, {
    props: ({ state }) => ({
      item: state === 'long' ? longItem : primaryKnowledgeItem,
      commentsCount: state === 'noComments' ? 0 : primaryKnowledgeItem.insightsCount,
      inPath: state === 'editor',
      canTrack: true,
      canUpdate: state === 'editor',
      lastChange: { name: 'Minerva Makgonagal', date: '2026-10-12T09:00:00.000Z' },
      linkedPages: {
        'item-kvorumas': wikiSummaries['item-kvorumas']!,
        'item-darbotvarke': wikiSummaries['item-darbotvarke']!,
      },
      related: [wikiSummaries['item-darbotvarke']!, wikiSummaries['item-kvorumas']!],
      doneIds: ['item-kvorumas', 'item-reglamentas'],
      subjects: knowledgeSubjects,
      materials: knowledgeMaterials,
      structures: [],
      subjectOptions: knowledgeSubjectOptions,
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });

/** From three headings on, the article gets a contents list beside the text. */
export const LongArticle = meta.story({
  args: { state: 'long' },
  play: async ({ canvasElement }) => {
    await waitFor(() =>
      expect(canvasElement.querySelectorAll('nav[data-slot="wiki-contents"] a')).toHaveLength(4),
    );
    const link = canvasElement.querySelector<HTMLAnchorElement>(
      'nav[data-slot="wiki-contents"] li:last-child a',
    )!;
    await expect(canvasElement.querySelector(link.hash)).toHaveTextContent('Sprendimai');
  },
});
export const LongArticleOnPhone = meta.story({ args: { state: 'long' }, ...phoneStory });

export const FirstComment = meta.story({
  args: { state: 'noComments' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible(),
    );
  },
});
