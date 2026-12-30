import { Radio } from '@lucide/vue';
import { expect, fireEvent, screen, userEvent, waitFor, within } from 'storybook/test';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

import 'vue-sonner/style.css';

import preview from '#storybook/preview';
import { Toaster } from '@/Components/ui/sonner';
import { QUIET_TIMES, useQuietMode } from '@/Composables/useQuietMode';
import { createStartFmProvider, type StartFmStatus } from '@/Composables/useStartFm';
import { useStartFmResumeToast } from '@/Composables/useStartFmResumeToast';
import { ASK_EVERY } from '@/Composables/useStartFmTrack';
import { stubApi } from '@/mocks/emptyApi';
import { phoneStory } from '@/mocks/phoneStory';

import { pradzia } from '../Layouts/Shell/__tests__/fixtures';
import MobileBottomBar from '../Layouts/Shell/MobileBottomBar.vue';
import EmptyState from '../Patterns/EmptyState.vue';
import StartFM from '../Public/Nav/StartFM.vue';
import StartFmPlayer from './StartFmPlayer.vue';

/** What the station's status page answers. */
let nowPlaying = '';

interface PlayerArgs {
  status: StartFmStatus;
  saveBar: boolean;
  /** Empty: the station doesn't say. */
  track: string;
}

/**
 * Floating START FM radio player shared across public pages and Mano VU SA.
 * The Surface toolbar switches the chrome; Controls switch playback status and the mobile save bar.
 */
const meta = preview.type<{ args: PlayerArgs }>().meta({
  title: 'Shared/Controls/StartFM player',
  component: StartFmPlayer,
  subcomponents: { StartFM },
  parameters: { layout: 'fullscreen' },
  beforeEach: ({ args }) => {
    nowPlaying = args.track;
    const api = stubApi([], {
      'status-json': () => ({ icestats: { source: [{ title: nowPlaying }] } }),
    });
    return () => api.mockRestore();
  },
  argTypes: {
    status: { control: 'select', options: ['idle', 'connecting', 'playing', 'paused', 'error'] },
    saveBar: { control: 'boolean', if: { global: 'surface', eq: 'admin' } },
  },
  args: {
    status: 'playing',
    saveBar: false,
    track: 'Wu-Tang Clan - Tearz',
  },
  render: (args, { globals }) => ({
    components: { StartFmPlayer, StartFM, MobileBottomBar },
    setup() {
      const radio = createStartFmProvider();
      const surface = computed(() => (globals.surface === 'admin' ? 'admin' : 'public'));
      const host = ref<HTMLElement | null>(null);
      onMounted(() => {
        const audio = host.value?.querySelector('audio');
        if (audio) {
          // Keep stories independent of the live radio stream.
          audio.play = () => Promise.resolve();
          audio.pause = () => undefined;
          audio.load = () => undefined;
        }
        radio.isOpen.value = true;
        radio.status.value = args.status;
      });
      watch(
        () => args.status,
        (next) => {
          radio.status.value = next;
        },
      );
      return { host, args, pradzia, surface };
    },
    template: `
      <div ref="host" class="flex min-h-screen flex-col bg-background text-foreground">
        <main class="flex-1 p-6">
          <h1 class="text-xl font-semibold">START FM</h1>
          <p class="mt-2 text-sm text-muted-foreground">Studentų radijas</p>
          <div class="mt-4"><StartFM /></div>
        </main>
        <div :class="surface === 'public' ? 'fixed inset-x-0 bottom-0 md:static' : 'shrink-0'">
          <StartFmPlayer :surface />
          <div v-if="surface === 'admin'" class="[--shell-bottom-bar:calc(3.5rem_+_env(safe-area-inset-bottom,0px))]">
            <div v-if="args.saveBar" data-slot="story-save-bar" class="flex items-center justify-end border-t border-border bg-background p-3 md:hidden">
              <button type="button" class="h-11 bg-brand-fill px-4 text-brand-foreground">Išsaugoti</button>
            </div>
            <MobileBottomBar v-else :active-workspace="pradzia" can-create />
          </div>
        </div>
      </div>
    `,
  }),
});

export default meta;

export const Public = meta.story({
  play: async ({ canvasElement }) => {
    const trigger = within(canvasElement).getByRole('button', { name: 'Start FM' });
    await userEvent.hover(trigger);
    await expect(
      await within(canvasElement.ownerDocument.body).findByRole('tooltip'),
    ).toHaveTextContent('Klausyti START FM');
    await userEvent.unhover(trigger);
  },
});

export const Admin = meta.story({
  globals: { surface: 'admin' },
});

export const AdminWithSaveBarPhone = meta.story({
  globals: { surface: 'admin', ...phoneStory.globals },
  parameters: phoneStory.parameters,
  args: { saveBar: true },
});

