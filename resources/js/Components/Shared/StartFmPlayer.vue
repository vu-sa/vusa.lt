<template>
  <!-- Live radio has no caption feed; playback controls are provided below. -->
  <!-- eslint-disable-next-line vuejs-accessibility/media-has-caption -->
  <audio
    :key="elementKey"
    ref="audio"
    preload="none"
    @playing="player.onPlaying"
    @waiting="player.onWaiting"
    @pause="player.onPause"
    @error="player.onError"
    @ended="player.onError"
  />
  <aside
    v-if="isOpen"
    ref="panel"
    data-slot="start-fm-player"
    data-nosnippet
    :aria-label="$t('radio.player')"
    :data-bare="bare || undefined"
    :data-folded="folded || undefined"
    :data-slow="quietPhase === 'leaving' || undefined"
    :data-calm="isReducedMotion || undefined"
    class="player relative max-md:grid md:fixed md:right-6 md:bottom-6 md:z-40 md:w-[25rem]"
  >
    <div
      :inert="bare || undefined"
      :class="[
        'face grid grid-cols-[2.75rem_minmax(0,1fr)_2.75rem_2.75rem] items-center gap-x-2 border-t border-border bg-popover p-2 text-popover-foreground',
        'md:grid-cols-[2.75rem_minmax(0,1fr)_auto_2.75rem] md:rounded-lg md:border',
      ]"
    >
      <Button
        variant="ghost"
        voice="sentence"
        size="icon"
        class="col-start-1 row-start-2 size-11 md:row-start-1"
        data-slot="start-fm-play"
        :aria-label="playLabel"
        @click="player.toggle"
      >
        <Spinner v-if="status === 'connecting'" class="size-4 motion-reduce:animate-none" />
        <component
          :is="icons.pause"
          v-else-if="status === 'playing'"
          class="size-4"
          aria-hidden="true"
        />
        <component
          :is="icons.retry"
          v-else-if="status === 'error'"
          class="size-4"
          aria-hidden="true"
        />
        <component :is="icons.play" v-else class="size-4" aria-hidden="true" />
      </Button>

      <div
        class="relative col-start-2 row-start-2 flex min-h-11 min-w-0 flex-col justify-center md:row-start-1"
        :title="track ?? undefined"
      >
        <div class="flex items-center gap-2 text-sm font-semibold">
          <a
            href="https://startfm.lt"
            target="_blank"
            rel="noopener noreferrer"
            class="min-w-0 underline-offset-4 after:absolute after:inset-0 hover:text-brand focus-visible:outline-ring"
          >
            <span class="block truncate" data-slot="start-fm-title">
              {{ trackNamesStation ? track : 'START FM' }}
            </span>
          </a>
          <button
            v-if="isAudible"
            ref="foldButton"
            type="button"
            class="relative z-10 flex shrink-0 cursor-pointer items-center after:absolute after:-inset-x-3 after:-inset-y-4 focus-visible:outline-ring"
            data-slot="start-fm-fold"
            :aria-label="$t('radio.show_bars')"
            @click="fold(true)"
          >
            <RadioBars />
          </button>
        </div>
        <!-- The status alone is announced: a screen reader shouldn't talk over every new song. -->
        <span role="status" class="sr-only">{{ $t(`radio.${status}`) }}</span>
        <Transition name="line" mode="out-in">
          <span
            v-if="track && !trackNamesStation"
            :key="track"
            class="truncate text-xs text-muted-foreground"
            data-slot="start-fm-track"
          >
            {{ track }}
          </span>
          <span v-else :key="status" aria-hidden="true" class="text-xs text-muted-foreground">
            {{ $t(`radio.${status}`) }}
          </span>
        </Transition>
      </div>

      <Button
        variant="ghost"
        voice="sentence"
        size="icon"
        class="col-start-3 row-start-2 size-11 md:hidden"
        :aria-label="$t('radio.volume')"
        :aria-expanded="volumeExpanded"
        :aria-controls="volumeId"
        @click="volumeExpanded = !volumeExpanded"
      >
        <component
          :is="muted || volume === 0 ? icons.muted : icons.volume"
          class="size-4"
          aria-hidden="true"
        />
      </Button>

      <div
        :id="volumeId"
        :class="[
          volumeExpanded ? 'flex' : 'hidden',
          'col-span-4 col-start-1 row-start-1 items-center justify-end gap-2 border-b border-border pb-2',
          'md:col-span-1 md:col-start-3 md:flex md:border-0 md:p-0',
        ]"
      >
        <Button
          variant="ghost"
          voice="sentence"
          size="icon"
          class="size-11"
          :aria-label="$t(muted ? 'radio.unmute' : 'radio.mute')"
          :aria-pressed="muted"
          @click="player.toggleMute"
        >
          <component
            :is="muted || volume === 0 ? icons.muted : icons.volume"
            class="size-4"
            aria-hidden="true"
          />
        </Button>
        <input
          v-if="volumeSupported"
          type="range"
          min="0"
          max="1"
          step="0.05"
          :value="volume"
          :aria-label="$t('radio.volume')"
          :aria-valuetext="`${Math.round(volume * 100)}%`"
          class="h-11 w-28 cursor-pointer accent-brand md:w-20"
          @input="player.setVolume(Number(($event.target as HTMLInputElement).value))"
        />
        <p v-else class="max-w-44 text-xs text-muted-foreground">
          {{ $t('radio.device_volume') }}
        </p>
      </div>

      <Button
        variant="ghost"
        voice="sentence"
        size="icon"
        class="col-start-4 row-start-2 size-11 md:row-start-1"
        :aria-label="$t('radio.close')"
        @click="player.close"
      >
        <component :is="icons.close" class="size-4" aria-hidden="true" />
      </Button>
    </div>

    <button
      ref="loneBars"
      type="button"
      class="lone-bars absolute right-2 bottom-2 flex size-11 items-center justify-center focus-visible:outline-ring md:right-0 md:bottom-0"
      :inert="!bare || undefined"
      :aria-label="$t('radio.show_player')"
      data-slot="start-fm-bars"
      @click="fold(false)"
    >
      <RadioBars v-if="bare || quietPhase !== 'off'" class="h-[18px] w-[21px]" />
    </button>
    <Transition name="new-track" :duration="{ enter: 1700, leave: 900 }">
      <div
        v-if="newTrack && bare && quietPhase === 'quiet'"
        :key="newTrack"
        aria-hidden="true"
        class="new-track pointer-events-none absolute right-12 bottom-2 flex h-11 w-[calc(100vw-4.5rem)] flex-col items-end justify-center overflow-hidden pr-4 md:right-10 md:bottom-0 md:w-88"
        data-slot="start-fm-new-track"
      >
        <span
          v-if="newTrackParts.artist"
          class="line max-w-full truncate text-2xs leading-4 u-caps text-muted-foreground"
        >
          {{ newTrackParts.artist }}
        </span>
        <span
          class="line max-w-full truncate text-base leading-6 font-semibold tracking-tight text-foreground/85"
        >
          {{ newTrackParts.title }}
        </span>
      </div>
    </Transition>
  </aside>
