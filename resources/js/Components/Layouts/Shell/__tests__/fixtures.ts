import type { AdminSection, AdminWorkspace } from '@/Composables/useAdminNavigation';

export const section = (key: string, routeName: string): AdminSection => ({
  key,
  label: `shell.sections.${key}`,
  routeName,
  routeParams: {},
  entityType: null,
  description: key === 'apzvalga' ? null : `shell.section_descriptions.${key}`,
  collectionActions: [],
  matches: [routeName],
});

type MenuEntry = AdminWorkspace['menu'][number];

export const menuEntry = (
  key: string,
  sections: string[],
  extra: Partial<MenuEntry> = {},
): MenuEntry => ({
  key,
  label: `shell.sections.${key}`,
  startsGroup: false,
  featured: false,
  sections,
  ...extra,
});

export const workspace = (
  key: string,
  sections: AdminSection[],
  createActions: AdminWorkspace['createActions'] = [],
  menu: MenuEntry[] = sections.map((item) => menuEntry(item.key, [item.key])),
): AdminWorkspace => ({
  key,
  label: `shell.workspaces.${key}.title`,
  description: `shell.workspaces.${key}.description`,
  experimental: false,
  sections,
  menu,
  createActions,
});

export const pradzia = workspace('pradzia', [
  section('apzvalga', 'dashboard'),
  section('uzduotys', 'tasks.index'),
  section('atsakomybes', 'profile.roles'),
]);

export const atstovavimas = workspace('atstovavimas', [
  section('apzvalga', 'dashboard.atstovavimas'),
  section('posedziai', 'meetings.index'),
]);

export const rezervacijos = workspace(
  'rezervacijos',
  [section('apzvalga', 'dashboard.reservations'), section('rezervacijos', 'reservations.index')],
  [],
  [
    menuEntry('apzvalga', ['apzvalga'], { featured: true }),
    menuEntry('rezervacijos', ['rezervacijos'], { featured: true }),
  ],
);

export const svetaine = workspace(
  'svetaine',
  ['puslapiai', 'naujienos', 'kalendorius', 'baneriai', 'dokumentai', 'darbotvarkes_klausimai'].map(
    (key) => section(key, `${key}.index`),
  ),
);

export const workspaces = [pradzia, atstovavimas, rezervacijos, svetaine];

/** One entry named after its first page, one named on its own. */
export const grouped = workspace(
  'atstovavimas',
  [
    section('apzvalga', 'dashboard.atstovavimas'),
    section('posedziai', 'meetings.index'),
    section('darbotvarkes_klausimai', 'agendaItems.index'),
    section('padaliniu_apzvalga', 'dashboard.atstovavimas.padaliniai'),
    section('statistika', 'dashboard.atstovavimas.statistika'),
  ],
  [],
  [
    menuEntry('apzvalga', ['apzvalga'], { featured: true }),
    menuEntry('posedziai', ['posedziai', 'darbotvarkes_klausimai'], { startsGroup: true }),
    menuEntry('stebesena', ['padaliniu_apzvalga', 'statistika'], {
      label: 'shell.menu.stebesena',
      startsGroup: true,
      featured: true,
    }),
  ],
);
