import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';

import { sampleOrnaments } from './sampleOrnaments';
import SeasonTreeCard from './SeasonTreeCard.vue';

/** Phone-sized Advent tree entry card displayed on Pradžia. */
const meta = preview.meta({
  ...phoneStory,
  title: 'Admin/Seasons/Phone home card',
  component: SeasonTreeCard,
  tags: ['seasonal'],
  globals: { ...phoneStory.globals, surface: 'admin' },
  decorators: [
    () => ({ template: '<div class="max-w-md bg-background p-6 text-foreground"><story /></div>' }),
  ],
  args: {
    tree: {
      year: 2026,
      count: 42,
      mineHung: false,
      locked: false,
      snowCover: 0.2,
      ornaments: sampleOrnaments,
      unopenedDoors: true,
    },
  },
});

export default meta;

export const NotHungYet = meta.story();

export const AlreadyHung = meta.story({
  args: {
    tree: {
      year: 2026,
      count: 43,
      mineHung: true,
      locked: false,
      snowCover: 0.4,
      ornaments: sampleOrnaments,
    },
  },
});

export const Locked = meta.story({
  args: {
    tree: {
      year: 2026,
      count: 187,
      mineHung: true,
      locked: true,
      snowCover: 1,
      ornaments: sampleOrnaments,
    },
  },
});
