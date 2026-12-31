import {
  computed,
  inject,
  nextTick,
  onScopeDispose,
  provide,
  ref,
  shallowRef,
  watch,
  type InjectionKey,
} from 'vue';

import { type Beat, createBeatTracker, type SoundStep, STEP } from './beatTracker';
import { createTurtleNod, type TurtleNod } from './turtleNod';
import { createAudioLevels } from './useAudioLevels';
import { createStartFmTrack, includesStationName, splitTrack } from './useStartFmTrack';

export type StartFmStatus = 'idle' | 'connecting' | 'playing' | 'paused' | 'error';

const STREAMS = ['https://eteris.startfm.lt/startfm.mp3', 'https://eteris.startfm.lt/startfm.m4a'];

/** Missing more than this of the music, in ms, the turtle listens for the beat anew. */
const LONGEST_GAP = 1000;

export interface Sound {
  /** In ms, on the music's own clock. */
  at: number;
  /** In decibels. */
  levels: SoundStep;
  /** 0–1: how hard each band hits. */
  hits: SoundStep;
}

/** What is heard in this frame. */
export interface MusicFrame extends TurtleNod {
  now: number;
  /** Since the last frame, oldest first. */
  sounds: Sound[];
  beat: Beat | null;
}

function createStartFmContext() {
  const isOpen = ref(false);
  const status = ref<StartFmStatus>('idle');
  const volume = ref(0.35);
  const muted = ref(false);
  const volumeSupported = ref(true);
  const bottomInset = ref(0);
  const desktopHeight = ref(0);
  /** On phones, what the folded player covers above the bottom bar. */
  const floatingHeight = ref(0);
  const audio = shallowRef<HTMLAudioElement | null>(null);
  const levels = createAudioLevels(() => void playWithoutLevels());
  const beats = createBeatTracker();
  let nextNod = createTurtleNod();
  let lastFrame: MusicFrame | null = null;
  let readAt = 0;
  /** Measured, but not at the ear yet. */
  let coming: Sound[] = [];
  /** Renders a new `<audio>` when it changes. */
  const elementKey = ref(0);
  let replacing = false;
  const rebuffering = ref(false);
  /** Holds through a short rebuffering, so what follows the music doesn't flicker. */
  const isAudible = computed(
    () => status.value === 'playing' || (status.value === 'connecting' && rebuffering.value),
  );
  const isListening = computed(() => isAudible.value && !muted.value && volume.value > 0);
  /** Only for the one with the sound: not for a turtle without a player. */
  const track = createStartFmTrack(computed(() => isAudible.value && audio.value !== null));
  let attempt = 0;
  let streamIndex = 0;
  let connectionTimeout: ReturnType<typeof setTimeout> | undefined;

  function clearConnectionTimeout() {
    clearTimeout(connectionTimeout);
    connectionTimeout = undefined;
  }

  function waitForConnection() {
    clearConnectionTimeout();
    connectionTimeout = setTimeout(() => {
      attempt++;
      status.value = 'error';
      release();
      void dropLevels();
    }, 15_000);
  }

  function release() {
    if (!audio.value?.hasAttribute('src')) return;
    audio.value.pause();
    audio.value.removeAttribute('src');
    audio.value.load();
  }

  function close() {
    clearConnectionTimeout();
    attempt++;
    isOpen.value = false;
    status.value = 'idle';
    release();
  }

  function attachAudio(element: HTMLAudioElement | null) {
    if (audio.value === element) return;
    if (!replacing) close();
    levels.dispose();
    audio.value = element;
    if (element) {
      element.volume = volume.value;
      volumeSupported.value = Math.abs(element.volume - volume.value) < 0.01;
      element.muted = muted.value;
    }
  }

  /** Hands the sound back to a plain element. */
  async function dropLevels() {
    if (!audio.value || levels.abandon(audio.value) !== 'replace') return;
    release();
    replacing = true;
    elementKey.value++;
    await nextTick();
    replacing = false;
  }

  async function playWithoutLevels() {
    const currentAttempt = ++attempt;
    rebuffering.value = false;
    status.value = 'connecting';
    waitForConnection();
    await dropLevels();
    if (currentAttempt !== attempt || !isOpen.value) return;
    streamIndex = 0;
    void play();
  }

  async function play() {
    const element = audio.value;
    if (!element) return;
    const currentAttempt = ++attempt;
    rebuffering.value = false;
    status.value = 'connecting';
    waitForConnection();
    levels.prepare(element);
    element.src = STREAMS[streamIndex];
    try {
      await element.play();
      if (currentAttempt !== attempt || !isOpen.value) return;
      clearConnectionTimeout();
      status.value = 'playing';
    } catch (error) {
      if (currentAttempt !== attempt || !isOpen.value) return;
      if (error instanceof DOMException && error.name === 'NotSupportedError') {
        onError();
      } else {
        clearConnectionTimeout();
        status.value = 'error';
      }
    }
  }

  function open() {
    isOpen.value = true;
    if (status.value === 'playing' || status.value === 'connecting') return;
    streamIndex = 0;
    void play();
  }

  function toggle() {
    if (status.value === 'playing' || status.value === 'connecting') {
      clearConnectionTimeout();
      attempt++;
      status.value = 'paused';
      audio.value?.pause();
    } else {
      open();
    }
  }

  function setVolume(value: number) {
    if (!Number.isFinite(value)) return;
    volume.value = Math.max(0, Math.min(1, value));
    muted.value = false;
    if (audio.value) {
      audio.value.volume = volume.value;
      audio.value.muted = false;
    }
  }

  function toggleMute() {
    muted.value = !muted.value;
    if (audio.value) audio.value.muted = muted.value;
  }

  function onPlaying() {
    if (!isOpen.value || !['connecting', 'playing'].includes(status.value)) {
      audio.value?.pause();
      return;
    }
    clearConnectionTimeout();
    status.value = 'playing';
  }

  function onWaiting() {
    if (isOpen.value && status.value === 'playing') {
      rebuffering.value = true;
      status.value = 'connecting';
      waitForConnection();
    }
  }

  function onPause() {
    // A stream that ends pauses first; `ended` then moves on to the other one.
    if (audio.value?.ended) return;
    if (isOpen.value && status.value === 'playing') status.value = 'paused';
  }

  function onError() {
    if (!isOpen.value || status.value === 'paused' || status.value === 'error') return;
    if (audio.value?.crossOrigin) {
      void playWithoutLevels();
    } else if (streamIndex < STREAMS.length - 1) {
      streamIndex++;
      void play();
    } else {
      clearConnectionTimeout();
      attempt++;
      status.value = 'error';
    }
  }

  watch(
    status,
    (now) => {
      if (now === 'playing' && audio.value) levels.connect(audio.value);
      else if (now !== 'connecting') levels.rest();
      if (now !== 'playing') beats.reset();
    },
    { flush: 'sync' },
  );

  /** The music as the turtle and the sky follow it, one for all of them. `null` where the sound can't be read. */
  function readMusic(): MusicFrame | null {
    const time = performance.now();
    if (lastFrame && time - readAt < 4) return lastFrame;

    const sound = levels.readSteps();
    if (!sound) return null;
    if (sound.missed * STEP > LONGEST_GAP) {
      beats.reset();
      nextNod = createTurtleNod();
      coming = [];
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

  /** The lock screen and the media keys. They'd resume an old buffer by themselves, so they go through the player. */
  const session = typeof navigator === 'undefined' ? undefined : navigator.mediaSession;
  watch([isOpen, track], ([opened, name]) => {
    if (!session || typeof MediaMetadata === 'undefined') return;
    const trackName = name ?? 'START FM';
    const { artist, title } = splitTrack(trackName);
    session.metadata = opened
      ? new MediaMetadata({
          title,
          // Phones often leave the album out.
          artist: [artist, !includesStationName(trackName) && 'START FM']
            .filter(Boolean)
            .join(' · '),
          artwork: [{ src: '/images/start-fm.png', sizes: '512x512', type: 'image/png' }],
        })
      : null;
  });
  watch(isOpen, (opened) => {
    const isOn = () => status.value === 'playing' || status.value === 'connecting';
    session?.setActionHandler('play', opened ? () => void (isOn() || toggle()) : null);
    session?.setActionHandler('pause', opened ? () => void (isOn() && toggle()) : null);
  });

  onScopeDispose(() => {
    close();
    levels.dispose();
  });

  return {
    isOpen,
    status,
    volume,
    muted,
    volumeSupported,
    bottomInset,
    desktopHeight,
    floatingHeight,
    isAudible,
    isListening,
    track,
    hasLevels: levels.available,
    readLevels: levels.read,
    readMusic,
    elementKey,
    open,
    close,
    toggle,
    setVolume,
    toggleMute,
    attachAudio,
    onPlaying,
    onWaiting,
    onPause,
    onError,
  };
}

export type StartFmContext = ReturnType<typeof createStartFmContext>;
const START_FM_KEY: InjectionKey<StartFmContext> = Symbol('start-fm');

export function createStartFmProvider(): StartFmContext {
  const context = createStartFmContext();
  provide(START_FM_KEY, context);
  return context;
}

export function useStartFm(): StartFmContext {
  return inject(START_FM_KEY, null) ?? createStartFmContext();
}
