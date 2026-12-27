import { expect, screen, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  at,
  collectionStates,
  collectionStory,
  documentFolderRoutes,
  documentRows,
  noMatchQuery,
  searchCollection,
  tenantScope,
} from '@/mocks/adminCollectionFixtures';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexDocument from './IndexDocument.vue';

const states = {
  results: 'Paskelbtas archyvas',
  preview: 'Dokumento peržiūra',
  folders: 'Aplankai',
  folderLoading: 'Įkeliami aplankai',
  removed: 'Pašalinti iš SharePoint',
  titleEdit: 'Pavadinimo redagavimas',
  titleConflict: 'Pavadinimo konfliktas',
  loading: collectionStates.loading,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  unavailable: 'SharePoint parinkiklis nepasiekiamas',
};

type State = keyof typeof states;
const isManager = (state: State) => ['folders', 'folderLoading', 'removed', 'unavailable', 'titleEdit', 'titleConflict'].includes(state);

/**
 * Staff use the admin document archive to search indexed documents or browse SharePoint folders.
 * Use the file manager for files uploaded directly to the site.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexDocument, {
    routeName: 'documents.index',
    collection: 'documents',
    entity: 'document',
    states,
    initial: 'results',
    readOnly: state => !isManager(state),
    props: (state) => {
      const managesArchive = isManager(state);
      return {
        defaultTenantShortnames: state === 'empty' ? [] : tenantScope.defaultTenantShortnames,
        importantContentTypes: ['Protokolas', 'Atmintinė'],
        abilities: { create: managesArchive, update: managesArchive, updateTenantShortnames: managesArchive ? null : [], updateInstitutionIds: [] },
        discovery: managesArchive
          ? { lastRunAt: state === 'unavailable' ? null : at(-2), counts: { pending: 1, removed: state === 'removed' ? 1 : 0 } }
          : null,
      };
    },
    query: (state) => {
      if (state === 'folders' || state === 'folderLoading') return { layout: 'folders' };
      if (state === 'removed') return { status: 'removed' };
      if (['unavailable', 'titleEdit', 'titleConflict'].includes(state)) return { layout: 'list' };
      if (state === 'preview') return { view: 'preview', item: documentRows[0]!.id };
      return state === 'noMatch' ? noMatchQuery : {};
    },
    sharedProps: state => state === 'unavailable' ? { app: { ...defaultPageProps().app, url: 'http://www.vusa.test' } } : {},
    routes: state => ({
      ...searchCollection('documents', documentRows, state),
      ...documentFolderRoutes(state === 'folderLoading' ? 'pending' : state === 'removed' || state === 'titleConflict' ? state : 'ready'),
    }),
  }),
  title: 'Admin/Files/Document list',
  component: IndexDocument as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Archive = meta.story();
export const ArchivePreview = meta.story({
  args: { state: 'preview' },
  globals: { viewport: { value: 'desktop', isRotated: false } },
});
export const Folders = meta.story({
  args: { state: 'folders' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Ankstesnės redakcijos' }));
    await expect(await canvas.findByText('Ankstesnė skaityklų darbo tvarka')).toBeVisible();
  },
});
export const FolderLoading = meta.story({ args: { state: 'folderLoading' } });
export const RemovedFromSharePoint = meta.story({ args: { state: 'removed' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const PickerUnavailable = meta.story({ args: { state: 'unavailable' } });
export const Phone = meta.story({ ...phoneStory });

async function openTitleSheet(canvasElement: HTMLElement) {
  const file = canvasElement.querySelector<HTMLElement>('[data-slot="document-file"]')!;
  const trigger = file.querySelector<HTMLElement>('[data-testid^="record-overflow-"]')!;
  await userEvent.click(trigger);
  await userEvent.click(await screen.findByText('Keisti pavadinimą'));
  const sheet = within(await screen.findByRole('dialog', { name: 'Keisti pavadinimą' }));
  await sheet.findByRole('textbox');
  return sheet;
}

export const EditDocumentTitle = meta.story({
  args: { state: 'titleEdit' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await expect(await within(canvasElement).findByText('Inventorius / … / Ruduo')).toBeVisible();
    const sheet = await openTitleSheet(canvasElement);
    await expect(sheet.getAllByRole('textbox')).toHaveLength(1);
    await userEvent.clear(sheet.getByRole('textbox'));
    await userEvent.type(sheet.getByRole('textbox'), 'Skaityklų tarybos protokolas');
    await userEvent.click(sheet.getByRole('button', { name: 'Išsaugoti' }));
    await expect(await within(canvasElement).findByText('Skaityklų tarybos protokolas')).toBeVisible();
    await expect(within(canvasElement).getByText('skaityklu-protokolas.pdf')).toBeVisible();
  },
});

export const DocumentTitleConflict = meta.story({
  args: { state: 'titleConflict' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await within(canvasElement).findByText('skaityklu-protokolas.pdf');
    const sheet = await openTitleSheet(canvasElement);
    await userEvent.type(sheet.getByRole('textbox'), ' 2026');
    await userEvent.click(sheet.getByRole('button', { name: 'Išsaugoti' }));
    await expect(await sheet.findByText(/Failas pasikeitė/)).toBeVisible();
  },
});
