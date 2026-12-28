import preview from '#storybook/preview';
import { text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import ProblemCategorySheetForm from './ProblemCategorySheetForm.vue';

/** Category problems are sorted by. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(ProblemCategorySheetForm, 'Atidaryti formą'),
  title: 'Admin/Types and categories/Problem category form',
  component: ProblemCategorySheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    category: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    category: {
      id: 1,
      name: text('Infrastruktūra', 'Infrastructure'),
      description: text('Patalpos, įranga, bendrabučiai.'),
      ...timestamps,
    } as never,
  },
});
