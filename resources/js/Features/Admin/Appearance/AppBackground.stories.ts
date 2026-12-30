import { expect, waitFor } from 'storybook/test';
import { computed, defineComponent, onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import { QUIET_TIMES, useQuietMode } from '@/Composables/useQuietMode';
import { createStartFmProvider } from '@/Composables/useStartFm';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { stubApi } from '@/mocks/emptyApi';
import { usePage } from '@/mocks/inertia.storybook';
import { mockMusic } from '@/mocks/music';

import AppBackground from './AppBackground.vue';

interface BackgroundArgs {
  background: 'auto' | 'plain' | 'winter';
  precipitation: 'off' | 'weather' | 'snow';
  animations: 'saving' | 'smooth';
  condition: 'clear' | 'cloudy' | 'rain' | 'snow';
  strength: 1 | 2 | 3;
  cloudCover: number;
  wind: number;
  song: string;
}

let currentWeather: Record<string, unknown> = {};

function weatherFor(args: BackgroundArgs) {
  return {
    city: 'vilnius',
    condition: args.condition,
    cloudCover: args.cloudCover,
    wind: args.wind,
    isDay: true,
    temperature: 1,
    snow: args.condition === 'snow' ? Number(args.strength) : 0,
    rain: args.condition === 'rain' ? Number(args.strength) : 0,
  };
}

const Host = defineComponent({
  components: { AppBackground },
  props: { args: { type: Object as () => BackgroundArgs, required: true } },
  setup({ args }) {
    const { background, precipitation, animations } = args;
    currentWeather = weatherFor(args);
    const defaults = defaultPageProps();
    const props = {
      ...defaults,
      season: null,
      auth: {
        ...defaults.auth,
        user: { ...defaults.auth?.user, ui_preferences: { background, precipitation, animations } },
      },
    };
    usePage.mockImplementation(() => ({ props }));
    createUIPreferencesProvider();
  },
  template: '<AppBackground />',
});

const page = `
  <main class="mx-auto max-w-7xl px-8 pt-10">
    <h1 class="u-display text-3xl">Labas, Gabija</h1>
    <div class="mt-10 grid gap-16 lg:grid-cols-[1.4fr_1fr]">
      <section>
        <h2 class="text-lg font-semibold">Užduotys</h2>
        <ul class="divide-y divide-border/60">
          <li class="py-4"><p class="font-bold">Įkelti posėdžio protokolą</p><p class="text-xs text-muted-foreground">Rytoj</p></li>
          <li class="py-4"><p class="font-bold">Patvirtinti darbotvarkę</p><p class="text-xs text-muted-foreground">Po 3 dienų</p></li>
          <li class="py-4"><p class="font-bold">Atsakyti į prašymą</p><p class="text-xs text-muted-foreground">Kitą savaitę</p></li>
        </ul>
      </section>
      <aside>
        <h2 class="text-lg font-semibold">Artimiausi posėdžiai</h2>
        <p class="py-4 text-sm">Fakulteto taryba · gruodžio 12 d.</p>
      </aside>
    </div>
  </main>
`;

/** The background someone chose on Išvaizda, with the snow and rain of their city falling behind the page. */
const meta = preview.type<{ args: BackgroundArgs }>().meta({
  title: 'Admin UI/Foundations/Background',
  component: AppBackground,
  // Draws its own background.
  globals: { surface: 'admin', background: 'plain' },
  parameters: { layout: 'fullscreen', docs: { story: { inline: false, height: '420px' } } },
  beforeEach: ({ args }) => {
    currentWeather = weatherFor(args);
    const api = stubApi([], {
      'weather.show': () => ({ data: currentWeather }),
    });
    return () => api.mockRestore();
  },
  args: {
    background: 'winter',
    precipitation: 'weather',
    animations: 'saving',
    condition: 'snow',
    strength: 2,
    cloudCover: 60,
    wind: 4,
    song: 'Wu-Tang Clan - Tearz',
  },
  argTypes: {
    background: { control: 'inline-radio', options: ['auto', 'plain', 'winter'] },
    precipitation: { control: 'inline-radio', options: ['off', 'weather', 'snow'] },
    animations: { control: 'inline-radio', options: ['saving', 'smooth'] },
    condition: {
      control: 'inline-radio',
      options: ['clear', 'cloudy', 'rain', 'snow'],
      description: 'The weather in the city now',
    },
    strength: {
      control: 'inline-radio',
      options: [1, 2, 3],
      description: 'Light, moderate or heavy rain or snow',
    },
    cloudCover: {
      control: { type: 'range', min: 0, max: 100, step: 5 },
      description: '% of the sky',
    },
    wind: { control: { type: 'range', min: 0, max: 15, step: 0.5 }, description: 'm/s' },
    song: {
      control: 'text',
      description: 'Playing on START FM: each has its colour in quiet mode',
    },
  },
  render: (args) => ({
    components: { Host },
    setup: () => ({ args }),
    template: `
      <div class="isolate min-h-svh bg-background text-foreground">
        <Host :key="JSON.stringify(args)" :args />
        ${page}
      </div>
    `,
  }),
});

export default meta;

export const Snow = meta.story({
  play: async ({ canvasElement }) => {
    await waitFor(() => {
      expect(canvasElement.querySelector('[data-slot="forest-backdrop"]')).toBeInTheDocument();
      expect(canvasElement.querySelector('[data-slot="snow-fall"]')).toBeInTheDocument();
    });
  },
});

export const Rain = meta.story({
  args: { condition: 'rain' },
  play: async ({ canvasElement }) => {
    await waitFor(() => {
      expect(canvasElement.querySelector('[data-slot="forest-backdrop"]')).toBeInTheDocument();
      expect(canvasElement.querySelector('[data-slot="rain-fall"]')).toBeInTheDocument();
    });
  },
});

export const Clear = meta.story({
  args: { condition: 'clear', cloudCover: 0 },
  play: async ({ canvasElement }) => {
    await waitFor(() => {
      expect(canvasElement.querySelector('[data-slot="forest-backdrop"]')).toBeInTheDocument();
    });
    expect(canvasElement.querySelector('[data-slot="snow-fall"]')).not.toBeInTheDocument();
    expect(canvasElement.querySelector('[data-slot="rain-fall"]')).not.toBeInTheDocument();
  },
});

/** Snow without a break, though the sky is clear. */
export const AlwaysSnowing = meta.story({
  args: { condition: 'clear', cloudCover: 10, precipitation: 'snow' },
});

/** Nothing falls on plain paper, even while it snows outside. */
export const Plain = meta.story({ args: { background: 'plain' } });

/** With START FM on and nobody there, only the turtle stays and the sky takes its colour from the beat. */
export const QuietMode = meta.story({
  render: (args) => ({
    components: { Host, EmptyState },
    setup() {
      const times = { ...QUIET_TIMES };
      Object.assign(QUIET_TIMES, { idle: 600, leave: 1200 });
      const radio = createStartFmProvider();
      radio.status.value = 'playing';
      radio.hasLevels.value = true;
      radio.readLevels = () => ({ bars: [] });
      radio.readMusic = mockMusic();
      Object.assign(radio, { track: computed(() => args.song) });
      useQuietMode(radio);
      onBeforeUnmount(() => Object.assign(QUIET_TIMES, times));
      return { args };
    },
    template: `
      <div data-slot="admin-shell" class="isolate min-h-svh bg-background text-foreground">
        <Host :key="JSON.stringify(args)" :args />
        <main class="p-8"><EmptyState title="Viskas atlikta" heading-tag="h2" /></main>
      </div>
    `,
  }),
  play: async ({ canvasElement, globals }) => {
    await waitFor(() => expect(document.documentElement.dataset.quiet).toBe('quiet'), {
      timeout: 8000,
    });
    await expect(document.documentElement.style.getPropertyValue('--song-hue')).not.toBe('');
    const sky = globals.theme === 'dark' ? 'quiet-night' : 'forest-glow';
    await waitFor(() =>
      expect(canvasElement.querySelector(`[data-slot="${sky}"]`)).toBeInTheDocument(),
    );
  },
});
