import { Calendar, FileText, Folder, Megaphone, Newspaper, Tags } from '@lucide/vue';

import preview from '#storybook/preview';

import NavigationTiles from './NavigationTiles.vue';

const svetaine = [
  {
    key: 'puslapiai',
    href: '#',
    label: 'Puslapiai',
    description: 'Svetainės tekstai ir jų struktūra',
    icon: FileText,
  },
  {
    key: 'naujienos',
    href: '#',
    label: 'Naujienos',
    description: 'Straipsniai ir pranešimai svetainėje',
    icon: Newspaper,
  },
  {
    key: 'kalendorius',
    href: '#',
    label: 'Kalendorius',
    description: 'Renginiai ir jų anonsai',
    icon: Calendar,
  },
  {
    key: 'baneriai',
    href: '#',
    label: 'Baneriai',
    description: 'Partnerių ir akcijų baneriai',
    icon: Megaphone,
  },
  { key: 'zymos', href: '#', label: 'Žymos', description: 'Naujienų ir turinio žymos', icon: Tags },
  {
    key: 'failai',
    href: '#',
    label: 'Failai',
    description: 'Nuotraukos ir svetainės failai',
    icon: Folder,
  },
];

/** Ruled destination grid used in All Sections, workspace overviews, and quick access. */
const meta = preview.meta({
  title: 'Admin UI/Shell/Navigation tiles',
  component: NavigationTiles,
  globals: { surface: 'admin' },
  argTypes: {
    columns: { control: 'inline-radio', options: [2, 3, 4] },
  },
  args: {
    items: svetaine.slice(0, 4),
    columns: 2,
  },
});

export default meta;

export const FullRows = meta.story();

/** Partial last row: rules stop at the last tile instead of running to the grid edge. */
export const PartialLastRow = meta.story({
  args: { items: svetaine.slice(0, 5) },
});

export const ThreeColumns = meta.story({
  args: { items: svetaine.slice(0, 5), columns: 3 },
});

export const LabelOnly = meta.story({
  args: { items: svetaine.slice(0, 3).map(({ description: _description, ...item }) => item) },
});
