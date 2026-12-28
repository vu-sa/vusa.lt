import { Awareness } from 'y-protocols/awareness';

import preview from '#storybook/preview';
import { notesDoc } from '@/mocks/editorFixtures';
import { people } from '@/mocks/formFixtures';
import { formStage } from '@/mocks/formStory';

import AgendaItemNotesEditor from './AgendaItemNotesEditor.vue';

/** Shared meeting notes, here with a local document: "/" adds a block, "@" mentions a representative. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Meeting notes',
  component: AgendaItemNotesEditor as new () => {
    $props: {
      userName?: string;
      userColor?: string;
      representatives?: typeof people;
      placeholder?: string;
    };
  },
  globals: { surface: 'admin' },
  decorators: [formStage(), () => ({ template: '<div class="max-w-2xl p-6"><story /></div>' })],
  render: (args) => ({
    components: { AgendaItemNotesEditor },
    setup() {
      const doc = notesDoc(true);
      return { args, doc, awareness: new Awareness(doc) };
    },
    template: '<AgendaItemNotesEditor v-bind="args" :doc :awareness />',
  }),
  args: {
    userName: 'Ieva Petrauskaitė',
    userColor: '#7b1c1c',
    representatives: people,
    placeholder: 'Rašyk pastabas…',
  },
});

export default meta;

export const Default = meta.story();
