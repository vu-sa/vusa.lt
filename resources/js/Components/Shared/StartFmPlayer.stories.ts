import { expect, userEvent, within } from 'storybook/test';
import { onMounted, ref, watch } from 'vue';

import preview from '#storybook/preview';
import { createStartFmProvider, type StartFmStatus } from '@/Composables/useStartFm';

import MobileBottomBar from '../Layouts/Shell/MobileBottomBar.vue';
import { pradzia } from '../Layouts/Shell/__tests__/fixtures';
import StartFM from '../Public/Nav/StartFM.vue';

import StartFmPlayer from './StartFmPlayer.vue';

interface PlayerArgs {
  surface: 'public' | 'admin';
  status: StartFmStatus;
  saveBar: boolean;
}

/**
 * Floating START FM radio player shared across public pages and Mano VU SA.
 * Use the Controls panel to switch playback status, surface chrome, and the mobile save bar.
 */
const meta = preview.type<{ args: PlayerArgs }>().meta({
  title: 'Shared/StartFmPlayer',
  component: StartFmPlayer,
  parameters: { layout: 'fullscreen', a11y: { test: 'error' } },
  argTypes: {
    surface: { control: 'inline-radio', options: ['public', 'admin'] },
    status: { control: 'select', options: ['idle', 'connecting', 'playing', 'paused', 'error'] },
    saveBar: { control: 'boolean', if: { arg: 'surface', eq: 'admin' } },
  },
  args: {
    surface: 'public',
    status: 'playing',
    saveBar: false,
  },
  render: args => ({
    components: { StartFmPlayer, StartFM, MobileBottomBar },
    setup() {
      const radio = createStartFmProvider();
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
      watch(() => args.status, (next) => {
        radio.status.value = next;
      });
      return { host, args, pradzia };
    },
    template: `
      <div ref="host" class="flex min-h-screen flex-col bg-background text-foreground">
        <main class="flex-1 p-6">
          <h1 class="text-xl font-semibold">START FM</h1>
          <p class="mt-2 text-sm text-muted-foreground">Studentų radijas</p>
          <StartFM icon-only class="mt-4" />
        </main>
        <div :class="args.surface === 'public' ? 'fixed inset-x-0 bottom-0 md:static' : 'shrink-0'">
          <StartFmPlayer :surface="args.surface" />
          <div v-if="args.surface === 'admin'" class="[--shell-bottom-bar:calc(3.5rem_+_env(safe-area-inset-bottom,0px))]">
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

export const Public = meta.story();

export const Admin = meta.story({
  globals: { surface: 'admin' },
  args: { surface: 'admin' },
});

export const AdminWithSaveBar = meta.story({
  globals: { surface: 'admin', viewport: { value: 'phone', isRotated: false } },
  args: { surface: 'admin', saveBar: true },
});

export const ConnectionError = meta.story({
  args: { status: 'error' },
});

export const PlaybackControls = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Pristabdyti START FM' }));
    await expect(canvas.getByRole('status')).toHaveTextContent('Pristabdyta');
    await userEvent.click(canvas.getByRole('button', { name: 'Sustabdyti ir užverti START FM' }));
    await expect(canvas.queryByRole('complementary', { name: 'START FM grotuvas' })).not.toBeInTheDocument();
  },
});

export const PublicDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark', surface: 'public' },
});

export const AdminDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark', surface: 'admin' },
  args: { surface: 'admin' },
});
