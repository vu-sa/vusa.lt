import preview from '#storybook/preview';
import { tenants, text } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { KnowledgeSectionKind } from '@/Types/enums';

import LearningSectionsSheet from './LearningSectionsSheet.vue';

const shared = { date: null, tenant_id: null, tenant: null, canUpdate: true, canDelete: true };

const sections = [
  { ...shared, id: 'section-1', kind: KnowledgeSectionKind.Topic, title: text('Savivalda', 'Governance'), description: text('Kaip veikia universitetas.'), order: 0, itemsCount: 6 },
  { ...shared, id: 'section-2', kind: KnowledgeSectionKind.Topic, title: text('Studijos', 'Studies'), description: text(), order: 1, itemsCount: 3 },
  { ...shared, id: 'section-3', kind: KnowledgeSectionKind.Collection, date: '2026-09-20', title: text('Rudens mokymai', 'Autumn training'), description: text(), order: 0, itemsCount: 4 },
];

/** Topics and collections: list, order and editing in one sheet. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(LearningSectionsSheet, 'Tvarkyti skiltis'),
  title: 'Admin/Learning and wiki/Learning sections form',
  component: LearningSectionsSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    sections,
    scopes: { create: { canTargetEverywhere: true, tenants }, update: { canTargetEverywhere: true, tenants } },
    canCreate: true,
    locale: 'lt',
  },
});

export default meta;

export const List = meta.story();

/** Opened from a section’s own page. */
export const EditOne = meta.story({ args: { editOnly: 'section-1' } });
