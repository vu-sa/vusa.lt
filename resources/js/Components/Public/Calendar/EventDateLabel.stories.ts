import preview from '#storybook/preview';

import EventDateLabel from './EventDateLabel.vue';

/** Keeps the compact event date display while exposing each endpoint to assistive technology. */
const meta = preview.meta({
  title: 'Public/Calendar/Event date label',
  component: EventDateLabel,
  globals: { surface: 'public' },
});

export default meta;

export const SingleDay = meta.story({
  args: { start: '2026-08-25', label: '2026 m. rugpjūčio 25 d.', dateOnly: true },
});

export const MultiDay = meta.story({
  args: {
    start: '2026-08-25',
    end: '2026-08-27',
    label: '2026 m. rugpjūčio 25–27 d.',
    dateOnly: true,
  },
});
