import { trans } from 'laravel-vue-i18n';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  databaseCollection,
  dutyRows,
  dutyTrash,
  dutyTypeOptions,
  paginated,
} from '@/mocks/adminCollectionFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexDuty from './IndexDuty.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) =>
  state === 'trash' ? dutyTrash : state === 'empty' ? [] : dutyRows(state !== 'reader');

/**
 * Staff use this collection to find duties across institutions, spot vacant seats and merge duplicate duties.
 * Open a duty record to manage its holders, quotas and responsibilities.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexDuty, {
    routeName: 'duties.index',
    collection: 'duties',
    entity: 'duty',
    states,
    initial: 'results',
    trashRows: dutyTrash,
    props: (state) => ({
      duties: paginated(rows(state)),
      deletedCount: dutyTrash.length,
      showDeleted: state === 'trash',
      dutyTypes: dutyTypeOptions,
      mergePreset: null,
    }),
    routes: (state) => ({
      ...databaseCollection('duties', rows(state), (row) => ({
        is_archived: row.is_active ? '0' : '1',
        duty_type_id: row.types?.map((type) => String(type.id)) ?? ['none'],
      })),
      '/mock/api.v1.admin.duties.memberTerms': () => ({
        data: [
          {
            id: 'user-1',
            name: 'Ieva Petrauskaitė',
            profile_photo_path: null,
            profile_photo_focal_point: null,
            start_date: '2026-07-01',
            end_date: null,
          },
          {
            id: 'user-2',
            name: 'Jonas Kazlauskas',
            profile_photo_path: null,
            profile_photo_focal_point: null,
            start_date: '2024-07-01',
            end_date: '2025-06-30',
          },
        ],
      }),
    }),
  }),
  title: 'Admin/People/Duty list',
  component: IndexDuty as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const DutyTypesColumn = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const table = canvas.getByRole('radio', { name: trans('Lentelė') });
    const wasTable = table.getAttribute('aria-checked') === 'true';
    await userEvent.click(table);
    const headers = within(await canvas.findByRole('table'));
    const name = trans('types.dutyType.title');
    const columns = await canvas.findByRole('button', { name: trans('Stulpeliai') });
    await userEvent.click(columns);
    const picker = within(canvasElement.ownerDocument.body);
    const option = await picker.findByRole('menuitemcheckbox', { name });
    const wasVisible = option.getAttribute('aria-checked') === 'true';
    if (wasVisible) {
      await userEvent.click(option);
      await waitFor(() => expect(option).toHaveAttribute('aria-checked', 'false'));
    }
    await userEvent.click(option);
    await waitFor(() => expect(option).toHaveAttribute('aria-checked', 'true'));
    await userEvent.keyboard('{Escape}');
    await expect(await headers.findByRole('columnheader', { name })).toBeVisible();

    // A closing menu releases the page a moment later.
    const menuClosed = () =>
      waitFor(() => expect(getComputedStyle(columns).pointerEvents).not.toBe('none'));
    await menuClosed();
    if (!wasVisible) {
      await userEvent.click(columns);
      await userEvent.click(await picker.findByRole('menuitemcheckbox', { name }));
      await userEvent.keyboard('{Escape}');
      await menuClosed();
    }
    if (!wasTable) await userEvent.click(canvas.getByRole('radio', { name: trans('Eilutės') }));
  },
});
export const Phone = meta.story({ ...phoneStory });
