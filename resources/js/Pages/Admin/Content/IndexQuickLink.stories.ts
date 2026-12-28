import { expect, screen, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  quickLinkRows,
  quickLinkTrash,
  tenant,
} from '@/mocks/adminCollectionFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexQuickLink from './IndexQuickLink.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) =>
  state === 'trash' ? quickLinkTrash : state === 'empty' ? [] : quickLinkRows;

/**
 * Website editors use this collection to find and reorder a unit's quick links by language.
 * Open the quick link form to change a link's text or destination.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexQuickLink, {
    routeName: 'quickLinks.index',
    collection: 'quickLinks',
    entity: 'quickLink',
    states,
    initial: 'results',
    trashRows: quickLinkTrash,
    props: (state) => ({
      quickLinks: rows(state),
      tenant,
      tenants: [tenant],
      reorderTenants: state === 'reader' ? [] : [tenant],
      currentLang: 'lt',
      showDeleted: state === 'trash',
      deletedCount: quickLinkTrash.length,
    }),
  }),
  title: 'Admin/Content/Quick link list',
  component: IndexQuickLink as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });

export const Reorder = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByTestId('reorder-button'));
    const dialog = within(await screen.findByRole('dialog', { name: 'Keisti tvarką' }));
    await expect(await dialog.findByText(quickLinkRows[0]!.text)).toBeVisible();
  },
});

/** A link can be turned off for a while; it keeps its place in the order. */
export const TurnOff = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(
      (await canvas.findAllByRole('button', { name: 'Keisti būseną: Aktyvi' }))[0]!,
    );
    await userEvent.click(await screen.findByRole('menuitemradio', { name: 'Neaktyvi' }));
    await expect(
      (await canvas.findAllByRole('button', { name: 'Keisti būseną: Neaktyvi' })).length,
    ).toBeGreaterThan(0);
  },
});
