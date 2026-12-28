import { expect, userEvent, waitFor } from 'storybook/test';
import { onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import HomeHero from '@/Components/Home/HomeHero.vue';
import { pradzia } from '@/Components/Layouts/Shell/__tests__/fixtures';
import MobileContextBar from '@/Components/Layouts/Shell/MobileContextBar.vue';
import SectionTabs from '@/Components/Layouts/Shell/SectionTabs.vue';
import WinterScene from '@/Features/Admin/Appearance/scenes/WinterScene.vue';
import { usePage } from '@/mocks/inertia.storybook';
import { phoneStory } from '@/mocks/phoneStory';
import { withPageProps } from '@/mocks/withPageProps';

import { sampleOrnaments } from '../sampleOrnaments';
import SeasonTreeHero from '../SeasonTreeHero.vue';
import SnowGust from '../snow/SnowGust.vue';
import { useSeasonSnow } from '../useSeasonSnow';

const defaults = usePage().props;

/** Advent shell decorations: tab garlands, phone context bar, Pradžia hero tree, and snow easter egg. */
const meta = preview.meta({
  title: 'Admin/Seasons/Decoration',
  component: SeasonTreeHero,
  subcomponents: { SectionTabs, MobileContextBar, SnowGust, WinterScene },
  tags: ['seasonal'],
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [
    withPageProps({ ...defaults, season: { key: 'advent', year: 2026, treeLocked: false } }),
  ],
});

export default meta;

const page = `
  <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
      <h1 class="u-display text-3xl">Užduotys</h1>
      <button class="border border-border px-3 py-1.5 text-sm font-bold">Filtruoti</button>
    </div>
    <p class="mt-4 max-w-prose text-sm text-muted-foreground">Turinys prasideda čia – girlianda kabo tik viršutinėje paraštėje.</p>
  </div>
`;

export const TabsGarland = meta.story({
  render: () => ({
    components: { SectionTabs },
    setup: () => ({ workspace: pradzia, activeSection: pradzia.sections[1] }),
    template: `<div class="min-h-80 bg-background text-foreground"><SectionTabs :workspace :active-section />${page}</div>`,
  }),
});

export const ContextBarPhone = meta.story({
  ...phoneStory,
  render: () => ({
    components: { MobileContextBar },
    setup: () => ({ activeWorkspace: pradzia, activeSection: pradzia.sections[1] }),
    template: `<div class="min-h-80 bg-background text-foreground"><MobileContextBar :active-workspace :active-section />${page}</div>`,
  }),
});

/** On wider screens the shared tree stands on the right side of the Pradžia hero. */
export const HeroTree = meta.story({
  render: () => ({
    components: { HomeHero, SeasonTreeHero },
    setup: () => ({
      tree: {
        year: 2026,
        count: 36,
        mineHung: false,
        locked: false,
        snowCover: 0.4,
        ornaments: sampleOrnaments,
        unopenedDoors: true,
      },
    }),
    template: `
      <div class="@container/shell bg-background text-foreground">
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 md:pt-6 lg:px-8">
          <HomeHero v-for="height in ['low', 'medium', 'high']" :key="height" greeting="Labas, Gabija" :image="null" :height class="mb-8">
            <template #aside><SeasonTreeHero :tree /></template>
          </HomeHero>
        </div>
      </div>
    `,
  }),
});

/** Clicking the middle ornament triggers a temporary snow gust across the shell. */
export const SnowEasterEgg = meta.story({
  globals: { background: 'plain' },
  render: () => ({
    components: { SectionTabs, SnowGust, WinterScene },
    setup() {
      const { stop } = useSeasonSnow();
      stop();
      onBeforeUnmount(stop);
      return { workspace: pradzia, activeSection: pradzia.sections[0] };
    },
    template: `
      <div class="isolate min-h-96 bg-background text-foreground">
        <div class="fixed inset-0 -z-10"><WinterScene :cloud-cover="0" /></div>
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
    await expect(egg).toHaveAttribute('aria-pressed', 'false');
    await userEvent.click(egg);
    await waitFor(() => expect(egg).toHaveAttribute('aria-pressed', 'true'));
    await waitFor(() =>
      expect(
        canvasElement.querySelector('[data-slot="season-snow-gust"] [data-slot="snow-fall"]'),
      ).toBeVisible(),
    );
  },
});
