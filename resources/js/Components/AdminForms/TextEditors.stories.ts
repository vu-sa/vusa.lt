import { Awareness } from 'y-protocols/awareness';

import preview from '#storybook/preview';
import AgendaItemNotesEditor from '@/Components/AgendaItems/AgendaItemNotesEditor.vue';
import CommentComposer from '@/Components/Discussions/CommentComposer.vue';
import TiptapEditable from '@/Components/RichContent/Types/TiptapEditable.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import CanvasTextStory from '@/mocks/CanvasTextStory.vue';
import { commentHtml, descriptionHtml, marksHtml, marksLinkHtml, marksWikiHtml, notesDoc, pageDoc, pageHtml, quoteHtml, wikiTargets } from '@/mocks/editorFixtures';
import { formStage } from '@/mocks/formStory';

import FormFieldWrapper from './FormFieldWrapper.vue';
import HighlightsInput from './HighlightsInput.vue';

const groups = [
  {
    title: 'Trumpas tekstas',
    editors: [
      { label: 'Įvadinis tekstas', use: 'Naujienos: be nuorodų', content: marksHtml, props: { preset: 'marks', disableLinks: true, maxCharacters: 200 } },
      { label: 'Santrauka', use: 'Žinyno straipsniai: tik nuorodos į kitus straipsnius', content: marksWikiHtml, props: { preset: 'marks', wikiLinksOnly: true, maxCharacters: 200 }, wiki: true },
      { label: 'Trumpas bloko tekstas', use: 'Didžioji antraštė, karuselė, žingsniai', content: marksLinkHtml, props: { preset: 'marks' } },
      { label: 'Citata', use: 'Asmens citata: gali turėti sąrašų', content: quoteHtml, props: { preset: 'minimal' } },
    ],
  },
  {
    title: 'Ilgas tekstas',
    editors: [
      { label: 'Aprašymas', use: 'Renginiai, institucijos, pareigybės, tikslai, problemos, žymos, formos', content: descriptionHtml, props: { tools: 'description' } },
      { label: 'Puslapio turinys', use: 'Teksto, kortelės, išskleidžiamas, tinklelio ir „Spotify“ blokai', content: pageHtml, props: { preset: 'full' } },
    ],
  },
];

/** Every text editor in the app by kind, holding every mark and block it supports. */
const meta = preview.type<{ args: { filled: boolean } }>().meta({
  title: 'Admin/Text editors/All editors',
  component: TiptapEditor as new () => { $props: { filled?: boolean } },
  globals: { surface: 'admin' },
  // The hero's image is a button with editable text inside, which its own stories cover.
  parameters: { a11y: { context: { exclude: ['[data-rc-interactive]'] } } },
  decorators: [formStage()],
  args: { filled: true },
  render: args => ({
    components: { AgendaItemNotesEditor, CanvasTextStory, CommentComposer, FormFieldWrapper, HighlightsInput, TiptapEditable, TiptapEditor },
    setup() {
      const doc = notesDoc(args.filled);

      return {
        doc,
        awareness: new Awareness(doc),
        element: { id: 1, type: 'tiptap', json_content: args.filled ? pageDoc : null },
        highlights: args.filled ? [marksLinkHtml, marksHtml] : [],
        canvasText: args.filled ? marksLinkHtml : '',
        comment: args.filled ? commentHtml : '',
        groups: groups.map(group => ({
          ...group,
          editors: group.editors.map(({ content, wiki, ...editor }: { content: string; wiki?: boolean; label: string; use: string; props: object }) => ({
            ...editor,
            value: args.filled ? content : '',
            extensions: wiki ? [wikiTargets()] : [],
          })),
        })),
      };
    },
    template: `
      <div class="flex flex-col gap-12 p-4 sm:p-6">
        <section v-for="(group, groupIndex) in groups" :key="group.title" class="flex flex-col gap-6">
          <h2>{{ group.title }}</h2>
          <div class="grid grid-cols-1 items-start gap-x-8 gap-y-10 lg:grid-cols-2">
            <FormFieldWrapper v-for="(editor, index) in group.editors" :id="'editor-' + groupIndex + '-' + index" :key="editor.label" :label="editor.label" :hint="editor.use">
              <TiptapEditor v-bind="editor.props" html :model-value="editor.value" :extensions="editor.extensions" />
            </FormFieldWrapper>
          </div>
        </section>
        <section class="flex flex-col gap-6">
          <h2>Tekstas puslapyje</h2>
          <div class="grid grid-cols-1 items-start gap-x-8 gap-y-10 lg:grid-cols-2">
            <FormFieldWrapper id="editor-canvas" label="Teksto blokas" hint="Puslapio redaktorius per visą ekraną">
              <TiptapEditable :element block-key="story" />
            </FormFieldWrapper>
            <FormFieldWrapper id="editor-highlights" label="Svarbiausi punktai" hint="Naujienos ir puslapiai">
              <HighlightsInput id="editor-highlights" :model-value="highlights" />
            </FormFieldWrapper>
          </div>
          <div data-surface="public"><CanvasTextStory :description="canvasText" /></div>
        </section>
        <section class="flex flex-col gap-6">
          <h2>Bendras rašymas</h2>
          <div class="grid grid-cols-1 items-start gap-x-8 gap-y-10 lg:grid-cols-2">
            <FormFieldWrapper id="editor-comment" label="Komentaras" hint="Įrašų aptarimai">
              <CommentComposer :content="comment" />
            </FormFieldWrapper>
            <FormFieldWrapper id="editor-notes" label="Posėdžio pastabos" hint="Darbotvarkės klausimo pastabos">
              <AgendaItemNotesEditor :doc :awareness user-name="Ieva Petrauskaitė" user-color="#7b1c1c" placeholder="Rašyk pastabas…" />
            </FormFieldWrapper>
          </div>
        </section>
      </div>
    `,
  }),
});

export default meta;

export const Filled = meta.story();

export const Empty = meta.story({ args: { filled: false } });