</template>

<script setup lang="ts">
import { Pause, Play, RotateCcw, Volume2, VolumeX, X } from '@lucide/vue';
import { useElementSize, useTimeoutFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  ref,
  useId,
  useTemplateRef,
  watch,
} from 'vue';
import IFluentRetry from '~icons/fluent/arrow-clockwise-24-regular';
import IFluentClose from '~icons/fluent/dismiss-24-regular';
import IFluentPause from '~icons/fluent/pause-24-regular';
import IFluentPlay from '~icons/fluent/play-24-regular';
import IFluentVolume from '~icons/fluent/speaker-2-24-regular';
import IFluentMuted from '~icons/fluent/speaker-off-24-regular';

import { Button } from '@/Components/ui/button';
import { Spinner } from '@/Components/ui/spinner';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useAtLeast } from '@/Composables/useAtLeast';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';
import { includesStationName, splitTrack } from '@/Composables/useStartFmTrack';

import RadioBars from './RadioBars.vue';

const props = withDefaults(defineProps<{ surface?: 'public' | 'admin' }>(), { surface: 'public' });
const player = useStartFm();
const { isOpen, status, volume, muted, volumeSupported, isAudible, elementKey, track } = player;
const trackNamesStation = computed(() => includesStationName(track.value ?? ''));
const audio = useTemplateRef<HTMLAudioElement>('audio');
const panel = useTemplateRef<HTMLElement>('panel');
const { isReducedMotion } = useAccessibilityPreferences();
const volumeExpanded = ref(false);
const volumeId = `start-fm-volume-${useId()}`;
const desktop = useAtLeast('md');
const { height } = useElementSize(panel, undefined, { box: 'border-box' });

/** Folded into its bars by hand. Quiet mode folds it as well, and there it opens only until the page is back. */
const collapsed = ref(false);
const openInQuiet = ref(false);
const quiet = computed(() => quietPhase.value === 'leaving' || quietPhase.value === 'quiet');
watch(quiet, () => (openInQuiet.value = false), { flush: 'sync' });
/** Without sound there are no bars to show, and the player has to say why. */
const bare = computed(() =>
  quiet.value ? !openInQuiet.value : collapsed.value && isAudible.value,
);
/** Leaves no strip behind on phones; quiet mode alone doesn't move the page. */
const folded = computed(() => bare.value && collapsed.value);
const foldButton = useTemplateRef<HTMLButtonElement>('foldButton');
const loneBars = useTemplateRef<HTMLButtonElement>('loneBars');

async function fold(away: boolean) {
  if (quiet.value) openInQuiet.value = !away;
  else collapsed.value = away;
  await nextTick();
  const next = away ? loneBars.value : foldButton.value;
  next?.focus({ preventScroll: true });
}

