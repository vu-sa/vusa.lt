import type { Decorator, Meta, StoryObj } from '@storybook/vue3-vite';
import { expect, userEvent, waitFor } from 'storybook/test';

import HomeHero from '@/Components/Home/HomeHero.vue';
import MobileContextBar from '@/Components/Layouts/Shell/MobileContextBar.vue';
import SectionTabs from '@/Components/Layouts/Shell/SectionTabs.vue';
import { pradzia } from '@/Components/Layouts/Shell/__tests__/fixtures';
import { usePage } from '@/mocks/inertia.storybook';

import { sampleOrnaments } from '../sampleOrnaments';
import SeasonTreeHero from '../SeasonTreeHero.vue';
import SnowGust from '../snow/SnowGust.vue';

import WinterSky from './WinterSky.vue';

// Captured before any story re-mocks it, so each story adds the season to the usual props.
const defaults = usePage().props;

const inSeason: Decorator = (story) => {
  usePage.mockImplementation(() => ({ props: { ...defaults, season: { key: 'advent', year: 2026, treeLocked: false } } }));
  return story();
};

const meta: Meta = {
  title: 'Seasons/Decoration',
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [inSeason],
};

export default meta;
type Story = StoryObj;

/** A page under the chrome, so the garland is seen hanging into the page's top padding. */
const page = `
  <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
      <h1 class="u-display text-3xl">Užduotys</h1>
      <button class="border border-border px-3 py-1.5 text-sm font-bold">Filtruoti</button>
    </div>
    <p class="mt-4 max-w-prose text-sm text-muted-foreground">Turinys prasideda čia – girlianda kabo tik viršutinėje paraštėje.</p>
  </div>
`;

export const TabsGarland: Story = {
  render: () => ({
    components: { SectionTabs },
    setup: () => ({ workspace: pradzia, activeSection: pradzia.sections[1] }),
    template: `<div class="min-h-80 bg-background text-foreground"><SectionTabs :workspace :active-section />${page}</div>`,
  }),
};

export const TabsGarlandDark: Story = { ...TabsGarland, globals: { surface: 'admin', theme: 'dark' } };

export const PhoneContextBar: Story = {
  globals: { surface: 'admin', viewport: { value: 'mobile1', isRotated: false } },
  render: () => ({
    components: { MobileContextBar },
    setup: () => ({ activeWorkspace: pradzia, activeSection: pradzia.sections[1] }),
    template: `<div class="min-h-80 bg-background text-foreground"><MobileContextBar :active-workspace :active-section />${page}</div>`,
  }),
};

export const PhoneContextBarDark: Story = { ...PhoneContextBar, globals: { surface: 'admin', theme: 'dark', viewport: { value: 'mobile1', isRotated: false } } };

/** On wider screens the shared tree stands in the Pradžia hero, on the right. */
export const HeroTree: Story = {
  render: () => ({
    components: { HomeHero, SeasonTreeHero },
    setup: () => ({ tree: { year: 2026, count: 36, mineHung: false, locked: false, snowCover: 0.4, ornaments: sampleOrnaments, unopenedDoors: true } }),
    template: `
      <div class="@container/shell bg-background text-foreground">
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 md:pt-6 lg:px-8">
          <HomeHero greeting="Labas, Gabija" :image="null">
            <template #aside><SeasonTreeHero :tree /></template>
          </HomeHero>
        </div>
      </div>
    `,
  }),
};

export const HeroTreeDark: Story = { ...HeroTree, globals: { surface: 'admin', theme: 'dark' } };

/** The easter egg: touch the middle ornament and the shell's snow gust falls for a while. */
export const SnowEasterEgg: Story = {
  render: () => ({
    components: { SectionTabs, SnowGust, WinterSky },
    setup: () => ({ workspace: pradzia, activeSection: pradzia.sections[0] }),
    template: `
      <div class="isolate min-h-96 bg-background text-foreground">
        <WinterSky :preview="null" />
        <SnowGust />
        <SectionTabs :workspace :active-section />${page}
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    const egg = await waitFor(() => {
      const found = canvasElement.querySelector<HTMLElement>('[data-slot="snow-egg"]');
      expect(found).not.toBeNull();
      return found!;
    });
    await userEvent.click(egg);
    await waitFor(() => expect(canvasElement.querySelector('[data-slot="season-snow-gust"] [data-slot="snow-fall"]')).not.toBeNull());
  },
};
