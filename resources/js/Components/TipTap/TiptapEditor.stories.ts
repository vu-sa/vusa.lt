import { expect } from 'storybook/test';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { richDoc, richHtml, shortHtml, wikiTargets } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import TiptapEditor from './TiptapEditor.vue';

/** The shared editor in each setup the app uses; the note on each story says where. */
const meta = preview.meta({
  title: 'Admin/Text editors/Fields and blocks',
  component: TiptapEditor,
  globals: { surface: 'admin' },
  decorators: [
    formStage(),
    () => ({
      components: { FormFieldWrapper },
      template: '<div class="max-w-2xl p-6"><FormFieldWrapper id="story-editor" label="Tekstas"><story /></FormFieldWrapper></div>',
    }),
  ],
  args: { modelValue: richHtml, html: true },
});

export default meta;

/** Descriptions of events, institutions, duties, goals, problems, tags and forms. */
export const Description = meta.story({ args: { tools: 'description' } });

/** A click anywhere in the box starts writing, not only on its first line. */
export const DescriptionEmpty = Description.extend({
  args: { modelValue: '' },
  play: async ({ canvas, canvasElement, userEvent }) => {
    const textbox = await canvas.findByRole('textbox');
    const box = canvasElement.querySelector<HTMLElement>('.tiptap-content')!.getBoundingClientRect();
    const target = document.elementFromPoint(box.left + box.width / 2, box.bottom - 24)!;

    await expect(textbox).toContainElement(target as HTMLElement);
    await userEvent.click(target);
    await expect(textbox).toHaveFocus();
  },
});

/** News summary: one paragraph, no links, 200 characters. */
export const ShortText = meta.story({
  args: { modelValue: shortHtml, preset: 'marks', disableLinks: true, maxCharacters: 200, framed: true },
});

/** Wiki article summary: links may point only at other articles. */
export const WikiSummary = meta.story({
  args: { modelValue: shortHtml, preset: 'marks', wikiLinksOnly: true, maxCharacters: 200 },
  render: args => ({
    components: { TiptapEditor },
    // The extension is created per editor, as KnowledgeItemForm does.
    setup: () => ({ args, extensions: [wikiTargets()] }),
    template: '<TiptapEditor v-bind="args" :extensions />',
  }),
});

/** Text, card and accordion blocks of pages and news. */
export const PageContent = meta.story({
  args: { modelValue: richDoc, html: false, preset: 'full', proseStyle: true },
});

/** A column of the content grid and the text beside a Spotify player. */
export const GridColumn = meta.story({
  args: { modelValue: richDoc, html: false, preset: 'compact' },
});

/** Person quote block: no toolbar. */
export const Quote = meta.story({
  args: { modelValue: shortHtml, preset: 'minimal', proseStyle: true, framed: true },
});

/** Hero, carousel and process step text, edited on the page itself: tools appear beside a selection. */
export const OnTheCanvas = meta.story({
  args: { modelValue: shortHtml, preset: 'marks', toolbar: 'bubble' },
});
