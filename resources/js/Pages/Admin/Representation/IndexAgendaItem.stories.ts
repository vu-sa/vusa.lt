import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  agendaRows,
  collectionStates,
  collectionStory,
  searchCollection,
  tenantScope,
} from '@/mocks/adminCollectionFixtures';
import { studentRequestTemplate } from '@/mocks/agendaTemplates';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexAgendaItem from './IndexAgendaItem.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
};

type State = keyof typeof states;

/**
 * Representatives use this admin collection to find agenda items across meetings.
 * Open a meeting record to work through the agenda for one sitting.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexAgendaItem, {
    routeName: 'agendaItems.index',
    collection: 'agenda_items',
    entity: 'meeting',
    states,
    initial: 'results',
    props: (state) => ({
      defaultTenantShortnames: state === 'empty' ? [] : tenantScope.defaultTenantShortnames,
      agendaTemplates: [studentRequestTemplate],
      institutionTypes: [
        { id: 1, title: 'Studijų programos komitetas', templates: [studentRequestTemplate.key] },
      ],
    }),
    routes: (state) => ({
      ...searchCollection('agenda_items', agendaRows, state),
      '/mock/agendaItems.update': () => ({ data: null }),
    }),
  }),
  title: 'Admin/Meetings/Agenda item list',
  component: IndexAgendaItem as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });

const applyTemplate = async ({ canvasElement }: { canvasElement: HTMLElement }) => {
  if (inDocsFrame()) return;
  const boxes = await waitFor(() => {
    const found = [...canvasElement.querySelectorAll<HTMLElement>('main [role=checkbox]')];
    const rows = found.filter((box) => box.getAttribute('aria-label') !== null);
    if (rows.length < 2) throw new Error('No rows to select yet');
    return rows;
  });
  await userEvent.click(boxes.at(-1)!);
  await userEvent.click(boxes.at(-2)!);
  await userEvent.click(await screen.findByRole('button', { name: 'Pritaikyti šabloną' }));

  const sheet = await screen.findByRole('dialog', { name: 'Studento prašymas' });
  await waitFor(() => expect(within(sheet).getByText('1 / 2')).toBeVisible());
};

/** Selected items are given a template one by one; the ones skipped or not reached stay as they were. */
export const ApplyingTemplate = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;
    await applyTemplate(context);
    const sheet = within(screen.getByRole('dialog'));
    await expect(sheet.getByTestId('apply-template-save')).toBeDisabled();
    await userEvent.selectOptions(sheet.getByLabelText(/Ko prašoma/), 'other');
    await userEvent.click(sheet.getByTestId('apply-template-save'));
    await waitFor(() => expect(sheet.getByText('2 / 2')).toBeVisible());
    await expect(sheet.getByLabelText(/Ko prašoma/)).toHaveValue('');
  },
});

export const ApplyingTemplatePhone = meta.story({
  ...phoneStory,
  tags: ['variant'],
  play: applyTemplate,
});
