import preview from '#storybook/preview';
import { dutyTypes, institutionTypes, responsibilities, tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import {
  LearningAudienceType,
  LearningImportance,
  LearningStage,
  LearningStepKind,
} from '@/Types/enums';

import LearningAudienceSheet from './LearningAudienceSheet.vue';

/** Who a learning step or article is for. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(LearningAudienceSheet, 'Pridėti auditoriją'),
  title: 'Admin/Learning and wiki/Learning audience form',
  component: LearningAudienceSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    audienceTypes: Object.values(LearningAudienceType),
    canTargetEverywhere: true,
    tenants,
    institutionTypes,
    dutyTypes,
    responsibilities,
    kind: LearningStepKind.Action,
    hasStage: true,
    audience: null,
  },
});

export default meta;

export const Add = meta.story();

export const Edit = meta.story({
  args: {
    audience: {
      id: 'audience-1',
      type: LearningAudienceType.DutyType,
      source_id: '1',
      tenant_id: null,
      importance: LearningImportance.Essential,
      stage: LearningStage.BeforeStart,
      order: 0,
      label: 'Pareigybės tipas: Studentų atstovai',
    },
  },
});
