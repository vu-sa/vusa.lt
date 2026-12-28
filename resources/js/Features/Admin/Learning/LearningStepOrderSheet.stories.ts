import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { openOverlay, overlayStory } from '@/mocks/overlayStory';
import {
  LearningAudienceType,
  LearningImportance,
  LearningStage,
  LearningStepArea,
  LearningStepKind,
} from '@/Types/enums';

import LearningStepOrderSheet from './LearningStepOrderSheet.vue';

const step = (
  id: string,
  title: string,
  stage: LearningStage | null,
  area = LearningStepArea.Representation,
  kind = LearningStepKind.Action,
) => ({
  id,
  title,
  kind,
  area,
  order: 0,
  isActive: true,
  canUpdate: true,
  audienceTypes: [LearningAudienceType.Everyone],
  audiences: [
    {
      id: `audience-${id}`,
      type: LearningAudienceType.Everyone,
      label: 'Visi',
      importance: LearningImportance.Essential,
      stage,
    },
  ],
});

/** The order of the learning path's steps, in the groups the path shows. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(LearningStepOrderSheet, 'Keisti tvarką'),
  title: 'Admin/Learning and wiki/Learning step order',
  component: LearningStepOrderSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    steps: [
      step('install', 'Įsidiek programėlę', LearningStage.BeforeStart, LearningStepArea.Platform),
      step(
        'notify',
        'Pasirink, kaip gauti pranešimus',
        LearningStage.BeforeStart,
        LearningStepArea.Platform,
      ),
      step('coordinator', 'Susitik su koordinatoriumi', LearningStage.BeforeStart),
      step('rules', 'Perskaityk nuostatus', LearningStage.BeforeStart),
      step(
        'prep',
        'Peržiūrėk darbotvarkę',
        null,
        LearningStepArea.Representation,
        LearningStepKind.MeetingPrep,
      ),
    ],
  },
});

export default meta;

export const Default = meta.story();

/** Saving waits until something moved; the arrows work without dragging. */
export const Moved = meta.story({
  play: async (context) => {
    await openOverlay(context);
    const sheet = within(await within(document.body).findByRole('dialog'));
    const group = document.querySelector<HTMLElement>('[data-group="setup"]')!;
    await userEvent.click(within(group).getAllByTestId('move-down')[0]!);
    await expect(group.querySelector('li')).toHaveTextContent('Pasirink, kaip gauti pranešimus');
    await expect(sheet.getByRole('button', { name: /Išsaugoti tvarką/ })).toBeEnabled();
  },
});
