import { Awareness } from 'y-protocols/awareness';
import * as Y from 'yjs';

import preview from '#storybook/preview';
import AgendaItemNotesEditor from '@/Components/AgendaItems/AgendaItemNotesEditor.vue';
import CommentComposer from '@/Components/Discussions/CommentComposer.vue';
import TiptapEditable from '@/Components/RichContent/Types/TiptapEditable.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { richDoc, richHtml, shortHtml, wikiTargets } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import FormFieldWrapper from './FormFieldWrapper.vue';

const setups = [
  { label: 'Aprašymas', use: 'Renginiai, institucijos, pareigybės, tikslai, problemos, žymos, formos', content: 'rich', props: { tools: 'description', html: true } },
  { label: 'Trumpas tekstas', use: 'Naujienos santrauka', content: 'short', props: { preset: 'marks', disableLinks: true, maxCharacters: 200, framed: true, html: true } },
  { label: 'Žinyno santrauka', use: 'Žinyno straipsnis', content: 'short', props: { preset: 'marks', wikiLinksOnly: true, maxCharacters: 200, html: true }, wiki: true },
  { label: 'Puslapio turinys', use: 'Teksto, kortelės ir išskleidžiamas blokas', content: 'doc', props: { preset: 'full', proseStyle: true } },
  { label: 'Tinklelio stulpelis', use: 'Turinio tinklelis, „Spotify“ blokas', content: 'doc', props: { preset: 'compact' } },
  { label: 'Citata', use: 'Asmens citatos blokas', content: 'short', props: { preset: 'minimal', proseStyle: true, framed: true, html: true } },
  { label: 'Tekstas puslapyje', use: 'Didžioji antraštė, karuselės, žingsniai', content: 'short', props: { preset: 'marks', toolbar: 'bubble', html: true } },
];

const samples: Record<string, unknown> = { rich: richHtml, short: shortHtml, doc: richDoc };

/** Every text editor in the app on one page, to compare frame, height, toolbar and placeholder. */
const meta = preview.type<{ args: { filled: boolean } }>().meta({
  title: 'Admin/Text editors/All editors',
  component: TiptapEditor as new () => { $props: { filled?: boolean } },
  globals: { surface: 'admin' },
  decorators: [formStage()],
  args: { filled: false },
  render: args => ({
    components: { AgendaItemNotesEditor, CommentComposer, FormFieldWrapper, TiptapEditable, TiptapEditor },
    setup() {
      const doc = new Y.Doc();

      if (args.filled) {
        const paragraph = new Y.XmlElement('paragraph');
        paragraph.insert(0, [new Y.XmlText('Pritariame, jei į komisiją bus įtraukti studentai.')]);
        doc.getXmlFragment('default').insert(0, [paragraph]);
      }

      return {
        doc,
        awareness: new Awareness(doc),
        element: { id: 1, type: 'tiptap', json_content: args.filled ? richDoc : null },
        comment: args.filled ? shortHtml : '',
        editors: setups.map(({ wiki, content, ...setup }) => ({
          ...setup,
          value: args.filled ? samples[content] : '',
          extensions: wiki ? [wikiTargets()] : [],
        })),
      };
    },
    template: `
      <div class="grid grid-cols-1 items-start gap-x-8 gap-y-10 p-4 sm:p-6 lg:grid-cols-2">
        <FormFieldWrapper v-for="(editor, index) in editors" :id="'editor-' + index" :key="editor.label" :label="editor.label" :hint="editor.use">
          <TiptapEditor v-bind="editor.props" :model-value="editor.value" :extensions="editor.extensions" />
        </FormFieldWrapper>
        <FormFieldWrapper id="editor-canvas" label="Teksto blokas per visą ekraną" hint="Puslapio redaktorius per visą ekraną">
          <TiptapEditable :element block-key="story" />
        </FormFieldWrapper>
        <FormFieldWrapper id="editor-comment" label="Komentaras" hint="Įrašų aptarimai">
          <CommentComposer :content="comment" />
        </FormFieldWrapper>
        <FormFieldWrapper id="editor-notes" label="Posėdžio pastabos" hint="Darbotvarkės klausimo pastabos">
          <AgendaItemNotesEditor :doc :awareness user-name="Ieva Petrauskaitė" user-color="#7b1c1c" placeholder="Rašyk pastabas…" />
        </FormFieldWrapper>
      </div>
    `,
  }),
});

export default meta;

export const Empty = meta.story();

export const Filled = meta.story({ args: { filled: true } });
