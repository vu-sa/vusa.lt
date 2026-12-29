<template>
  <!-- Head metadata (title, description, canonical, Open Graph, hreflang, …) is owned server-side
       by Laravel Head — see app.blade.php's @head directive and PublicController::applyPageHead().
       Inertia adopts and keeps those elements in sync on SPA navigation via serverHead: true in
       public.ts; no client-side <Head> component is needed here. -->
  <!-- Pages own their measure (`SectionBand`, `max-w-7xl`); the layout adds none.
       `overflow-x-clip` absorbs the half-scrollbar overhang of rich-content `.rc-viewport`
       bands; `clip`, not `hidden`, so sticky descendants keep working. -->
  <div
    class="@container flex min-h-screen flex-col overflow-x-clip bg-background font-sans text-foreground"
    :style="bottomChromeStyle"
  >
    <!-- data-nosnippet (honoured on div/span/section only) keeps site chrome out of Google's
         snippets, which are built from rendered text in DOM order. See .ai/rules/seo.md. -->
    <div data-nosnippet>
      <!-- Skip to main content link - positioned first for keyboard navigation -->
      <a
        href="#main-content"
        :class="[
          'sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[9999]',
          'focus:border-2 focus:border-brand focus:bg-background focus:px-4 focus:py-2 focus:text-foreground',
        ]"
      >
        {{ $t('accessibility.skip_to_main_content') }}
      </a>

      <MainNavigation />
    </div>

    <div class="flex flex-1 flex-col antialiased">
      <main
        id="main-content"
        :class="[!$page.props.tenant?.banners?.length && 'pb-8', mainContentMarginClass]"
      >
        <slot />
      </main>

      <div
        v-if="$page.props.tenant?.banners && $page.props.tenant.banners.length > 0"
        data-nosnippet
        class="pb-8"
      >
        <PartnersBanner :banners="$page.props.tenant.banners" />
      </div>

      <div data-nosnippet>
        <FadeTransition appear>
          <ConsentCard v-if="mounted && !cookieConsentDecided" />
        </FadeTransition>
      </div>
    </div>

    <div data-nosnippet class="mt-auto">
      <SiteFooter />
    </div>
    <div
      ref="bottomPlayer"
      :class="[
        'fixed inset-x-0 bottom-0 z-40 md:static',
        radio.isOpen.value && 'pb-[env(safe-area-inset-bottom,0px)] md:pb-0',
      ]"
    >
      <StartFmPlayer />
    </div>
    <div :style="{ height: `${bottomHeight}px` }" class="shrink-0 md:hidden" aria-hidden="true" />
    <StagingWatermark />
  </div>

  <!-- Toast notifications (flash messages + the persistent public edit-link toast) -->
  <Toaster :style="bottomChromeStyle" />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useDark, useElementSize } from '@vueuse/core';
/**
 * PublicLayout - Main layout component for public pages
 */
import { computed, h, defineAsyncComponent, onMounted, ref, watch, nextTick } from 'vue';
import IFluentLive24Regular from '~icons/fluent/live-24-regular';

import MainNavigation from '@/Components/Public/Layouts/MainNavigation.vue';
import FadeTransition from '@/Components/Shared/FadeTransition.vue';
import StagingWatermark from '@/Components/Shared/StagingWatermark.vue';
import StartFmPlayer from '@/Components/Shared/StartFmPlayer.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { Toaster } from '@/Components/ui/sonner';
import { publicToastAppearance } from '@/Composables/publicToastAppearance';
import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { useCookieConsent } from '@/Composables/useCookieConsent';
import { usePublicEditLinkToast } from '@/Composables/usePublicEditLinkToast';
import { useSecondMenu } from '@/Composables/useSecondMenu';
import { publicStagingToast, useStagingToast } from '@/Composables/useStagingToast';
import { createStartFmProvider } from '@/Composables/useStartFm';
import { useStartFmResumeToast } from '@/Composables/useStartFmResumeToast';
import { useToasts } from '@/Composables/useToasts';

import SiteFooter from '../FullWidth/SiteFooter.vue';

import 'vue-sonner/style.css';

// Inertia passes page props to the persistent layout; keep them off the root element.
defineOptions({ inheritAttrs: false });

// Non-critical components - load asynchronously
const PartnersBanner = defineAsyncComponent({
  loader: () => import('../FullWidth/PartnersBanner.vue'),
  loadingComponent: {
    setup: () => () =>
      h('div', { class: 'mx-auto mt-8 max-w-7xl px-5 sm:px-6 lg:px-8' }, [
        h(Skeleton, { class: 'h-32 rounded-none' }),
      ]),
  },
  delay: 200,
});

const ConsentCard = defineAsyncComponent({
  loader: () => import('../ConsentCard.vue'),
  delay: 0, // Load immediately when needed
});

const radio = createStartFmProvider();
const bottomPlayer = ref<HTMLElement | null>(null);
const { height: bottomHeight } = useElementSize(bottomPlayer, undefined, { box: 'border-box' });
const bottomChromeStyle = computed(() => ({
  '--bottom-chrome-height': `${bottomHeight.value + radio.floatingHeight.value}px`,
  '--start-fm-clearance': `${Math.max(bottomHeight.value + radio.floatingHeight.value, radio.desktopHeight.value)}px`,
}));

useDark(); // Puts the saved theme on <html>.

// Use composable for navigation state
const { hasSecondMenu } = useSecondMenu();

// Initialize breadcrumb state for public pages
const breadcrumbState = createBreadcrumbState('public');

/**
 * Top margin for <main> — clears the fixed MainNavigation header only.
 *
 * Depends solely on navbar height: the SecondMenu adds a row on desktop (it is
 * hidden on mobile via max-md:hidden, so the mobile margin is the same either
 * way). It deliberately does NOT depend on page content such as breadcrumbs —
 * that previously created a hidden coupling where calling usePageBreadcrumbs()
 * implicitly shifted the entire page down. Breadcrumb spacing is now handled
 * by the breadcrumb wrapper itself (see {@link breadcrumbWrapperClass}).
 */
const mainContentMarginClass = computed(() => {
  // Must track MainNavigation's real height: a 4rem primary bar, plus a 2.75rem SecondMenu row
  // that only renders from `md` up (max-md:hidden), hence the same mobile value either way.
  return hasSecondMenu.value ? 'mt-16 md:mt-[6.75rem]' : 'mt-16';
});

// Clear breadcrumbs when on home page
watch(
  () => usePage().component,
  (component) => {
    if (component === 'Public/HomePage') {
      breadcrumbState.clear();
    }
  },
  { immediate: true },
);

const mounted = ref(false);

const { decided: cookieConsentDecided } = useCookieConsent();

// Initialize toast system for flash messages
const toasts = useToasts();

// Persistent "edit this page" toast for signed-in editors (no-op for guests —
// the backend never shares the link for them)
usePublicEditLinkToast(() => usePage().props.publicEditLink);
useStagingToast(() => publicStagingToast(usePage().props.staging), publicToastAppearance);
useStartFmResumeToast(radio, { icon: IFluentLive24Regular, appearance: publicToastAppearance });

onMounted(() => {
  mounted.value = true;

  // Initialize flash message handling
  toasts.initializeToasts({
    validationErrors: () => usePage().component !== 'Public/RegistrationPage',
  });
});
</script>
