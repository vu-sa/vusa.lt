<template>
  <!-- `--shell-bottom-bar` lifts the fixed save bars above the bottom bar on phones. -->
  <div
    data-slot="admin-shell"
    :data-focused="focused || undefined"
    :class="[
      'isolate flex h-dvh flex-col bg-background text-foreground',
      !focused && 'max-md:[--shell-bottom-bar:calc(3.5rem_+_env(safe-area-inset-bottom,0px))]',
    ]"
  >
    <!-- Skip to main content link - positioned first for keyboard navigation -->
    <a
      href="#main-content"
      :class="[
        'sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[9999]',
        'focus:border-2 focus:border-brand focus:bg-background focus:px-4 focus:py-2 focus:text-foreground',
      ]"
    >
      {{ $t('accessibility.skip_to_main_content') }}
    </a>

    <AppBackground />
    <SeasonalRoot />
    <StagingWatermark />
    <!-- Here, not on Pradžia, so a snowfall started from the countdown keeps falling across pages. -->
    <SeasonSnowGust v-if="snowStarted" />

    <div class="relative flex min-h-0 flex-1 flex-col">
      <!-- A view-transition name creates a backdrop root, so the chrome itself owns the blur
           over both scrolled content and the background behind the tab bar. Fixed on phones: iOS blurs the
           top edge of an installed app unless a fixed bar with its own colour stands there. -->
      <div
        ref="chromeRef"
        data-slot="shell-chrome"
        class="absolute inset-x-0 top-0 z-40 u-shell-chrome [view-transition-name:admin-chrome] max-md:fixed max-md:pt-[env(safe-area-inset-top,0px)]"
      >
        <ShellTopBar
          :workspaces
          :active-workspace
          :active-section
          :show-all-sections
          :can-create
          :focused
          @create="actionWindow.open()"
        />
        <template v-if="!focused">
          <MobileContextBar :active-workspace :active-section @menu="menuOpen = true" />
          <SectionTabs :workspace="activeWorkspace" :active-section class="max-md:hidden" />
        </template>
      </div>

      <PullToRefresh :distance :progress :is-pulling :is-refreshing :style="scrollAreaStyle" />

      <div
        ref="scrollArea"
        scroll-region
        data-slot="admin-scroll-area"
        :class="[
          '@container/shell flex min-h-0 flex-1 flex-col overflow-auto overscroll-y-contain',
          focused
            ? '[--shell-chrome-height:3.5625rem] md:[--shell-chrome-height:4.0625rem]'
            : hasSectionTabs
              ? '[--shell-chrome-height:3.0625rem] md:[--shell-chrome-height:6.625rem]'
              : '[--shell-chrome-height:3.0625rem] md:[--shell-chrome-height:4.0625rem]',
        ]"
        :style="scrollAreaStyle"
      >
        <main
          id="main-content"
          tabindex="-1"
          class="min-w-0 flex-1 pt-(--shell-chrome-height) outline-none"
        >
          <div
            class="mx-auto min-h-full w-full max-w-7xl min-w-0 px-5 pt-4 pb-24 sm:px-8 md:pt-6 md:pb-32 lg:px-12"
            data-slot="admin-page-measure"
          >
            <slot />
          </div>
        </main>
      </div>
    </div>

    <div ref="bottomStack" class="shrink-0 md:contents" data-slot="shell-bottom-stack">
      <StartFmPlayer surface="admin" />
      <div :id="SHELL_BOTTOM_ACTIONS_ID" class="shrink-0" />
      <div :id="SHELL_MOBILE_ACTIONS_ID" class="md:hidden" />
      <MobileBottomBar
        v-if="!focused"
        :active-workspace
        :active-section
        :can-create
        :menu-open
        @create="actionWindow.open()"
        @menu="menuOpen = true"
      />
    </div>
    <MobileMenuPanel v-model:open="menuOpen" :workspaces :active-workspace :active-section />
  </div>
</template>

<script setup lang="ts">
import { useElementSize, useEventListener } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

import StagingWatermark from '@/Components/Shared/StagingWatermark.vue';
import StartFmPlayer from '@/Components/Shared/StartFmPlayer.vue';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useActionWindowCatalog } from '@/Composables/useActionWindowCatalog';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { usePullToRefresh } from '@/Composables/usePullToRefresh';
import {
  SHELL_BOTTOM_ACTIONS_ID,
  SHELL_MOBILE_ACTIONS_ID,
  useShellFocus,
} from '@/Composables/useShellFocus';
import { useStartFm } from '@/Composables/useStartFm';
import { AppBackground } from '@/Features/Admin/Appearance';
import { SeasonSnowGust, SeasonalRoot, useSeasonSnow } from '@/Features/Admin/Seasons';
import { isReaderBusy } from '@/Plugins/inertiaLive';

import MobileBottomBar from './MobileBottomBar.vue';
import MobileContextBar from './MobileContextBar.vue';
import MobileMenuPanel from './MobileMenuPanel.vue';
import PullToRefresh from './PullToRefresh.vue';
import SectionTabs from './SectionTabs.vue';
import ShellTopBar from './ShellTopBar.vue';

const radio = useStartFm();
const { started: snowStarted } = useSeasonSnow();
const bottomStack = ref<HTMLElement | null>(null);
const { height: bottomHeight } = useElementSize(bottomStack, undefined, { box: 'border-box' });
watch(bottomHeight, (height) => {
  radio.bottomInset.value = height;
});

const chromeRef = ref<HTMLElement | null>(null);
const { height: chromeHeight } = useElementSize(chromeRef, undefined, { box: 'border-box' });
const scrollArea = ref<HTMLElement | null>(null);
const { height: scrollAreaHeight } = useElementSize(scrollArea);
const { workspaces, activeWorkspace, activeSection } = useAdminNavigation();
const actionWindow = useActionWindow();

const shellFocus = useShellFocus();
const focused = computed(() => shellFocus?.isFocused.value ?? false);
const hasSectionTabs = computed(
  () => !focused.value && (activeWorkspace.value?.sections.length ?? 0) > 1,
);
const scrollAreaStyle = computed(() => {
  const vars: Record<string, string> = {};
  if (chromeHeight.value > 0) {
    vars['--shell-chrome-height'] = `${chromeHeight.value}px`;
  }
  if (scrollAreaHeight.value > 0) {
    vars['--shell-scroll-height'] = `${scrollAreaHeight.value}px`;
  }
  return Object.keys(vars).length > 0 ? vars : undefined;
});

const menuOpen = ref(false);
const { distance, progress, isPulling, isRefreshing } = usePullToRefresh(
  scrollArea,
  () => !focused.value && !isReaderBusy(),
);
const { hasAnyAction: canCreate } = useActionWindowCatalog();
// Visi skyriai lists only what the user may open, so it is never a dead end and is offered to everyone.
const showAllSections = true;

// iOS can leave the window scrolled after the keyboard closes, even with overflow hidden.
const resetWindowScroll = () => {
  if (window.scrollY !== 0) {
    window.scrollTo(0, 0);
  }
};
useEventListener(typeof document === 'undefined' ? null : document, 'focusout', resetWindowScroll);
useEventListener(
  typeof window === 'undefined' ? null : window.visualViewport,
  'resize',
  resetWindowScroll,
);
</script>
