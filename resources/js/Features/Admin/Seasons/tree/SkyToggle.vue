<template>
  <button
    type="button"
    :aria-label="$t(isDark ? 'shell.account.light' : 'shell.account.dark')"
    :title="$t(isDark ? 'shell.account.light' : 'shell.account.dark')"
    :class="[
      'group flex size-16 items-center justify-center outline-none',
      'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
    ]"
    data-slot="sky-toggle"
    @click.stop="changeSky"
  >
    <!-- The wrapper sets and rises; the drawing inside only brightens on hover, so the two never fight. -->
    <span
      :class="[
        'block transition-[opacity,translate] duration-700 ease-in-out',
        setting ? 'translate-y-6 opacity-0' : undefined,
      ]"
    >
      <svg
        viewBox="-32 -32 64 64"
        class="size-14 opacity-75 transition-opacity duration-300 group-hover:opacity-100 group-focus-visible:opacity-100"
        aria-hidden="true"
      >
        <defs>
          <radialGradient :id="`${uid}-glow`">
            <stop offset="0%" style="stop-color: var(--season-straw-light); stop-opacity: 0.55" />
            <stop offset="100%" style="stop-color: var(--season-straw-light); stop-opacity: 0" />
          </radialGradient>
        </defs>
        <circle r="30" :fill="`url(#${uid}-glow)`" />
        <!-- Day: a sun with short straw rays. Night: a crescent moon. -->
        <g
          v-if="!isDark"
          style="stroke: var(--season-straw-shade)"
          stroke-width="2.2"
          stroke-linecap="round"
        >
          <circle r="9" style="fill: var(--season-straw-light)" />
          <line
            v-for="k in 8"
            :key="k"
            :x1="ray(k, 13).x"
            :y1="ray(k, 13).y"
            :x2="ray(k, k % 2 ? 19 : 17).x"
            :y2="ray(k, k % 2 ? 19 : 17).y"
          />
        </g>
        <path
          v-else
          d="M 3.5 -12.52 A 13 13 0 1 0 3.5 12.52 A 13 13 0 0 1 3.5 -12.52 Z"
          style="fill: var(--season-straw-light)"
        />
      </svg>
    </span>
  </button>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { nextTick, ref, useId } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useColorScheme } from '@/Composables/useColorScheme';

const uid = useId();
// The same preference the shell's account menu toggles.
const { isDark } = useColorScheme();
const { isReducedMotion } = useAccessibilityPreferences();
const setting = ref(false);

const ray = (k: number, distance: number) => {
  const angle = (Math.PI * 2 * k) / 8;
  return { x: Math.cos(angle) * distance, y: Math.sin(angle) * distance };
};

const flip = async () => {
  isDark.value = !isDark.value;
  await nextTick();
};

/**
 * The sun sinks (or the moon sets), the page fades into the other theme, then the new body rises
 * back into place: it is drawn low and hidden during the fade and only `setting = false` lifts it.
 */
const changeSky = async () => {
  if (setting.value) {
    return;
  }
  const transition = (
    document as Document & {
      startViewTransition?: (update: () => Promise<void>) => { finished: Promise<void> };
    }
  ).startViewTransition;
  if (isReducedMotion.value || !transition) {
    await flip();
    return;
  }

  setting.value = true;
  await new Promise((resolve) => setTimeout(resolve, 500));
  document.documentElement.classList.add('season-dusk');
  try {
    await transition.call(document, flip).finished;
  } finally {
    document.documentElement.classList.remove('season-dusk');
    setting.value = false;
  }
};
</script>
