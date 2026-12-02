import { Calendar, Inbox } from '@lucide/vue';

import preview from '#storybook/preview';

import EmptyState from './EmptyState.vue';

const icons = {
  none: undefined,
  calendar: Calendar,
  inbox: Inbox,
};

/**
 * Empty and zero-results states for collections, cards, and inboxes.
 * Switch `mode` and copy in Controls to preview both teaching and filtered-empty states.
 */
const meta = preview.meta({
  title: 'Admin/Patterns/EmptyState',
  component: EmptyState,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    mode: { control: 'inline-radio', options: ['empty', 'no-results'] },
    icon: { control: 'select', options: Object.keys(icons), mapping: icons },
  },
  args: {
    mode: 'empty',
    title: 'Nėra sukurtų posėdžių',
    description: 'Užfiksuok savo institucijos posėdį, kad repai galėtų sužinoti darbotvarkę ir balsavimo rezultatus.',
    actionLabel: 'Naujas posėdis',
    docsLabel: 'Kaip pildyti posėdžio duomenis?',
    docsHref: 'https://vusa.lt/gidas/posedziai',
  },
});

export default meta;

export const FirstUseTeaching = meta.story();

export const FirstUseWithCustomIcon = meta.story({
  args: {
    mode: 'empty',
    title: 'Nėra aktyvių rezervacijų',
    description: 'Šiuo metu neturi jokių aktyvių išteklių rezervacijų savo padalinyje.',
    icon: Calendar as never,
    actionLabel: 'Rezervuoti išteklių',
    docsLabel: undefined,
    docsHref: undefined,
  },
});

export const NoResultsFiltered = meta.story({
  args: {
    mode: 'no-results',
    title: 'Pagal pasirinktus filtrus nieko nerasta',
    description: 'Bandyk pakeisti paieškos frazę arba išvalyti pasirinktus filtrus.',
    actionLabel: undefined,
    docsLabel: undefined,
    docsHref: undefined,
    clearLabel: 'Išvalyti visus filtrus',
  },
});

export const MinimalEmpty = meta.story({
  args: {
    title: 'Gautieji tušti',
    description: 'Šiuo metu jokių naujų užklausų nėra.',
    icon: Inbox as never,
    actionLabel: undefined,
    docsLabel: undefined,
    docsHref: undefined,
  },
});
