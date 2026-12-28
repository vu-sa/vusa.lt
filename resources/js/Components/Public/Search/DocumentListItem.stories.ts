import { expect } from 'storybook/test';

import preview from '#storybook/preview';
import { publicStage } from '@/mocks/publicPageStory';

import DocumentListItem from './DocumentListItem.vue';

const document = {
  id: 1,
  title: 'VU SA Tarybos posėdžio protokolas',
  name: 'protokolas.pdf',
  content_type: 'VU SA Tarybos protokolas',
  tenant_shortname: 'VU SA',
  language: 'Lietuvių',
  document_date: '2024-11-11',
  anonymous_url: 'https://sharepoint.example.com/document/1',
  share_url: 'https://www.vusa.lt/d/1',
};

/** One row of the public documents list. A search excerpt takes the place of the summary. */
const meta = preview.meta({
  ...publicStage(),
  title: 'Public/Search/Document row',
  component: DocumentListItem,
  globals: { surface: 'public' },
  args: { document: { ...document, summary: 'Tarybos posėdis dėl metinio biudžeto.' } },
  render: (args) => ({
    components: { DocumentListItem },
    setup: () => ({ args }),
    template: '<ul class="max-w-3xl"><DocumentListItem v-bind="args" /></ul>',
  }),
});

export default meta;

export const Default = meta.story();

/** The words are only inside the file, so the row quotes them and says where they were found. */
export const FoundInText = meta.story({
  args: {
    document: {
      ...document,
      _searchMatch: {
        field: 'body',
        segments: [
          { text: 'Nutarta patvirtinti vienkartinių ', matched: false },
          { text: 'stipendijų', matched: true },
          { text: ' skyrimo tvarką ir pavesti prezidentui', matched: false },
        ],
      },
    },
  },
  play: async ({ canvas }) => {
    await expect(canvas.getByText('stipendijų')).toBeVisible();
    await expect(canvas.getByText(/Rasta tekste/)).toBeVisible();
  },
});
