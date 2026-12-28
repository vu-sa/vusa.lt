import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';

import SeasonCountdown from './SeasonCountdown.vue';

const heroBand =
  '<div class="relative h-40 max-w-3xl bg-background text-foreground"><div class="absolute inset-y-0 right-7 pt-3"><story /></div></div>';

/** Pre-season Advent countdown shown in the Pradžia hero (desktop) or compact row (phone). */
const meta = preview.type<{ args: { minutesUntilStart: number } }>().meta({
  title: 'Admin/Seasons/Countdown',
  component: SeasonCountdown,
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  parameters: { controls: { include: ['variant'] } },
  argTypes: {
    variant: { control: 'inline-radio', options: ['hero', 'row'] },
  },
  args: { startsAt: '', minutesUntilStart: (4 * 24 + 13) * 60 + 20, variant: 'hero' },
  render: (args) => ({
    components: { SeasonCountdown },
    setup: () => ({
      args,
      startsAt: new Date(Date.now() + args.minutesUntilStart * 60_000).toISOString(),
    }),
    template: '<SeasonCountdown :starts-at="startsAt" :variant="args.variant" />',
  }),
});

export default meta;

export const Hero = meta.story({
  decorators: [() => ({ template: heroBand })],
});

/** Last day drops the days column; last hour drops hours. */
export const LastDay = Hero.extend({
  args: { minutesUntilStart: 330 },
});

export const LastHour = Hero.extend({
  args: { minutesUntilStart: 42 },
});

/** Phones: compact row under the greeting. */
export const Phone = meta.story({
  args: { variant: 'row' },
  decorators: [
    () => ({ template: '<div class="max-w-sm bg-background p-4 text-foreground"><story /></div>' }),
  ],
  ...phoneStory,
});
