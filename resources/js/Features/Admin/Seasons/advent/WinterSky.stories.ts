import type { Meta, StoryObj } from '@storybook/vue3-vite';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { usePage } from '@/mocks/inertia.storybook';

import WinterSky from './WinterSky.vue';

interface SkyArgs {
  weatherOn: boolean;
  snowfall: 0 | 1 | 2 | 3;
  cloudCover: number;
  wind: number;
}

const defaults = usePage().props as Record<string, unknown> & { auth: { user: Record<string, unknown> } };

const meta: Meta<SkyArgs> = {
  title: 'Seasons/Winter sky',
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  args: { weatherOn: true, snowfall: 2, cloudCover: 60, wind: 4 },
  argTypes: {
    weatherOn: { control: 'boolean', description: '"Sniegas ir žiemos dangus" switch' },
    snowfall: { control: { type: 'inline-radio' }, options: [0, 1, 2, 3], description: 'Snowing now: none, light, moderate, heavy' },
    cloudCover: { control: { type: 'range', min: 0, max: 100, step: 5 }, description: 'Cloud cover, % of the sky' },
    wind: { control: { type: 'range', min: 0, max: 15, step: 0.5 }, description: 'Wind in m/s' },
  },
  decorators: [
    (story, { args }) => {
      const props = {
        ...defaults,
        season: { key: 'advent', year: 2026, treeLocked: false },
        auth: { ...defaults.auth, user: { ...defaults.auth.user, ui_preferences: { seasonal_weather: args.weatherOn } } },
      };
      // The default mock user has no preferences; this story adds the weather switch to it.
      usePage.mockImplementation(() => ({ props }) as unknown as ReturnType<typeof usePage>);
      return story();
    },
  ],
};

export default meta;
type Story = StoryObj<SkyArgs>;

/** A working admin page with the sky behind it: hairlines and text stay as readable as ever. */
const page = `
  <main class="mx-auto max-w-7xl px-8 pt-10">
    <p class="u-eyebrow">Pradžia</p>
    <h1 class="u-display mt-2 text-3xl">Labas, Gabija</h1>
    <div class="mt-10 grid gap-16 lg:grid-cols-[1.4fr_1fr]">
      <section>
        <h2 class="border-b border-border pb-3 text-sm font-bold uppercase tracking-[0.18em]">Užduotys</h2>
        <ul class="divide-y divide-border/60">
          <li class="px-3 py-4"><p class="font-bold">Įkelti posėdžio protokolą</p><p class="text-xs text-muted-foreground">Rytoj</p></li>
          <li class="px-3 py-4"><p class="font-bold">Patvirtinti darbotvarkę</p><p class="text-xs text-muted-foreground">Po 3 dienų</p></li>
          <li class="px-3 py-4"><p class="font-bold">Atsakyti į prašymą</p><p class="text-xs text-muted-foreground">Kitą savaitę</p></li>
        </ul>
      </section>
      <aside>
        <h2 class="border-b border-border pb-3 text-sm font-bold uppercase tracking-[0.18em]">Artimiausi posėdžiai</h2>
        <p class="px-3 py-4 text-sm">Fakulteto taryba · gruodžio 12 d.</p>
      </aside>
    </div>
  </main>
`;

export const OnAWorkingPage: Story = {
  name: 'On a working page (controls)',
  render: (args) => ({
    components: { WinterSky },
    setup: () => {
      createUIPreferencesProvider();
      return { args };
    },
    template: `
      <div class="isolate min-h-svh bg-background text-foreground">
        <WinterSky
          :key="String(args.weatherOn)"
          :preview="{ city: 'vilnius', snow: Number(args.snowfall), condition: Number(args.snowfall) > 0 ? 'snow' : 'cloudy', cloudCover: args.cloudCover, wind: args.wind, isDay: true, temperature: -4 }"
        />
        ${page}
      </div>
    `,
  }),
};

export const AtNight: Story = { ...OnAWorkingPage, name: 'At night', globals: { surface: 'admin', theme: 'dark' } };

export const SwitchedOff: Story = { ...OnAWorkingPage, name: 'Weather switched off', args: { weatherOn: false } };
