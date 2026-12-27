import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import { inDocsFrame } from '@/mocks/overlayStory';
import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import {
  knowledgeMaterials,
  knowledgeSubjectOptions,
  knowledgeSubjects,
  learningCoordinators,
  learningInstitutionContacts,
  primaryKnowledgeItem,
  wikiSummaries,
} from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowKnowledgeItem from './ShowKnowledgeItem.vue';

type State = 'editor' | 'reader' | 'noComments';

/**
 * Representatives read a single Wiki term or material page, tick it as learned, open its source document and share insights.
 * Use the knowledge item form to edit the article's content, audiences and sources.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'knowledgeItems.show' }),
  title: 'Admin/Learning and wiki/Knowledge item',
  component: ShowKnowledgeItem as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['editor', 'reader', 'noComments'] } },
  args: { state: 'editor' },
  render: renderPage<{ state: State }>(ShowKnowledgeItem, {
    props: ({ state }) => ({
      item: primaryKnowledgeItem,
      commentsCount: state === 'noComments' ? 0 : primaryKnowledgeItem.insightsCount,
      inPath: state === 'editor',
      canTrack: true,
      coordinators: learningCoordinators,
      institutionContacts: learningInstitutionContacts,
      canUpdate: state === 'editor',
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

export const FirstComment = meta.story({
  args: { state: 'noComments' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() => expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible());
  },
});
