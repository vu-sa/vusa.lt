import { expect, userEvent, within, waitFor } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  institutionRows,
  institutionTrash,
  noMatchQuery,
  searchCollection,
  tenantScope,
  trashQuery,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexInstitution from './IndexInstitution.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
  trash: collectionStates.trash,
  attention: 'Reikia dėmesio',
  mineEmpty: 'Nėra priskirtų institucijų',
  followedEmpty: 'Nėra sekamų institucijų',
  archivedMerge: 'Prijungiama archyvuota institucija',
  twoUnits: 'Iš dviejų padalinių',
};

type State = keyof typeof states;

const twoUnits = institutionRows.map((row, index) =>
  index === 1 ? { ...row, tenant_id: 2, tenant_ids: [2], tenant_shortname: 'VU SA MIF' } : row,
);
const archivedMergeRows = institutionRows.map((row, index) =>
  index === 1 ? { ...row, is_active: false, is_archived: true } : row,
);
const rowsByState: Partial<Record<State, typeof institutionRows>> = {
  archivedMerge: archivedMergeRows,
  twoUnits,
};

/**
 * Staff and representatives use this admin collection to find institutions, check their activity and follow the ones they work with.
 * Use the public contacts directory to find published contact information.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexInstitution, {
    routeName: 'institutions.index',
    collection: 'institutions',
    entity: 'institution',
    states,
    initial: 'results',
    trashRows: institutionTrash,
    query: (state) => ({
      view: 'table',
      ...(state === 'noMatch' ? noMatchQuery : {}),
      ...(state === 'trash' ? trashQuery : {}),
      ...(state === 'attention' ? { attention: '1' } : {}),
      ...(state === 'mineEmpty' ? { mine: '1' } : {}),
      ...(state === 'followedEmpty' ? { followed: '1' } : {}),
      ...(state === 'archivedMerge' ? { is_archived: 'false,true' } : {}),
    }),
    props: (state) => ({
      defaultTenantShortnames:
        state === 'empty' || state === 'twoUnits' ? [] : tenantScope.defaultTenantShortnames,
      deletedCount: institutionTrash.length,
      followedInstitutionIds: state === 'followedEmpty' ? [] : [institutionRows[1]!.id],
      ownInstitutionIds: state === 'mineEmpty' ? [] : [institutionRows[2]!.id],
      attentionInstitutionIds: state === 'attention' ? [institutionRows[3]!.id] : null,
      publicMeetingTypeIds: [1],
    }),
    routes: (state) => ({
      'mergeCandidates.index': {
        data: [{ id: 'kept', label: '', warnings: ['archived', 'meetings_become_public'] }],
      },
      ...searchCollection(
        'institutions',
        rowsByState[state] ?? institutionRows,
        state,
        institutionTrash,
      ),
    }),
  }),
  title: 'Admin/Institutions/Institution list',
  component: IndexInstitution as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
export const Attention = meta.story({ args: { state: 'attention' } });
export const NoAssignedInstitutions = meta.story({ args: { state: 'mineEmpty' } });
export const NoFollowedInstitutions = meta.story({ args: { state: 'followedEmpty' } });

export const MergeInstitutions = meta.story({
  args: { state: 'archivedMerge' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement as HTMLElement);
    const checkboxes = await canvas.findAllByRole('checkbox', { name: /^Pažymėti$/ });
    await userEvent.click(checkboxes[0]!);
    await userEvent.click(checkboxes[1]!);
    await userEvent.click(canvas.getByRole('button', { name: 'Sujungti' }));
    const dialog = within(
      await within((canvasElement as HTMLElement).ownerDocument.body).findByRole('dialog'),
    );
    await expect(
      dialog.getByRole('button', { name: new RegExp(institutionRows[1]!.name_lt) }),
    ).toBeDisabled();
    await expect(dialog.getByRole('button', { name: /^Sujungti$/ })).toBeEnabled();
    await waitFor(() => expect(dialog.getByRole('alert')).toBeVisible());
    await expect(dialog.getByRole('alert').querySelectorAll('li')).toHaveLength(2);
  },
});

/** The selection bar says why the ticked institutions cannot be merged. */
export const MergeBlocked = meta.story({
  args: { state: 'twoUnits' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement as HTMLElement);
    for (const checkbox of await canvas.findAllByRole('checkbox', { name: /^Pažymėti$/ })) {
      await userEvent.click(checkbox);
    }

    await expect(canvas.getByRole('button', { name: 'Sujungti' })).toBeDisabled();
    await expect(
      canvas.getByText('Skirtingų padalinių institucijų sujungti negalima.'),
    ).toBeVisible();
  },
});
