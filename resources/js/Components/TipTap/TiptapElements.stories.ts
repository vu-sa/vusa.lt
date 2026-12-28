import { generateHTML, generateJSON } from '@tiptap/core';
import { Awareness } from 'y-protocols/awareness';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import AgendaItemNotesEditor from '@/Components/AgendaItems/AgendaItemNotesEditor.vue';
import { elements, noteElements, notesDoc } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import { createFullExtensions } from './extensions/presets';
import TiptapEditor from './TiptapEditor.vue';

/** Each block and mark on its own: how it looks while writing, and how the public site shows it. */
const meta = preview.type<{ args: { element: keyof typeof elements } }>().meta({
  title: 'Admin UI/Text editors/Elements',
  component: TiptapEditor as new () => { $props: { element?: keyof typeof elements } },
  globals: { surface: 'admin' },
  decorators: [formStage()],
  args: { element: 'marks' },
  argTypes: { element: { control: 'select', options: Object.keys(elements) } },
  render: (args) => ({
    components: { FormFieldWrapper, TiptapEditor },
    setup: () => {
      const html = elements[args.element];

      return {
        html,
        published: generateHTML(generateJSON(html, createFullExtensions()), createFullExtensions()),
      };
    },
    template: `
      <div class="grid grid-cols-1 items-start gap-8 p-4 lg:grid-cols-2">
        <section class="flex min-w-0 flex-col gap-3">
          <FormFieldWrapper id="element-editor" label="Redaktoriuje">
            <TiptapEditor preset="full" html :model-value="html" />
          </FormFieldWrapper>
        </section>
        <section class="flex min-w-0 flex-col gap-3">
          <h2 class="text-sm font-semibold">Svetainėje</h2>
          <div data-surface="public"><div class="rc-prose" v-html="published" /></div>
        </section>
      </div>
    `,
  }),
});

export default meta;

export const Marks = meta.story();
export const Headings = meta.story({ args: { element: 'headings' } });
export const HeadingStyles = meta.story({ tags: ['variant'], args: { element: 'headingStyles' } });
export const Lists = meta.story({ args: { element: 'lists' } });
export const Quote = meta.story({ args: { element: 'quote' } });
export const Links = meta.story({ args: { element: 'links' } });
export const Tags = meta.story({ tags: ['variant'], args: { element: 'tags' } });
export const Alignment = meta.story({ args: { element: 'alignment' } });
export const Table = meta.story({ args: { element: 'table' } });
export const Image = meta.story({ args: { element: 'image' } });
export const Rule = meta.story({ args: { element: 'rule' } });
export const YouTube = meta.story({ args: { element: 'youtube' } });

const noteStory = (nodes: typeof noteElements.taskList) => ({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { AgendaItemNotesEditor, FormFieldWrapper },
    setup: () => {
      const doc = notesDoc(nodes);

      return { doc, awareness: new Awareness(doc) };
    },
    template:
      '<div class="max-w-xl p-4"><FormFieldWrapper id="element-notes" label="Pastabos"><AgendaItemNotesEditor :doc :awareness user-name="Ieva Petrauskaitė" user-color="#7b1c1c" /></FormFieldWrapper></div>',
  }),
});

/** Meeting notes only. */
export const TaskList = meta.story(noteStory(noteElements.taskList));

/** Meeting notes and comments. */
export const Mention = meta.story(noteStory(noteElements.mention));
