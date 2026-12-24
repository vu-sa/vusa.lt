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
        'focus:bg-background focus:text-foreground focus:px-4 focus:py-2 focus:border-2 focus:border-brand',
      ]"
    >
      {{ $t('accessibility.skip_to_main_content') }}
    </a>

    <SeasonalRoot />
    <StagingWatermark />
    <!-- Here, not on Pradžia, so a snowfall started from the countdown keeps falling across pages. -->
    <SeasonSnowGust v-if="snowStarted" />
    <StagingBanner v-model:dismissed="stagingDismissed" />
    <ImpersonateBanner />

    <div class="relative flex min-h-0 flex-1 flex-col">
      <!-- A view-transition name creates a backdrop root, so the chrome itself owns the blur
           over both scrolled content and the winter sky behind the tab bar. -->
      <div
        ref="chromeRef"
        data-slot="shell-chrome"
        :data-scrolled="scrolled || undefined"
        :class="[
          'absolute inset-x-0 top-0 z-40 backdrop-blur-md transition-colors duration-200 [view-transition-name:admin-chrome]',
          // Panel glass over the bare page; content under the bar needs the denser ground to keep text at 4.5:1.
          scrolled ? 'bg-background/85' : 'bg-(--panel)',
          '[.a11y-contrast_&]:bg-background [.a11y-contrast_&]:backdrop-blur-none',
        ]"
      >
        <ShellTopBar
          :workspaces
          :active-workspace
          :active-section
          :show-all-sections
          :can-create
          :focused
          @create="actionWindow.open()"
        >
          <template #staging-warning>
            <StagingBanner v-model:dismissed="stagingDismissed" compact />
          </template>
        </ShellTopBar>
        <template v-if="!focused">
          <MobileContextBar :active-workspace :active-section @menu="menuOpen = true">
            <template #staging-warning>
              <StagingBanner v-model:dismissed="stagingDismissed" compact />
            </template>
          </MobileContextBar>
          <SectionTabs :workspace="activeWorkspace" :active-section class="max-md:hidden" />
        </template>
      </div>

      <div
        ref="scrollArea"
        scroll-region
        data-slot="admin-scroll-area"
        :class="[
          '@container/shell min-h-0 flex flex-1 flex-col overflow-auto overscroll-y-contain',
          focused
            ? '[--shell-chrome-height:3.5625rem] md:[--shell-chrome-height:4.0625rem]'
            : hasSectionTabs
              ? '[--shell-chrome-height:3.0625rem] md:[--shell-chrome-height:6.625rem]'
              : '[--shell-chrome-height:3.0625rem] md:[--shell-chrome-height:4.0625rem]',
        ]"
        :style="scrollAreaStyle"
        @scroll.passive="onScroll"
      >
        <main id="main-content" tabindex="-1" class="min-w-0 flex-1 pt-(--shell-chrome-height) outline-none">
          <div class="mx-auto min-h-full min-w-0 w-full max-w-7xl px-4 pt-4 pb-24 sm:px-6 lg:px-8 md:pt-6 md:pb-32" data-slot="admin-page-measure">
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
    <MobileMenuPanel
      v-model:open="menuOpen"
      :workspaces
      :active-workspace
      :active-section
    />
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useElementSize, useEventListener, useLocalStorage } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

import ImpersonateBanner from '@/Components/Layouts/Shell/ImpersonateBanner.vue';
import StagingBanner from '@/Components/StagingBanner.vue';
import StagingWatermark from '@/Components/Shared/StagingWatermark.vue';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useActionWindowCatalog } from '@/Composables/useActionWindowCatalog';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import StartFmPlayer from '@/Components/Shared/StartFmPlayer.vue';
import { useStartFm } from '@/Composables/useStartFm';
import { SeasonSnowGust, SeasonalRoot, useSeasonSnow } from '@/Features/Admin/Seasons';
import { SHELL_BOTTOM_ACTIONS_ID, SHELL_MOBILE_ACTIONS_ID, useShellFocus } from '@/Composables/useShellFocus';

import ShellTopBar from './ShellTopBar.vue';
import SectionTabs from './SectionTabs.vue';
import MobileMenuPanel from './MobileMenuPanel.vue';
import MobileContextBar from './MobileContextBar.vue';
import MobileBottomBar from './MobileBottomBar.vue';

import type { PageProps } from '@/Types/index';

const radio = useStartFm();
const { started: snowStarted } = useSeasonSnow();
const bottomStack = ref<HTMLElement | null>(null);
const { height: bottomHeight } = useElementSize(bottomStack, undefined, { box: 'border-box' });
watch(bottomHeight, (height) => {
  radio.bottomInset.value = height;
});

const page = usePage<PageProps>();
const stagingDismissed = useLocalStorage(`admin-staging-warning:${page.props.auth?.user?.id ?? 'guest'}`, false, { writeDefaults: false });
const chromeRef = ref<HTMLElement | null>(null);
const { height: chromeHeight } = useElementSize(chromeRef, undefined, { box: 'border-box' });
const scrollArea = ref<HTMLElement | null>(null);
const scrolled = ref(false);
const onScroll = () => {
  scrolled.value = (scrollArea.value?.scrollTop ?? 0) > 4;
};
const { height: scrollAreaHeight } = useElementSize(scrollArea);
const { workspaces, activeWorkspace, activeSection } = useAdminNavigation();
const actionWindow = useActionWindow();

const shellFocus = useShellFocus();
const focused = computed(() => shellFocus?.isFocused.value ?? false);
const hasSectionTabs = computed(() => !focused.value && (activeWorkspace.value?.sections.length ?? 0) > 1);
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
useEventListener(typeof window === 'undefined' ? null : window.visualViewport, 'resize', resetWindowScroll);
</script>