/** In quiet mode a new song shows its name beside the bars for a moment. */
const newTrack = ref<string | null>(null);
const newTrackParts = computed(() => splitTrack(newTrack.value ?? ''));
const { start: forgetNewTrack } = useTimeoutFn(() => (newTrack.value = null), 7_000, {
  immediate: false,
});
watch(track, (now, before) => {
  newTrack.value = before && quietPhase.value === 'quiet' ? now : null;
  forgetNewTrack();
});

const icons = computed(() =>
  props.surface === 'admin'
    ? { play: Play, pause: Pause, retry: RotateCcw, volume: Volume2, muted: VolumeX, close: X }
    : {
        play: IFluentPlay,
        pause: IFluentPause,
        retry: IFluentRetry,
        volume: IFluentVolume,
        muted: IFluentMuted,
        close: IFluentClose,
      },
);
const playLabel = computed(() =>
  $t(
    status.value === 'error'
      ? 'common.try_again'
      : ['playing', 'connecting'].includes(status.value)
        ? 'radio.pause'
        : 'radio.listen',
  ),
);

/** The bars alone, with the gap to the screen's edge. */
const BARS_HEIGHT = 44;
watch([height, desktop, isOpen, folded], () => {
  const shown = folded.value ? BARS_HEIGHT : height.value;
  player.desktopHeight.value = desktop.value && isOpen.value ? shown + 24 : 0;
  // Beyond the strip, which is still closing at first.
  player.floatingHeight.value =
    !desktop.value && folded.value ? Math.max(0, BARS_HEIGHT + 8 - height.value) : 0;
});
watch(isOpen, (open) => {
  if (open) return;
  volumeExpanded.value = false;
  collapsed.value = false;
});
onMounted(() => player.attachAudio(audio.value));
watch(elementKey, () => player.attachAudio(audio.value), { flush: 'post' });
onBeforeUnmount(() => {
  player.attachAudio(null);
  player.desktopHeight.value = 0;
  player.floatingHeight.value = 0;
});
</script>

<style scoped>
.player {
  --close: 400ms;
  --wait: 0ms;
  grid-template-rows: 1fr;
}
.player[data-slow] {
  --close: 1100ms;
  --wait: var(--quiet-near, 0ms);
}
.player[data-bare] {
  pointer-events: none;
}

/* The bars sink first, then the player opens from the bottom up. */
.face {
  min-height: 0;
  clip-path: inset(0);
  transition: clip-path 400ms ease-out 150ms;
}
.lone-bars {
  pointer-events: none;
  cursor: pointer;
  transform: scaleY(0);
  transform-origin: bottom;
  transition: transform 200ms ease-in;
}

/* The player closes from the top down, then the bars grow where it closed. */
.player[data-bare] .face {
  clip-path: inset(100% 0 0 0);
  transition: clip-path var(--close) ease-in-out var(--wait);
}
.player[data-bare] .lone-bars {
  pointer-events: auto;
  transform: none;
  transition: transform var(--close) cubic-bezier(0.2, 0.7, 0.3, 1)
    calc(var(--wait) + var(--close) * 0.9);
}

.line-enter-active,
.line-leave-active {
  transition: opacity 250ms ease;
}
.line-enter-from,
.line-leave-to {
  opacity: 0;
}

/* The artist slides out from behind the bars, then the song, and both back in together. */
.new-track {
  mask-image: linear-gradient(to left, transparent, black 1rem);
}
.new-track .line {
  transition:
    transform 1000ms cubic-bezier(0.16, 1, 0.3, 1),
    opacity 700ms ease;
}
.new-track-enter-active .line + .line {
  transition-delay: 650ms;
}
.new-track-leave-active .line {
  transition:
    transform 700ms cubic-bezier(0.7, 0, 0.84, 0),
    opacity 700ms ease-in;
}
.new-track-enter-from .line,
.new-track-leave-to .line {
  opacity: 0;
  transform: translateX(calc(100% + 1rem));
}
.player[data-calm] .new-track .line {
  transform: none;
}

@media (width < 48rem) {
  .player {
    transition: grid-template-rows 300ms ease-out;
  }
  .player[data-folded] {
    grid-template-rows: 0fr;
    transition: grid-template-rows 300ms ease-in-out 250ms;
  }
  .player[data-folded] .face {
    overflow: hidden;
    padding-block: 0;
    border-width: 0;
  }
}

/* Reduced motion: one fades into the other. */
.player[data-calm] .face {
  clip-path: none;
  transition-property: opacity;
}
.player[data-calm][data-bare] .face {
  opacity: 0;
}
.player[data-calm] .lone-bars {
  opacity: 0;
  transform: none;
  transition-property: opacity;
}
.player[data-calm][data-bare] .lone-bars {
  opacity: 1;
}
</style>
