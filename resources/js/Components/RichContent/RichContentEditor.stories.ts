import preview from '#storybook/preview';
import { content, longContent } from '@/mocks/formFixtures';
import { formStage } from '@/mocks/formStory';

import RichContentEditor from './RichContentEditor.vue';

/** What is on the page, block by block; each row opens the full-screen editor at that block. */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Content list',
  component: RichContentEditor,
  globals: { surface: 'admin' },
  decorators: [
    () => ({ template: '<div class="max-w-2xl p-4 sm:p-6"><story /></div>' }),
    formStage(),
  ],
});

export default meta;

export const Empty = meta.story({ args: { contents: [] } });

export const OneBlock = meta.story({ args: { contents: content.parts as never } });

export const ManyBlocks = meta.story({ args: { contents: longContent.parts as never } });