/** Pressing the moving bars folds the player into them, and pressing them again opens it. */
export const FoldsIntoBars = meta.story({
  globals: { surface: 'admin' },
  play: async ({ canvas }) => {
    await userEvent.click(
      await canvas.findByRole('button', { name: 'Rodyti tik garso stulpelius' }),
    );
    const bars = await canvas.findByRole('button', { name: 'Rodyti START FM grotuvą' });
    await waitFor(() => expect(bars).toHaveFocus());
    await userEvent.click(bars);
    await expect(
      await canvas.findByRole('button', { name: 'Rodyti tik garso stulpelius' }),
    ).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Rodyti tik garso stulpelius' }));
  },
});

/** The station names what it plays; a long name is cut off. */
export const LongTrackName = meta.story({
  globals: { surface: 'admin' },
  args: {
    track: 'Godspeed You! Black Emperor - Storm: Lift Your Skinny Fists Like Antennas to Heaven',
  },
  play: async ({ canvas }) => {
    await waitFor(() => expect(canvas.getByText(/^Godspeed You!/)).toBeVisible());
  },
});

/** Until the station answers, or when it says nothing. */
export const WithoutTrackName = meta.story({
  globals: { surface: 'admin' },
  args: { track: '' },
});

export const TrackNamesStation = meta.story({
  tags: ['variant'],
  args: { track: 'START FM - Tiesioginis eteris' },
});

export const ConnectionError = meta.story({
  args: { status: 'error' },
});

/** After a reload cut the radio off. */
export const OffersToResume = meta.story({
  globals: { surface: 'admin' },
  render: () => ({
    components: { StartFmPlayer, Toaster },
    setup() {
      sessionStorage.setItem('start-fm-was-playing', '1');
      const host = ref<HTMLElement | null>(null);
      useStartFmResumeToast(createStartFmProvider(), { icon: Radio });
      onMounted(() => {
        const audio = host.value?.querySelector('audio');
        if (audio) audio.play = () => Promise.resolve();
      });
      onUnmounted(() => {
        toast.dismiss();
        sessionStorage.removeItem('start-fm-was-playing');
      });
      return { host };
    },
    template:
      '<div ref="host" class="min-h-screen bg-background"><StartFmPlayer surface="admin" /><Toaster rich-colors /></div>',
  }),
  play: async ({ canvasElement }) => {
    await userEvent.click(await screen.findByRole('button', { name: 'Klausyti' }));
    await expect(
      await within(canvasElement).findByRole('complementary', { name: 'START FM grotuvas' }),
    ).toBeVisible();
    await waitFor(() =>
      expect(screen.queryByText('Toliau klausyti START FM?')).not.toBeInTheDocument(),
    );
  },
});

export const PlaybackControls = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Pristabdyti START FM' }));
    await expect(canvas.getByRole('status')).toHaveTextContent('Pristabdyta');
    await userEvent.click(canvas.getByRole('button', { name: 'Sustabdyti ir užverti START FM' }));
    await expect(
      canvas.queryByRole('complementary', { name: 'START FM grotuvas' }),
    ).not.toBeInTheDocument();
  },
});

export const PublicDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark', surface: 'public' },
});

export const AdminDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark', surface: 'admin' },
});

/** While START FM plays over a background and nobody touches anything, the page fades away around the turtle. */
export const QuietMode = meta.story({
  globals: { surface: 'admin' },
  render: () => ({
    components: { EmptyState, StartFmPlayer },
    setup() {
      const times = { ...QUIET_TIMES };
      Object.assign(QUIET_TIMES, { idle: 600, leave: 1200 });
      const radio = createStartFmProvider();
      useQuietMode(radio);
      onMounted(() => {
        radio.isOpen.value = true;
        radio.status.value = 'playing';
      });
      onUnmounted(() => Object.assign(QUIET_TIMES, times));
    },
    template: `
      <div data-slot="admin-shell" class="isolate min-h-[34rem]">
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

/** A new song slides out from behind the bars for a moment. */
export const NewSongInQuietMode = QuietMode.extend({
  beforeEach: () => {
    const every = { ...ASK_EVERY };
    ASK_EVERY.visible = 500;
    return () => void Object.assign(ASK_EVERY, every);
  },
  play: async ({ canvas }) => {
    await waitFor(() => expect(document.documentElement.dataset.quiet).toBe('quiet'), {
      timeout: 8000,
    });
    nowPlaying = 'Solo Ansamblis - Baloje';
    await waitFor(() => expect(canvas.getByText('Baloje')).toBeVisible(), { timeout: 3000 });
    await expect(canvas.getByText('Solo Ansamblis')).toBeInTheDocument();
  },
});
