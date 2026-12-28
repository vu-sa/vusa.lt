import { expect, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { pageDoc } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import TiptapEditable from './TiptapEditable.vue';

/** Text block in the full-screen page editor: the page's own type, with tools beside the text. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Full-screen text block',
  component: TiptapEditable,
  globals: { surface: 'admin' },
  decorators: [
    formStage(),
    () => ({
      template:
        '<div data-surface="public" class="max-w-2xl bg-background p-6 pt-20 text-foreground"><story /></div>',
    }),
  ],
  args: { element: { id: 1, type: 'tiptap', json_content: pageDoc }, blockKey: 'story' },
});

export default meta;

export const Default = meta.story();

export const ToolbarOnScroll = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  args: {
    element: {
      id: 1,
      type: 'tiptap',
      json_content: {
        type: 'doc',
        content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Studijų kokybė' }] }],
      },
    },
  },
  render: (args) => ({
    components: { TiptapEditable },
    setup: () => ({ args }),
    template: `
      <div class="h-80 overflow-y-auto" data-testid="editor-scroll">
        <div class="h-48" aria-hidden="true" />
        <TiptapEditable v-bind="args" />
        <div class="h-80" aria-hidden="true" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const scroller = canvasElement.querySelector<HTMLElement>('[data-testid="editor-scroll"]')!;
    const paragraph = await waitFor(() => {
      const node = scroller.querySelector<HTMLElement>('[contenteditable="true"] p');
      expect(node).toBeVisible();
      return node!;
    });
    await userEvent.click(paragraph);

    const toolbar = canvasElement.querySelector<HTMLElement>('[data-rc-smart-toolbar]')!;
    await waitFor(() => {
      expect(toolbar).toBeVisible();
      const gap = paragraph.getBoundingClientRect().top - toolbar.getBoundingClientRect().bottom;
      expect(gap).toBeGreaterThanOrEqual(8);
      expect(gap).toBeLessThanOrEqual(12);
    });

    scroller.scrollTop = 175;
    await waitFor(() => {
      expect(scroller.scrollTop).toBe(175);
      expect(paragraph.getBoundingClientRect().top).toBeLessThan(72 + toolbar.offsetHeight + 10);
      expect(toolbar.getBoundingClientRect().top).toBeCloseTo(72, 0);
    });
  },
});
