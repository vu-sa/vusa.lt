import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  calendarEvents,
  calendarTypes,
  directorySearchRoutes,
  directoryTenants,
  withDirectorySettings,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { CALENDAR_COLLECTION } from '@/Search/public/calendar';

import CalendarEventList from './CalendarEventList.vue';

type State = 'upcoming' | 'past' | 'remote' | 'loading' | 'empty';
const page = publicPage({
  component: 'Public/CalendarEventList',
  path: 'lt/kalendorius',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Visitors use the public calendar to find upcoming or past events and subscribe to the calendar.
 * Open an event to see its details and registration options.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Calendar/Event list',
  component: CalendarEventList as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: {
    state: { control: 'inline-radio', options: ['upcoming', 'past', 'remote', 'loading', 'empty'] },
  },
  args: { state: 'upcoming' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(CalendarEventList, {
      props: ({ state }) => {
        const rows = {
          past: [calendarEvents.meetingLinked.row, calendarEvents.past.row],
          remote: [calendarEvents.live.row],
          empty: [],
          upcoming: [
            calendarEvents.live.row,
            calendarEvents.upcoming.row,
            calendarEvents.noImage.row,
            calendarEvents.multiDay.row,
          ],
        };
        const data = rows[state === 'loading' ? 'upcoming' : state];
        return {
          activeTab: state === 'past' ? 'past' : 'upcoming',
          allEventTypes: calendarTypes,
          allTenants: directoryTenants,
          events: {
            data,
            total: data.length,
            current_page: 1,
            last_page: 1,
            per_page: 20,
            path: '/lt/kalendorius',
            links: [],
          },
        };
      },
      apiRoutes: ({ state }) => directorySearchRoutes(CALENDAR_COLLECTION, state === 'loading'),
    }),
    ({ state }) => ({
      query: {
        q: state === 'empty' ? 'Povandeniniai šachmatai' : '',
        tab: '',
        remote: state === 'remote' ? '1' : '',
      },
      storage: { 'vusa-show-filters-expanded': state === 'remote' },
    }),
  ),
});

export default meta;

export const Upcoming = meta.story();
Upcoming.test('skips the event image link when tabbing into a card', async ({ canvasElement }) => {
  if (inDocsFrame()) return;

  const card = (await within(canvasElement).findAllByRole('article'))[0]!;
  const title = within(card).getByRole('heading', { level: 2 });
  const image = card.querySelector<HTMLAnchorElement>('a[aria-hidden="true"]');
  await expect(image).toHaveAttribute('tabindex', '-1');

  const link = within(title).getByRole('link');
  link.focus();
  await userEvent.tab({ shift: true });
  await expect(image).not.toHaveFocus();
});
export const Past = meta.story({ args: { state: 'past' } });
export const RemoteOnly = meta.story({ args: { state: 'remote' } });
RemoteOnly.test(
  'reports the remote filter as pressed until it is cleared',
  async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const button = await canvas.findByRole('button', { name: 'Tik nuotoliniai' });
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await expect(canvas.getByRole('status')).toBeInTheDocument();

    button.focus();
    await userEvent.keyboard(' ');
    await expect(button).toHaveAttribute('aria-pressed', 'false');
    await expect(canvas.getByRole('status')).toBeInTheDocument();
  },
);
export const Loading = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const SyncModal = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Sinchronizuoti' }));
    const dialog = await screen.findByRole('dialog', {
      name: 'Kalendoriaus sinchronizavimo instrukcija',
    });
    await waitFor(() => expect(dialog).toBeVisible());
  },
});
export const Phone = meta.story({ ...phoneStory });
