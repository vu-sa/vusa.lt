import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { knowledgeOverview, wikiIndex, wikiSections } from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowKnowledgeBase from './ShowKnowledgeBase.vue';

type State = 'populated' | 'empty';

/**
 * Representatives open the Wiki home to search terms, browse topic sections and open material assigned to their duties.
 * Use the knowledge item list to curate, filter and edit articles across the whole library.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'knowledgeBase.show' }),
  title: 'Admin/Learning and wiki/Wiki home',
  component: ShowKnowledgeBase as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowKnowledgeBase, {
    props: ({ state }) => state === 'empty'
      ? {
          knowledge: { sections: [], items: [], selfLearned: [], stats: { pathDone: 0, pathTotal: 0, selfLearned: 0 } },
          index: [],
          sections: [],
          canCreate: true,
          doneIds: [],
        }
      : {
          knowledge: knowledgeOverview,
          index: wikiIndex,
          sections: wikiSections,
          canCreate: true,
          doneIds: ['item-reglamentas', 'item-kvorumas'],
        },
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
