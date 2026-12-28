import preview from '#storybook/preview';
import { dutyTypes, institutionTypes, responsibilities, tenants, text } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { KnowledgeItemKind, LearningAudienceType, LearningImportance } from '@/Types/enums';

import KnowledgeItemForm from './KnowledgeItemForm.vue';

const item = {
  id: 'item-1',
  title: text('Studijų programos komitetas', 'Study programme committee'),
  abbreviation: text('SPK', 'SPC'),
  summary: text(
    'Prižiūri studijų programos kokybę.',
    'Looks after the quality of a study programme.',
  ),
  description: text('<p>Komitete dirba dėstytojai, studentai ir socialiniai partneriai.</p>'),
  knowledge_section_id: 'section-1',
  tenant_id: null,
  structure: [],
  audiences: [
    {
      id: 'audience-1',
      type: LearningAudienceType.DutyType,
      source_id: '1',
      tenant_id: null,
      importance: LearningImportance.Essential,
      stage: null,
      order: 0,
      label: 'Pareigybės tipas: Studentų atstovai',
    },
  ],
  is_active: true,
  sources: { lt: { document_id: null, url: null }, en: { document_id: null, url: null } },
  source_documents: {},
};

/** Wiki article: a term, or material with a source. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Learning and wiki/Knowledge item form',
  component: KnowledgeItemForm,
  globals: { surface: 'admin' },
  argTypes: {
    item: { control: false },
    canPublishEverywhere: { control: false },
    pageTenants: { control: false },
  },
  args: {
    audienceTypes: Object.values(LearningAudienceType),
    canTargetEverywhere: true,
    tenants,
    institutionTypes,
    dutyTypes,
    responsibilities,
    sections: [
      {
        id: 'section-1',
        title: text('Savivalda', 'Governance'),
        description: text(),
        order: 0,
        tenant_id: null,
        tenant: null,
      },
      {
        id: 'section-2',
        title: text('Atstovų mokymai', 'Representative training'),
        description: text(),
        order: 1,
        tenant_id: null,
        tenant: null,
      },
    ],
    canManageAudiences: true,
    pageTenants: tenants,
    canPublishEverywhere: true,
  },
});

export default meta;

export const Create = meta.story();

export const EditTerm = meta.story({
  args: {
    item: { ...item, kind: KnowledgeItemKind.Term },
    canDelete: true,
  },
});

export const EditMaterial = meta.story({
  args: {
    item: {
      ...item,
      kind: KnowledgeItemKind.Material,
      knowledge_section_id: 'section-2',
      title: text('Atstovo atmintinė', 'Representative’s guide'),
      abbreviation: text(),
      sources: {
        lt: { document_id: null, url: 'https://www.vusa.lt/atmintine' },
        en: { document_id: null, url: null },
      },
    },
    canDelete: true,
  },
});
