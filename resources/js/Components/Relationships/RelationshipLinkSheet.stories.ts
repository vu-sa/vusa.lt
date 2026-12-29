import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { relationshipSetUp } from '@/mocks/agendaHandoffFixtures';
import { institutionTypes, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { InstitutionRelationKind } from '@/Types/enums';

import RelationshipLinkSheet from './RelationshipLinkSheet.vue';

/** Relates two institutions, or two institution types. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(RelationshipLinkSheet, 'Susieti'),
  title: 'Admin/Institutions/Relationship link',
  component: RelationshipLinkSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    subject: 'institution',
    recordId: 'inst-1',
    recordName: 'MIF taryba',
    link: null,
    kinds: [
      { value: InstitutionRelationKind.Related, label: 'Susijusi' },
      { value: InstitutionRelationKind.Oversees, label: 'Kuruoja' },
    ],
  },
});

export default meta;

export const Institutions = meta.story();

export const EditInstitutions = meta.story({
  args: {
    link: {
      id: 1,
      other: { id: 'inst-2', name: 'VU Senatas', is_active: true },
      direction: 'outgoing',
      kind: InstitutionRelationKind.Related,
      kind_label: 'Susijusi',
      mutual: true,
      ...timestamps,
    },
  },
});

export const Types = meta.story({
  args: {
    subject: 'type',
    recordId: '2',
    recordName: 'Fakulteto taryba',
    typeOptions: institutionTypes.map((type) => ({
      id: String(type.id),
      name: type.title,
      parent_id: type.parent_id === null ? null : String(type.parent_id),
    })),
  },
});

/** The callout rewrites itself with every choice. */
export const SentenceFollowsChoices = Types.extend({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await openOverlay({ canvasElement });

    const callout = await screen.findByTestId('relationship-callout');
    const before = callout.textContent;
    await userEvent.click(screen.getByTestId('relationship-scope-main_to_units'));
    await waitFor(() => expect(callout.textContent).not.toBe(before));
    await expect(callout).toHaveTextContent('Centrinio biuro');
  },
});

/** Accepted items go on to the body that sees the other one, for the picked positions only. */
export const PassesAgendaItems = meta.story({ args: relationshipSetUp });
