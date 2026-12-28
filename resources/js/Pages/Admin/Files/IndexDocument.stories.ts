import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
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
  titlesReadOnly: 'SharePoint tik skaitomas',
  loading: collectionStates.loading,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  unavailable: 'SharePoint parinkiklis nepasiekiamas',
};

type State = keyof typeof states;
const isManager = (state: State) =>
  [
    'folders',
    'folderLoading',
    'removed',
    'unavailable',
    'titleEdit',
    'titleConflict',
    'titlesReadOnly',
  ].includes(state);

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
    readOnly: (state) => !isManager(state),
    props: (state) => {
      const managesArchive = isManager(state);
      return {
        defaultTenantShortnames: state === 'empty' ? [] : tenantScope.defaultTenantShortnames,
        importantContentTypes: ['Protokolas', 'Atmintinė'],
        titlesReadOnly: state === 'titlesReadOnly',
        abilities: {
          create: managesArchive,
          update: managesArchive,
          updateTenantShortnames: managesArchive ? null : [],
          updateInstitutionIds: [],
        },
        discovery: managesArchive
          ? {
              lastRunAt: state === 'unavailable' ? null : at(-2),
              counts: { pending: 1, removed: state === 'removed' ? 1 : 0 },
            }
          : null,
      };
    },
    query: (state) => {
      if (state === 'folders' || state === 'folderLoading') return { layout: 'folders' };
      if (state === 'removed') return { status: 'removed' };
      if (['unavailable', 'titleEdit', 'titleConflict', 'titlesReadOnly'].includes(state))
        return { layout: 'list' };
      if (state === 'preview') return { view: 'preview', item: documentRows[0]!.id };
      return state === 'noMatch' ? noMatchQuery : {};
    },
    sharedProps: (state) =>
      state === 'unavailable'
        ? { app: { ...defaultPageProps().app, url: 'http://www.vusa.test' } }
        : {},
    routes: (state) => ({
      ...searchCollection('documents', documentRows, state),
      ...documentFolderRoutes(
        state === 'folderLoading'
          ? 'pending'
          : state === 'removed' || state === 'titleConflict' || state === 'titlesReadOnly'
            ? state
            : 'ready',
      ),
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
  const pencil = file.querySelector<HTMLElement>('[data-action="title"]');
  if (pencil) {
    await userEvent.click(pencil);
  } else {
    await userEvent.click(file.querySelector<HTMLElement>('[data-testid^="record-overflow-"]')!);
    await userEvent.click(await screen.findByText('Keisti pavadinimą'));
  }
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
    await expect(
      await within(canvasElement).findByText('Skaityklų tarybos protokolas'),
    ).toBeVisible();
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

export const TitlesReadOnly = meta.story({
  args: { state: 'titlesReadOnly' },
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await expect(
      await within(canvasElement).findByText(/SharePoint čia tik skaitomas/),
    ).toBeVisible();
    await within(canvasElement).findByText('skaityklu-protokolas.pdf');
    await expect(canvasElement.querySelector('[data-action="title"]')).toBeNull();
  },
});

const fits = (element: HTMLElement) => element.scrollWidth <= element.clientWidth;

/** Neither the row buttons nor the menu's longest label may be cut off. */
async function expectActionsFit(canvasElement: HTMLElement) {
  await within(canvasElement).findByText('skaityklu-protokolas.pdf');
  const file = canvasElement.querySelector<HTMLElement>('[data-slot="document-file"]')!;
  const row = file.getBoundingClientRect();
  await waitFor(async () => {
    const cell = file.querySelector<HTMLElement>('[data-slot="collection-row-actions"]')!;
    await expect(cell.getBoundingClientRect().right).toBeLessThanOrEqual(row.right);
    for (const button of cell.querySelectorAll<HTMLElement>('[data-action], [data-action] span'))
      await expect(fits(button)).toBe(true);
  });

  const trigger = [...file.querySelectorAll<HTMLElement>('[data-testid^="record-overflow-"]')].find(
    (element) => element.offsetWidth > 0,
  )!;
  await userEvent.click(trigger);
  const longest = await screen.findByText('Atidaryti vusa.lt nuorodą');
  const panel = longest.closest<HTMLElement>('[role="menu"], [role="dialog"]')!;
  await waitFor(async () => {
    await expect(panel.getBoundingClientRect().left).toBeGreaterThanOrEqual(0);
    await expect(panel.getBoundingClientRect().right).toBeLessThanOrEqual(window.innerWidth);
  });
  await expect(fits(panel)).toBe(true);
  for (const item of panel.querySelectorAll<HTMLElement>('[data-action]'))
    await expect(fits(item)).toBe(true);
  await userEvent.keyboard('{Escape}');
  await waitFor(() => expect(panel).not.toBeInTheDocument());
}

export const ActionsFit = meta.story({
  args: { state: 'titleEdit' },
  tags: ['variant'],
  globals: { viewport: { value: 'laptop', isRotated: false } },
  play: async ({ canvasElement }) => {
    if (!inDocsFrame()) await expectActionsFit(canvasElement);
  },
});

export const ActionsFitTablet = meta.story({
  args: { state: 'titleEdit' },
  tags: ['variant'],
  globals: { viewport: { value: 'tablet', isRotated: false } },
  play: async ({ canvasElement }) => {
    if (!inDocsFrame()) await expectActionsFit(canvasElement);
  },
});

export const ActionsFitPhone = meta.story({
  ...phoneStory,
  args: { state: 'titleEdit' },
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (!inDocsFrame()) await expectActionsFit(canvasElement);
  },
});
