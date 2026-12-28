import { expect, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import {
  descriptionHtml,
  marksHtml,
  marksLinkHtml,
  marksWikiHtml,
  pageHtml,
  quoteHtml,
  wikiTargets,
} from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import TiptapEditor from './TiptapEditor.vue';

/** The shared editor in each setup the app uses; the note on each story says where. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Fields and blocks',
  component: TiptapEditor,
  globals: { surface: 'admin' },
  decorators: [
    formStage(),
    () => ({
      components: { FormFieldWrapper },
      template:
        '<div class="max-w-2xl p-6"><FormFieldWrapper id="story-editor" label="Tekstas"><story /></FormFieldWrapper></div>',
    }),
  ],
  args: { modelValue: descriptionHtml, html: true },
});

export default meta;

/** Descriptions of events, institutions, duties, goals, problems, tags and forms. */
export const Description = meta.story({ args: { tools: 'description' } });

/** A click anywhere in the box starts writing, not only on its first line. */
export const DescriptionEmpty = Description.extend({
  args: { modelValue: '' },
  play: async ({ canvas, canvasElement, userEvent }) => {
    const textbox = await canvas.findByRole('textbox');
    const box = canvasElement
      .querySelector<HTMLElement>('.tiptap-content')!
      .getBoundingClientRect();
    const target = document.elementFromPoint(box.left + box.width / 2, box.bottom - 24)!;

    await expect(textbox).toContainElement(target as HTMLElement);
    await userEvent.click(target);
    await expect(textbox).toHaveFocus();
  },
});

/** News summary: one paragraph, no links, 200 characters. */
export const ShortText = meta.story({
  args: { modelValue: marksHtml, preset: 'marks', disableLinks: true, maxCharacters: 200 },
});

/** Wiki article summary: links may point only at other articles. */
export const WikiSummary = meta.story({
  args: { modelValue: marksWikiHtml, preset: 'marks', wikiLinksOnly: true, maxCharacters: 200 },
  render: (args) => ({
    components: { TiptapEditor },
    // The extension is created per editor, as KnowledgeItemForm does.
    setup: () => ({ args, extensions: [wikiTargets()] }),
    template: '<TiptapEditor v-bind="args" :extensions />',
  }),
});

/** Person quote: short-text tools over a schema that keeps older quotes' lists. */
export const Quote = meta.story({ args: { modelValue: quoteHtml, preset: 'minimal' } });

/** Text, card, accordion, grid and Spotify blocks of pages and news. */
export const PageContent = meta.story({ args: { modelValue: pageHtml, preset: 'full' } });

/** "/" on an empty line opens the blocks the toolbar offers. */
export const SlashMenu = PageContent.extend({
  args: { modelValue: '' },
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByRole('textbox'));
    await userEvent.keyboard('/');
    await waitFor(() => expect(document.querySelector('[data-slot="slash-menu"]')).toBeVisible());
  },
});

/** Text edited on the page itself: tools appear beside a selection, below it on the first line. */
export const OnTheCanvas = meta.story({
  args: { modelValue: marksLinkHtml, preset: 'marks', toolbar: 'bubble' },
});
