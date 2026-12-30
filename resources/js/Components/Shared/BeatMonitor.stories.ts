import { Pause, Play, Radio, Upload } from '@lucide/vue';
import { expect, waitFor } from 'storybook/test';
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';

import preview from '#storybook/preview';
import TurtleMascot from '@/Components/Patterns/TurtleMascot.vue';
import { Button } from '@/Components/ui/button';
import { createBeatTracker, STEP } from '@/Composables/beatTracker';
import { createTurtleNod } from '@/Composables/turtleNod';
import { createAudioLevels } from '@/Composables/useAudioLevels';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { createStartFmProvider, type MusicFrame, type Sound } from '@/Composables/useStartFm';
import { createAudioSampleUrl, type SampleGroove } from '@/mocks/audioSample';
import { mockMusic } from '@/mocks/music';

import BeatMonitor from './BeatMonitor.vue';
import StartFmPlayer from './StartFmPlayer.vue';

type SourceMode = 'mock' | 'sample' | 'file' | 'radio';

const GROOVE_OPTIONS: { value: SampleGroove; label: string }[] = [
  { value: 'rock', label: 'Rock' },
  { value: 'house', label: 'House' },
  { value: 'dnb', label: 'DnB' },
  { value: 'funk', label: 'Funk' },
];

/** Recordings to look into, kept out of git because they are other people's music. */
const SONGS = Object.entries(
  import.meta.glob<string>('../../mocks/songs/*.{mp3,m4a,ogg,wav}', {
    eager: true,
    import: 'default',
    query: '?url',
  }),
).map(([path, url]) => ({ name: path.replace(/^.*\/|\.\w+$/g, ''), url }));

interface MonitorArgs {
  bpm: number;
  groove: SampleGroove;
  read: () => MusicFrame | null;
}

/**
 * What the admin turtle hears and where it puts the beats. Starts with a silent synthetic rhythm;
 * press Play to hear a built-in Web Audio sample loop, drop any local audio file, or switch on live
 * START FM — all routed through the real `createAudioLevels` + `createBeatTracker` pipeline.
 * Recordings put in `resources/js/mocks/songs/` (ignored by git) get a button each.
 */
