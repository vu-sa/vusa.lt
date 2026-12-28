import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';
import { dayAt } from '@/Pages/Admin/recordPageFixtures';

import ShowMyRoles from './ShowMyRoles.vue';

/** Full "Mano atsakomybės ir pareigybės" page showing active, upcoming, ended duties and access history. */
const meta = preview.meta({
  title: 'Admin/Home and account/My roles',
  component: ShowMyRoles,
  tags: ['!autodocs'],
  globals: { surface: 'admin' },
  decorators: [
    withPageProps({
      app: { env: 'local', path: 'mano/profile/roles', url: 'https://www.vusa.test' },
      auth: {
        user: {
          id: 'u1',
          name: 'Ona Onaitė',
          pronouns: { lt: 'ji/jos', en: 'she/her' },
        },
        can: { index: {}, create: {}, forceDelete: {} },
      },
      adminNavigation: {
        workspaces: [
          {
            key: 'atstovavimas',
            label: 'shell.workspaces.atstovavimas.title',
            sections: [
              {
                key: 'institucijos',
                label: 'shell.sections.institucijos',
                routeName: 'institutions.index',
                routeParams: {},
              },
              {
                key: 'posedziai',
                label: 'shell.sections.posedziai',
                routeName: 'meetings.index',
                routeParams: {},
              },
              {
                key: 'problemos',
                label: 'shell.sections.problemos',
                routeName: 'problems.index',
                routeParams: {},
              },
            ],
          },
          {
            key: 'organizacija',
            label: 'shell.workspaces.organizacija.title',
            sections: [
              {
                key: 'nariai',
                label: 'shell.sections.nariai',
                routeName: 'users.index',
                routeParams: {},
              },
              {
                key: 'pareigybes',
                label: 'shell.sections.pareigybes',
                routeName: 'duties.index',
                routeParams: {},
              },
            ],
          },
        ],
      },
    }),
  ],
  args: {
    access: {
      isSuperAdmin: false,
      directRoles: ['Svetainės redaktorius'],
      current: [
        {
          id: 'cur-1',
          dutyName: 'Studentų atstovų koordinatorius',
          useOriginalDutyName: false,
          dutyHref: '/mano/duties/1',
          institutionName: 'VU SA MIF',
          institutionIsActive: true,
          institutionHref: '/mano/institutions/1',
          tenant: 'VU SA MIF',
          representsTenant: null,
          startDate: dayAt(-550),
          endDate: null,
          isExOfficio: false,
          roles: [
            {
              title: 'Koordinuoti studentų (-čių) atstovus (-es) padalinyje',
              description:
                'Koordinuoja padalinio studentų atstovus, tvirtina institucijų veiklą ir tvarko padalinio problemas.',
            },
          ],
        },
        {
          id: 'cur-2',
          dutyName: 'Tarybos narys',
          useOriginalDutyName: false,
          dutyHref: '/mano/duties/2',
          institutionName: 'VU MIF taryba',
          institutionIsActive: true,
          institutionHref: '/mano/institutions/2',
          tenant: 'VU SA MIF',
          representsTenant: 'VU SA ChGF',
          startDate: dayAt(-90),
          endDate: dayAt(180),
          isExOfficio: true,
          roles: [],
        },
      ],
      upcoming: [
        {
          id: 'upc-1',
          dutyName: 'Komiteto narys',
          useOriginalDutyName: false,
          dutyHref: '/mano/duties/3',
          institutionName: 'VU Senato studijų komitetas',
          institutionIsActive: true,
          institutionHref: '/mano/institutions/3',
          tenant: 'VU SA',
          representsTenant: null,
          startDate: dayAt(30),
          endDate: dayAt(395),
          isExOfficio: false,
          roles: [
            {
              title: 'Studentų atstovas',
              description: 'Atstovauja studentams komiteto posėdžiuose.',
            },
          ],
        },
      ],
      ended: [
        {
          id: 'end-1',
          dutyName: 'Kuratorius',
          useOriginalDutyName: false,
          dutyHref: null,
          institutionName: 'MIF kuratorių programa',
          institutionIsActive: false,
          institutionHref: null,
          tenant: 'VU SA MIF',
          representsTenant: null,
          startDate: dayAt(-370),
          endDate: dayAt(-6),
          isExOfficio: false,
          roles: [
            {
              title: 'Kuratorius',
              description: 'Padeda pirmakursiams įsilieti į universiteto gyvenimą.',
            },
          ],
        },
      ],
      history: [
        {
          kind: 'started',
          dutyName: 'Tarybos narys',
          useOriginalDutyName: false,
          institutionName: 'VU MIF taryba',
          date: dayAt(-90),
          effectiveOn: dayAt(-90),
          isExOfficio: true,
        },
        {
          kind: 'ended',
          dutyName: 'Kuratorius',
          useOriginalDutyName: false,
          institutionName: 'MIF kuratorių programa',
          date: dayAt(-6),
          effectiveOn: dayAt(-5),
          isExOfficio: false,
        },
      ],
    },
  },
});

export default meta;

export const Default = meta.story();
