import type { Component } from 'vue';

import preview from '#storybook/preview';
import { at, dayAt } from '@/mocks/adminCollectionFixtures';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowOrganizacija from './ShowOrganizacija.vue';

type State = 'populated' | 'empty';

/**
 * Organisation administrators open this overview to catch ending duty terms, see units missing a rep coordinator and jump into people or duties.
 * Use the member or duty list to search and filter individual records.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'dashboard.organizacija' }),
  title: 'Admin/System/Organisation overview',
  component: ShowOrganizacija as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowOrganizacija, {
    props: ({ state }) =>
      state === 'empty'
        ? {
            canSeeDuties: true,
            counts: { emptyDuties: 0 },
            endingTerms: [],
            coordinatorGaps: [],
            recentlyEdited: [],
          }
        : {
            canSeeDuties: true,
            counts: { emptyDuties: 7 },
            endingTerms: [
              {
                id: 'term-1',
                duty_id: 'duty-1',
                duty: 'Studentų atstovas MIF taryboje',
                user: 'Ieva Petrauskaitė',
                pronouns: { lt: 'ji/jos' },
                use_original_duty_name: false,
                ends_on: dayAt(5),
              },
              {
                id: 'term-2',
                duty_id: 'duty-2',
                duty: 'Akademinio proceso koordinatorius',
                user: 'Jonas Kazlauskas',
                pronouns: { lt: 'jis/jo' },
                use_original_duty_name: false,
                ends_on: dayAt(14),
              },
              {
                id: 'term-3',
                duty_id: 'duty-3',
                duty: 'Bibliotekų tarybos narys',
                user: 'Miglė Jankauskaitė',
                pronouns: null,
                use_original_duty_name: true,
                ends_on: dayAt(24),
              },
            ],
            coordinatorGaps: [
              { id: 8, shortname: 'VU SA IF' },
              { id: 13, shortname: 'VU SA ŠA' },
            ],
            recentlyEdited: [
              {
                type: 'duty',
                id: 'duty-1',
                title: 'Studentų atstovas',
                href: '/mano/duties/duty-1',
                changed_at: at(-0.1),
              },
              {
                type: 'user',
                id: 'user-1',
                title: 'Ieva Petrauskaitė',
                href: '/mano/users/user-1',
                changed_at: at(-1),
              },
              {
                type: 'form',
                id: 'form-1',
                title: 'Studentų atstovų registracija',
                href: '/mano/forms/form-1',
                changed_at: at(-3),
              },
            ],
          },
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