const meta = preview.type<{ args: MonitorArgs }>().meta({
  title: 'Admin UI/Shell/Beat monitor',
  component: BeatMonitor,
  globals: { surface: 'admin' },
  parameters: { layout: 'padded' },
  args: { bpm: 104, groove: 'rock', read: () => null },
  argTypes: {
    read: { table: { disable: true } },
    bpm: { control: { type: 'range', min: 70, max: 170, step: 1 } },
    groove: {
      control: 'inline-radio',
      options: ['rock', 'house', 'dnb', 'funk'],
      description: 'Built-in Web Audio sample groove',
    },
  },
  render: (args) => ({
    components: { BeatMonitor, StartFmPlayer, TurtleMascot, Button, Play, Pause, Radio, Upload },
    setup() {
      const radio = createStartFmProvider();
      const rhythm = computed(() => mockMusic(args.bpm));
      const mode = ref<SourceMode>('mock');
      const playing = ref(false);
      const volume = ref(0.4);
      const fileName = ref<string | null>(null);
      const sampleAudio = useTemplateRef<HTMLAudioElement>('sampleAudio');
      const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
      const turtle = useTemplateRef<InstanceType<typeof TurtleMascot>>('turtle');

      let sampleUrl: string | null = null;
      let fileUrl: string | null = null;
      let sampleVersion = 0;

      // Real audio analysis pipeline mirroring `useStartFm` for the interactive sample / local file.
      const levels = createAudioLevels(() => undefined);
      const beats = createBeatTracker();
      let nextNod = createTurtleNod();
      let lastFrame: MusicFrame | null = null;
      let readAt = 0;
      let coming: Sound[] = [];

      function resetTracker() {
        beats.reset();
        nextNod = createTurtleNod();
        lastFrame = null;
        coming = [];
      }

      function readSampleMusic(): MusicFrame | null {
        const time = performance.now();
        if (lastFrame && time - readAt < 4) return lastFrame;
        const sound = levels.readSteps();
        if (!sound) return null;
        if (sound.missed * STEP > 1000) {
          resetTracker();
        } else {
          for (let step = 0; step < sound.missed; step++) beats.push(null);
        }
        for (const step of sound.steps) {
          const hits = beats.push(step);
          coming.push({ at: beats.heard, levels: step, hits });
        }
        const now = beats.heard + sound.since;
        const later = coming.findIndex(({ at }) => at > now);
        const sounds = coming.splice(0, later < 0 ? coming.length : later);
        const beat = beats.beat();
        lastFrame = { ...nextNod(beat, now, Math.min(time - readAt, 100)), now, sounds, beat };
        readAt = time;
        return lastFrame;
      }

      function stopLocalAudio() {
        const element = sampleAudio.value;
        if (element) {
          element.pause();
          element.currentTime = 0;
        }
        playing.value = false;
        levels.rest();
        resetTracker();
      }

      async function playUrl(url: string) {
        const element = sampleAudio.value;
        if (!element) return;
        if (radio.isOpen.value) radio.close();
        element.volume = volume.value;
        levels.prepare(element);
        resetTracker();
        element.src = url;
        // eslint-disable-next-line storybook/context-in-play-function -- HTMLAudioElement#play, not a story play function
        await element.play();
        playing.value = true;
        levels.connect(element);
      }

      async function playSample() {
        const version = ++sampleVersion;
        const url = await createAudioSampleUrl(args.bpm, args.groove);
        if (version !== sampleVersion) {
          URL.revokeObjectURL(url);
          return;
        }
        if (sampleUrl) URL.revokeObjectURL(sampleUrl);
        sampleUrl = url;
        mode.value = 'sample';
        await playUrl(url);
      }

      function toggleSample() {
        if (playing.value && (mode.value === 'sample' || mode.value === 'file')) {
          stopLocalAudio();
          mode.value = 'mock';
        } else {
          void playSample();
        }
      }

      function pickFile(event: Event) {
        const file = (event.target as HTMLInputElement).files?.[0];
        if (!file) return;
        if (fileUrl) URL.revokeObjectURL(fileUrl);
        fileUrl = URL.createObjectURL(file);
        playSong(file.name, fileUrl);
      }

      function playSong(name: string, url: string) {
        // A groove still being rendered must not start over the song.
        sampleVersion++;
        fileName.value = name;
        mode.value = 'file';
        void playUrl(url);
      }

      function openRadio() {
        stopLocalAudio();
        mode.value = 'radio';
        radio.open();
      }

      function onVolumeInput(event: Event) {
        const next = Number((event.target as HTMLInputElement).value);
        volume.value = next;
        if (sampleAudio.value) sampleAudio.value.volume = next;
      }

      watch(
        () => [args.bpm, args.groove] as const,
        () => {
          if (playing.value && mode.value === 'sample') void playSample();
        },
      );

      watch(
        () => radio.isOpen.value,
        (open) => {
          if (!open && mode.value === 'radio') mode.value = 'mock';
        },
      );

      const read = (): MusicFrame | null => {
        if (radio.isOpen.value) return radio.readMusic();
        if (playing.value && (mode.value === 'sample' || mode.value === 'file')) {
          return readSampleMusic();
        }
        return rhythm.value();
      };

      const { resume } = useEffectFrames(() => {
        const frame = read();
        if (frame) turtle.value?.nodTo(frame.nod);
      });
      resume();

      onBeforeUnmount(() => {
        stopLocalAudio();
        levels.dispose();
        if (sampleUrl) URL.revokeObjectURL(sampleUrl);
        if (fileUrl) URL.revokeObjectURL(fileUrl);
      });

      const activeLabel = computed(() => {
        if (radio.isOpen.value) return 'START FM (gyva transliacija)';
        if (playing.value && mode.value === 'file' && fileName.value) return fileName.value;
        if (playing.value && mode.value === 'sample') {
          const groove = GROOVE_OPTIONS.find((item) => item.value === args.groove)?.label;
          return `${groove} pavyzdys · ${args.bpm} BPM`;
        }
        return `Tylus ritmas · ${args.bpm} BPM`;
      });

      return {
        args,
        radio,
        read,
        playing,
        volume,
        mode,
        activeLabel,
        fileInput,
        toggleSample,
        pickFile,
        playSong,
        songs: SONGS,
        openRadio,
        onVolumeInput,
      };
    },
    template: `
      <div class="space-y-4 pb-28">
        <!-- eslint-disable-next-line vuejs-accessibility/media-has-caption -->
        <audio ref="sampleAudio" loop preload="none" />
        <input
          ref="fileInput"
          type="file"
          accept="audio/*"
          class="sr-only"
          aria-label="Įkelti garso failą"
          @change="pickFile"
        />

        <div class="flex flex-wrap items-center justify-between gap-4 u-panel px-4 py-3">
          <div class="flex flex-wrap items-center gap-2">
            <Button variant="brand" size="sm" @click="toggleSample">
              <Pause v-if="playing" class="size-4" aria-hidden="true" />
              <Play v-else class="size-4" aria-hidden="true" />
              {{ playing ? 'Sustabdyti pavyzdį' : 'Groti garso pavyzdį' }}
            </Button>
            <Button variant="outline" size="sm" @click="fileInput?.click()">
              <Upload class="size-4" aria-hidden="true" />
              Įkelti savo dainą
            </Button>
            <Button v-if="!radio.isOpen.value" variant="outline" size="sm" @click="openRadio">
              <Radio class="size-4" aria-hidden="true" />
              Klausyti START FM
            </Button>
            <label class="ml-2 flex items-center gap-2 text-xs text-muted-foreground">
              <span>Garsas</span>
              <input
                type="range"
                min="0"
                max="1"
                step="0.05"
                :value="volume"
                aria-label="Garso pavyzdžio garsumas"
                class="w-20 cursor-pointer accent-brand"
                @input="onVolumeInput"
              />
            </label>
          </div>
          <div class="flex items-center gap-4">
            <span class="text-xs text-muted-foreground">{{ activeLabel }}</span>
            <TurtleMascot ref="turtle" class="h-11" listening nod="beat" />
          </div>
          <div v-if="songs.length" class="flex w-full flex-wrap gap-2">
            <Button
              v-for="song in songs"
              :key="song.name"
              variant="outline"
              size="sm"
              @click="playSong(song.name, song.url)"
            >
              {{ song.name }}
            </Button>
          </div>
        </div>

        <BeatMonitor :read />
        <StartFmPlayer surface="admin" />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement, args }) => {
    const tempo = canvasElement.querySelector('[data-slot="beat-tempo"]');
    await waitFor(() => expect(tempo).toHaveTextContent(`${args.bpm} BPM`));
  },
});
