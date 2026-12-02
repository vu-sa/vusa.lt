import preview from '#storybook/preview';

import SeasonCountdown from './SeasonCountdown.vue';

const heroBand = '<div class="relative h-40 max-w-3xl bg-background text-foreground"><div class="absolute inset-y-0 right-7 pt-3"><story /></div></div>';

const startsIn = (hours: number, minutes = 0) => new Date(Date.now() + (hours * 60 + minutes) * 60_000).toISOString();

/** Pre-season Advent countdown shown in the Pradžia hero (desktop) or compact row (phone). */
const meta = preview.meta({
  title: 'Admin/Seasons/Countdown',
  component: SeasonCountdown,
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  argTypes: {
    variant: { control: 'inline-radio', options: ['hero', 'row'] },
  },
  args: { startsAt: startsIn(4 * 24 + 13, 20), variant: 'hero' },
});

export default meta;

export const Hero = meta.story({
  decorators: [() => ({ template: heroBand })],
});

/** Last day drops the days column; last hour drops hours. */
export const LastDay = meta.story({
  args: { startsAt: startsIn(5, 30) },
  decorators: [() => ({ template: heroBand })],
});

export const LastHour = meta.story({
  args: { startsAt: startsIn(0, 42) },
  decorators: [() => ({ template: heroBand })],
});

/** Phones: compact row under the greeting. */
export const Phone = meta.story({
  args: { variant: 'row' },
  decorators: [() => ({ template: '<div class="max-w-sm bg-background p-4 text-foreground"><story /></div>' })],
  globals: { surface: 'admin', viewport: { value: 'phone', isRotated: false } },
});
