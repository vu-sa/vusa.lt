import type { Meta, StoryObj } from '@storybook/vue3-vite';

import { sampleOrnaments } from './sampleOrnaments';
import SeasonTreeCard from './SeasonTreeCard.vue';

const meta: Meta<typeof SeasonTreeCard> = {
  title: 'Seasons/Pradžia card (phones)',
  component: SeasonTreeCard,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-md bg-background p-6 text-foreground"><story /></div>' })],
  args: { tree: { year: 2026, count: 42, mineHung: false, locked: false, snowCover: 0.2, ornaments: sampleOrnaments, unopenedDoors: true } },
};

export default meta;
type Story = StoryObj<typeof meta>;

export const NotHungYet: Story = {};
export const AlreadyHung: Story = { args: { tree: { year: 2026, count: 43, mineHung: true, locked: false, snowCover: 0.4, ornaments: sampleOrnaments } } };
export const Locked: Story = { args: { tree: { year: 2026, count: 187, mineHung: true, locked: true, snowCover: 1, ornaments: sampleOrnaments } } };
export const Dark: Story = { globals: { surface: 'admin', theme: 'dark' } };
