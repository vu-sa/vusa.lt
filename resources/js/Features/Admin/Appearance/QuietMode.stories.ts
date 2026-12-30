import { expect, fireEvent, waitFor, within } from 'storybook/test';
import { onMounted, onUnmounted, ref, watch } from 'vue';

import preview from '#storybook/preview';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import StartFmPlayer from '@/Components/Shared/StartFmPlayer.vue';
import { QUIET_TIMES, useQuietMode } from '@/Composables/useQuietMode';
import { createStartFmProvider } from '@/Composables/useStartFm';
import { ASK_EVERY } from '@/Composables/useStartFmTrack';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame } from '@/mocks/overlayStory';

/** What the station's status page answers. */
let nowPlaying = '';

const SAMPLE_TRACKS = [
  'Wu-Tang Clan - Tearz',
  'Solo Ansamblis - Baloje',
  'BA. - Kiek laiko',
  'Garbanotas - Paskutinė daina',
] as const;

interface QuietModeArgs {
  track: string;
}

/**
 * Quiet mode in Mano VU SA: while START FM plays over an admin background with an empty-state
 * turtle in view and nobody touches anything, the interface fades out around the turtle and the
 * player folds down to its moving bars. Admin-only; the public site has no quiet mode.
 */
const meta = preview.type<{ args: QuietModeArgs }>().meta({
  title: 'Admin UI/Shell/Quiet mode',
  component: StartFmPlayer,
  subcomponents: { EmptyState },
  globals: { surface: 'admin', background: 'plain' },
  parameters: { layout: 'fullscreen', docs: { story: { inline: false, height: '520px' } } },
  args: {
    track: SAMPLE_TRACKS[0],
  },
  argTypes: {
    track: {
      control: 'select',
      options: [...SAMPLE_TRACKS],
      description: 'Change while quiet to replay the new-song slide-out beside the bars',
    },
  },
  beforeEach: ({ args }) => {
    nowPlaying = args.track;
    const every = { ...ASK_EVERY };
    ASK_EVERY.visible = 400;
    const api = stubApi([], {
      'status-json': () => ({ icestats: { source: [{ title: nowPlaying }] } }),
    });
    return () => {
      api.mockRestore();
      Object.assign(ASK_EVERY, every);
    };
  },
});

export default meta;

/** While START FM plays over a background and nobody touches anything, the page fades away around the turtle. */
export const EntersQuietMode = meta.story({
  render: (args) => ({
    components: { EmptyState, StartFmPlayer },
    setup() {
      const times = { ...QUIET_TIMES };
      Object.assign(QUIET_TIMES, { idle: 600, leave: 1200 });
      const radio = createStartFmProvider();
      useQuietMode(radio);
      watch(
        () => args.track,
        (next) => {
          nowPlaying = next;
        },
      );
      onMounted(() => {
        radio.isOpen.value = true;
        radio.status.value = 'playing';
      });
      onUnmounted(() => Object.assign(QUIET_TIMES, times));
    },
    template: `
      <div data-slot="admin-shell" class="isolate min-h-svh">
        <div data-slot="app-background-scene" class="fixed inset-0 -z-10 bg-secondary" />
        <main class="p-8">
          <h1 class="mb-6 text-2xl font-semibold">Užduotys</h1>
          <EmptyState title="Viskas atlikta" heading-tag="h2" />
        </main>
        <StartFmPlayer surface="admin" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const root = document.documentElement;
    await waitFor(() => expect(root.dataset.quiet).toBe('quiet'), { timeout: 8000 });
    await expect(canvasElement.querySelector('[data-slot="start-fm-player"]')).toHaveAttribute(
      'data-bare',
    );
    await fireEvent.click(canvasElement.querySelector('[data-slot="turtle-shell"]')!);
    await waitFor(() => expect(root.dataset.quiet).toBeUndefined(), { timeout: 3000 });
    await waitFor(() => expect(within(canvasElement).getByText('Viskas atlikta')).toBeVisible());
  },
});

/** Starts straight in quiet mode with the player folded to its bars; a new song slides out beside them. */
export const NewSongInQuietMode = meta.story({
  render: (args) => ({
    components: { EmptyState, StartFmPlayer },
    setup() {
      const host = ref<HTMLElement | null>(null);
      const radio = createStartFmProvider();
      const instant = ref(true);
      useQuietMode(radio, { immediate: true });
      watch(
        () => args.track,
        (next) => {
          nowPlaying = next;
        },
      );
      let settleTimer: ReturnType<typeof setTimeout> | undefined;
      onMounted(() => {
        const audio = host.value?.querySelector('audio');
        if (audio) {
          audio.play = () => Promise.resolve();
          audio.pause = () => undefined;
          audio.load = () => undefined;
        }
        // Set after child `<StartFmPlayer>` runs `attachAudio()` (which resets state on mount).
        radio.isOpen.value = true;
        radio.status.value = 'playing';
        // Release instant transition overrides once mounted so waking up on click still animates.
        settleTimer = setTimeout(() => {
          instant.value = false;
        }, 50);
      });
      onUnmounted(() => clearTimeout(settleTimer));
      return { host, instant };
    },
    template: `
      <div
        ref="host"
        data-slot="admin-shell"
        class="isolate min-h-svh"
        :style="instant ? {
          '--quiet-fade': '0ms',
          '--quiet-page': '0ms',
          '--quiet-near': '0ms',
          '--quiet-settle': '0ms',
          '--quiet-start': '0ms',
          '--quiet-dim': '0ms',
          '--quiet-dim-start': '0ms',
        } : undefined"
      >
        <div data-slot="app-background-scene" class="fixed inset-0 -z-10 bg-secondary" />
        <main class="p-8">
          <h1 class="mb-6 text-2xl font-semibold">Užduotys</h1>
          <EmptyState title="Viskas atlikta" heading-tag="h2" />
        </main>
        <StartFmPlayer surface="admin" />
      </div>
    `,
  }),
  play: async ({ canvas, canvasElement }) => {
    await waitFor(() => expect(document.documentElement.dataset.quiet).toBe('quiet'), {
      timeout: 3000,
    });
    await expect(canvasElement.querySelector('[data-slot="start-fm-player"]')).toHaveAttribute(
      'data-bare',
    );
    // Wait for the initial track poll before announcing the next song.
    await waitFor(
      () =>
        expect(canvasElement.querySelector('[data-slot="start-fm-track"]')).toHaveTextContent(
          SAMPLE_TRACKS[0],
        ),
      { timeout: 3000 },
    );
    nowPlaying = SAMPLE_TRACKS[1];
    await waitFor(() => expect(canvas.getByText('Baloje')).toBeVisible(), { timeout: 3000 });
    await expect(canvas.getByText('Solo Ansamblis')).toBeInTheDocument();
  },
});
