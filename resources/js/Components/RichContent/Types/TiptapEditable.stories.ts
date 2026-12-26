import preview from '#storybook/preview';
import { pageDoc } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import TiptapEditable from './TiptapEditable.vue';

/** Text block in the full-screen page editor: the page's own type, with tools beside the text. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Full-screen text block',
  component: TiptapEditable,
  globals: { surface: 'admin' },
  decorators: [formStage(), () => ({ template: '<div data-surface="public" class="max-w-2xl bg-background p-6 pt-20 text-foreground"><story /></div>' })],
  args: { element: { id: 1, type: 'tiptap', json_content: pageDoc }, blockKey: 'story' },
});

export default meta;

export const Default = meta.story();
