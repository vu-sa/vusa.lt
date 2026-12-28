import preview from '#storybook/preview';
import { dutyTypes, institutionTypes } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { KnowledgeItemKind } from '@/Types/enums';

import WikiSubjectsSheet from './WikiSubjectsSheet.vue';

/** What a wiki article is about. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(WikiSubjectsSheet, 'Keisti temas'),
  title: 'Admin/Learning and wiki/Wiki subjects form',
  component: WikiSubjectsSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    itemId: 'item-1',
    kind: KnowledgeItemKind.Material,
    subjects: [
      { id: '3', type: 'institution_type', title: 'Studijų programos komitetas', url: null },
    ],
    institutionTypes,
    dutyTypes,
    terms: [{ id: 'item-2', title: 'Kvorumas' }],
  },
});

export default meta;

export const Material = meta.story();

export const Term = meta.story({ args: { kind: KnowledgeItemKind.Term } });
