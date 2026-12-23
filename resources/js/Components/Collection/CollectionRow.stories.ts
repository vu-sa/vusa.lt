import { ArrowUpRight, Eye, Pencil } from '@lucide/vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import CollectionRow from './CollectionRow.vue';

const actions: AdminRecordAction[] = [
  { key: 'open', label: 'Atidaryti', role: 'open', primary: true, icon: ArrowUpRight },
  { key: 'edit', label: 'Redaguoti', role: 'edit', icon: Pencil },
  { key: 'follow', label: 'Sekti', group: 'personal', icon: Eye },
];

/** The same institution row shows labelled actions or a folded menu according to its width. */
const meta = preview.meta({
  title: 'Admin/Collections/CollectionRow',
  component: CollectionRow,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
  args: { actions },
  render: args => ({
    components: { CollectionRow },
    setup: () => ({ args }),
    template: '<CollectionRow v-bind="args"><span>Vilniaus universiteto Senatas</span></CollectionRow>',
  }),
});

export default meta;

export const Wide = meta.story({
  globals: { viewport: { value: 'desktop', isRotated: false } },
});

export const Narrow = meta.story({
  ...phoneStory,
});
