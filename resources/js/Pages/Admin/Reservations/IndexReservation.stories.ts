import { trans } from 'laravel-vue-i18n';
import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  cartFixture,
  collectionStates,
  collectionStory,
  databaseCollection,
  managedReservationScope,
  noMatchQuery,
  paginated,
  reservationRows,
} from '@/mocks/adminCollectionFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexReservation from './IndexReservation.vue';

const states = {
  results: collectionStates.results,
  loading: 'Atnaujinama',
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  member: 'Dalyvis',
};

type State = keyof typeof states;

/**
 * Borrowers and unit managers use this admin collection to find equipment requests they can access.
 * Open a reservation record to review individual items or act on one request.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexReservation, {
    routeName: 'reservations.index',
    collection: 'reservations',
    entity: 'reservation',
    states,
    initial: 'results',
    rememberedSort: 'start_time:asc',
    query: (state) => (state === 'noMatch' ? noMatchQuery : {}),
    props: (state) => ({
      reservations: paginated(
        state === 'empty' || state === 'noMatch' ? [] : reservationRows(state !== 'member'),
      ),
      managesResources: state !== 'member',
      onlyOwn: state === 'member',
      filters: [],
      sorting: [],
      reservationCart: state === 'member' ? null : cartFixture,
    }),
    sharedProps: (state) => ({ reservationCart: state === 'member' ? null : cartFixture }),
    routes: (state) =>
      databaseCollection(
        'reservations',
        state === 'loading'
          ? 'pending'
          : state === 'empty'
            ? []
            : reservationRows(state !== 'member'),
        (row) => {
          const now = Date.now();
          const staleCutoff = new Date(now);
          staleCutoff.setDate(staleCutoff.getDate() - 14);
          const periods = new Set(
            row.resources.flatMap(({ pivot }) => {
              if (!['created', 'reserved', 'lent'].includes(pivot.state)) return [];

              const end = pivot.end_time ? Date.parse(pivot.end_time) : Infinity;
              return [end >= now ? 'open' : end >= staleCutoff.getTime() ? 'late' : 'stale'];
            }),
          );

          return {
            state: [...new Set(row.resources.map((resource) => resource.pivot.state))],
            scope: managedReservationScope(row),
            overdue: periods.has('late') || periods.has('stale') ? '1' : [],
            period: [...periods],
          };
        },
      ),
  }),
  title: 'Admin/Reservations/Reservation list',
  component: IndexReservation as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Refreshing = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Member = meta.story({ args: { state: 'member' } });
/** Ticking reservations offers merging next to the decisions. */
export const MergeSelection = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const rows = (await canvas.findAllByRole('checkbox')).filter(
      (box) => !box.closest('thead') && !box.hasAttribute('disabled'),
    );
    await userEvent.click(rows[0]!);
    await userEvent.click(rows[1]!);
    await expect(await canvas.findByRole('button', { name: trans('common.merge') })).toBeVisible();
  },
});
export const Phone = meta.story({
  ...phoneStory,
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const titleBand = canvasElement.querySelector<HTMLElement>(
      '[data-slot="collection-title-band"]',
    )!;
    const create = within(titleBand).getByRole('link', {
      name: `Tęsti rezervaciją (${cartFixture.items.length})`,
    });
    const label = within(create).getByText(/Tęsti rezervaciją/);
    await expect(label.getBoundingClientRect().width).toBeGreaterThan(1);
    await expect(create.querySelector('.lucide-arrow-right')).not.toBeNull();
  },
});
