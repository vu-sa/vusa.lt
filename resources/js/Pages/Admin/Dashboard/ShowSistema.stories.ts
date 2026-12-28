import type { Component } from 'vue';

import preview from '#storybook/preview';
import { at } from '@/mocks/adminCollectionFixtures';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowSistema from './ShowSistema.vue';

type State = 'attention' | 'empty';

/**
 * Platform operators open this overview to review incoming support requests, check platform health and jump to system tools.
 * Use the settings page to configure application options.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'dashboard.sistema' }),
  title: 'Admin/System/System overview',
  component: ShowSistema as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['attention', 'empty'] } },
  args: { state: 'attention' },
  render: renderPage<{ state: State }>(ShowSistema, {
    props: ({ state }) =>
      state === 'empty'
        ? {
            canSeeRequests: true,
            canSeeRoles: true,
            counts: { queuedMail: 0, futureDutyHolders: 0 },
            newRequests: [],
            problems: [],
          }
        : {
            canSeeRequests: true,
            canSeeRoles: true,
            counts: { queuedMail: 12, futureDutyHolders: 6 },
            newRequests: [
              {
                id: 'req-1',
                title: 'Nepavyksta pridėti naujo SPK atstovo prie posėdžio',
                reporter: 'Ieva Petrauskaitė',
                created_at: at(-0.15),
              },
              {
                id: 'req-2',
                title: 'Prašymas pakeisti padalinio el. pašto adresą',
                reporter: 'Jonas Kazlauskas',
                created_at: at(-1),
              },
              {
                id: 'req-3',
                title: 'Nerodomas įkeltas protokolo failas',
                reporter: 'Miglė Jankauskaitė',
                created_at: at(-3),
              },
            ],
            problems: [
              { check: 'mail', status: 'warning' },
              { check: 'typesense', status: 'error' },
              { check: 'key_expiry', status: 'warning' },
            ],
          },
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
