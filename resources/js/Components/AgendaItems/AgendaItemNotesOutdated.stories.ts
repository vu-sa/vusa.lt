import preview from '#storybook/preview';

import AgendaItemNotesOutdated from './AgendaItemNotesOutdated.vue';

/** Replaces the notes editor when a newer build wrote content this tab does not know. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Meeting notes outdated',
  component: AgendaItemNotesOutdated,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="u-panel m-4 max-w-sm p-4"><story /></div>' })],
  args: {
    html: '<p>Paklausti dėl <strong>stipendijų</strong> tvarkos.</p><ul><li><p>Ona kalba pirma</p></li></ul>',
  },
});

export default meta;

export const Default = meta.story();
