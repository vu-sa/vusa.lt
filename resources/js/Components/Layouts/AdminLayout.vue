<template>
  <div class="bg-background" :style="bottomChromeStyle">
    <Head :title />

    <!-- One provider for every tooltip in the admin; the old sidebar supplied it. -->
    <TooltipProvider>
      <AdminShell>
        <slot />
      </AdminShell>

      <!-- Guided action window: outside the shell so any page can open it. -->
      <ActionWindow />

      <ImpersonateDialog v-if="canImpersonate" v-model:open="impersonatePickerOpen" />
      <StagingDetailsDialog v-if="isStaging" v-model:open="stagingDetailsOpen" />

      <!-- Toast notifications -->
      <Toaster rich-colors />

      <!-- PWA Install Banner (smart trigger) -->
      <InstallBanner />

      <!-- PWA Update Available Banner (only shown in PWA mode) -->
      <UpdateBanner />

      <!-- Command Palette (global Cmd+K / Ctrl+K search) -->
      <AdminCommandPalette v-if="commandPaletteOpen" />
      <KeyboardShortcutsDialog v-if="keyboardShortcutsOpen" v-model:open="keyboardShortcutsOpen" />
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Radio, UserCog } from '@lucide/vue';
import { useDebounceFn, useEventListener, useOnline } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { defineAsyncComponent, onMounted, watch, ref, nextTick, computed } from 'vue';

import ActionWindow from '@/Components/ActionWindow/ActionWindow.vue';
import AdminCommandPalette from '@/Components/CommandPalette/AdminCommandPalette.vue';
import { preloadPalette } from '@/Components/CommandPalette/loadPaletteResults';

import 'vue-sonner/style.css';

import AdminShell from '@/Components/Layouts/Shell/AdminShell.vue';
import ImpersonateDialog from '@/Components/Layouts/Shell/ImpersonateDialog.vue';
import InstallBanner from '@/Components/PWA/InstallBanner.vue';
import UpdateBanner from '@/Components/PWA/UpdateBanner.vue';
import StagingDetailsDialog from '@/Components/StagingDetailsDialog.vue';
import { Toaster } from '@/Components/ui/sonner';
import { TooltipProvider } from '@/Components/ui/tooltip';
import { createActionWindowProvider } from '@/Composables/useActionWindow';
import { createCommandPaletteProvider } from '@/Composables/useCommandPalette';
import { useImpersonation } from '@/Composables/useImpersonation';
import { usePersistentToast } from '@/Composables/usePersistentToast';
import { usePWA } from '@/Composables/usePWA';
import { useQuietMode } from '@/Composables/useQuietMode';
import { createShellFocusProvider } from '@/Composables/useShellFocus';
import { useStaging } from '@/Composables/useStaging';
import { useStagingToast } from '@/Composables/useStagingToast';
import { createStartFmProvider } from '@/Composables/useStartFm';
import { useStartFmResumeToast } from '@/Composables/useStartFmResumeToast';
import { useToasts } from '@/Composables/useToasts';
import { createTourProvider } from '@/Composables/useTourProvider';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { useUnreadNotificationCount } from '@/Composables/useUnreadNotificationCount';

const KeyboardShortcutsDialog = defineAsyncComponent(
  () => import('@/Components/Layouts/Shell/KeyboardShortcutsDialog.vue'),
);

const props = defineProps<{
  title?: string;
}>();

// PWA state
const { setAppBadge } = usePWA();

const unreadNotificationsCount = useUnreadNotificationCount();

// Update PWA app badge when notification count changes
watch(
  unreadNotificationsCount,
  (count) => {
    setAppBadge(count);
  },
  { immediate: true },
);

// Initialize tour provider - pages can register their tours via provideTour()
const { clearTour } = createTourProvider();

// Initialize UI preferences provider (pinned + recently visited pages)
const uiPreferences = createUIPreferencesProvider();

// The action window is openable from any admin page, so its state is provided
// here rather than owned by whichever page holds a trigger.
createActionWindowProvider();

// Lets a form page swap the shell's navigation chrome for its own editor bar.
createShellFocusProvider();

// Initialize command palette provider for global Cmd+K / Ctrl+K search.
// Share the recently-visited source so the palette and the preferences stay in sync.
const { isOpen: commandPaletteOpen } = createCommandPaletteProvider({
  recentPages: uiPreferences.recentPages,
  clearRecent: uiPreferences.clearRecent,
});
// Once the page has settled, so the first Ctrl+K has its results ready. Safari has no requestIdleCallback.
onMounted(() => {
  const preload = () => preloadPalette(usePage().props.auth?.user?.id);
  if (typeof window.requestIdleCallback === 'function')
    window.requestIdleCallback(preload, { timeout: 3000 });
  else setTimeout(preload, 1000);
});
const radio = createStartFmProvider();
useQuietMode(radio);
const bottomChromeStyle = computed(() => ({
  '--bottom-chrome-height': `${radio.bottomInset.value + radio.floatingHeight.value}px`,
  '--start-fm-clearance': `${radio.desktopHeight.value}px`,
}));

const keyboardShortcutsOpen = ref(false);

const isTypingTarget = (target: EventTarget | null): boolean => {
  if (!(target instanceof HTMLElement)) {
    return false;
  }

  return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);
};

useEventListener('keydown', (event: KeyboardEvent) => {
  if (
    event.key === '?' &&
    !event.metaKey &&
    !event.ctrlKey &&
    !event.altKey &&
    !isTypingTarget(event.target)
  ) {
    event.preventDefault();
    keyboardShortcutsOpen.value = true;

    return;
  }

  if (
    event.key !== '/' ||
    event.metaKey ||
    event.ctrlKey ||
    event.altKey ||
    isTypingTarget(event.target)
  ) {
    return;
  }

  const search = document.querySelector<HTMLInputElement>(
    '[data-admin-collection-search]:not(:disabled)',
  );
  if (search) {
    event.preventDefault();
    search.focus();
  }
});

// Track every admin page the user visits. The page-specific title comes from
// props.title or document.title set by the page shell (<Head>).
const SITE_NAME = /^(mano\s+)?vu\s*sa$/i;

// The admin landing page (/mano) is not worth keeping in history.
const EXCLUDED_ROUTES = new Set(['dashboard']);
const ADMIN_HOME_PATH = /^\/mano\/?$/;

function resolveVisitTitle(): string | undefined {
  if (props.title && !SITE_NAME.test(props.title)) {
    return props.title;
  }

  const docTitle = document.title.split(/\s[|–-]\s/)[0].trim();
  if (docTitle && !SITE_NAME.test(docTitle)) {
    return docTitle;
  }

  return undefined; // useUIPreferences falls back to catalog label / route
}

watch(
  () => usePage().component,
  () => {
    if (typeof window === 'undefined') {
      return;
    }
    const routeName = route().current();
    if (!routeName || EXCLUDED_ROUTES.has(routeName)) {
      return;
    }
    if (ADMIN_HOME_PATH.test(window.location.pathname)) {
      return;
    }
    const params = (route().params ?? {}) as Record<string, unknown>;
    // Identity is the path WITHOUT the query string: query params (?page=2,
    // filters, …) are still the same page and must not create duplicates.
    const url = window.location.pathname;

    // Defer past the child page's setup so its breadcrumbs / <Head> are set.
    nextTick(() => {
      debouncedTrackVisit(routeName, params, resolveVisitTitle(), url);
    });
  },
  { flush: 'post', immediate: true },
);

// Debounce rapid navigations (pagination, tab switching, etc.) so we don't
// flood the server with PATCH requests.
const debouncedTrackVisit = useDebounceFn(
  (routeName: string, params: Record<string, unknown>, title: string | undefined, url: string) => {
    uiPreferences.trackVisit(routeName, params, title, url);
  },
  1200,
  { maxWait: 3000 },
);

// Clear tour registration when navigating to a new page
// Use flush: 'sync' to ensure this runs immediately when the prop changes,
// before the new page component's setup runs and registers its tour
watch(
  () => usePage().component,
  (component, oldComponent) => {
    // Only clear tour when actually navigating (not on initial load)
    if (oldComponent && oldComponent !== component) {
      clearTour();
    }
  },
  { flush: 'sync' },
);

const mounted = ref(false);
const online = useOnline();

// Initialize unified toast system
const toasts = useToasts();

const { isStaging, detailsOpen: stagingDetailsOpen } = useStaging();
useStagingToast(() =>
  isStaging.value
    ? {
        title: $t('staging.title'),
        description: $t('staging.summary'),
        action: {
          label: $t('staging.details'),
          onClick: () => {
            stagingDetailsOpen.value = true;
          },
        },
      }
    : null,
);

const { canImpersonate, pickerOpen: impersonatePickerOpen } = useImpersonation();
usePersistentToast({
  id: 'impersonate',
  content: () =>
    canImpersonate.value
      ? {
          title: $t('Apsimesti nariu'),
          icon: UserCog,
          action: {
            label: $t('common.select'),
            onClick: () => {
              impersonatePickerOpen.value = true;
            },
          },
        }
      : null,
});

// Last, so it opens in front of the others.
useStartFmResumeToast(radio, { icon: Radio });

// Handle online/offline status with Sonner
const handleOnlineStatus = (isOnline: boolean) => {
  if (!isOnline) {
    toasts.error($t('shell.connection.lost'));
  } else if (mounted.value) {
    toasts.success($t('shell.connection.restored'));
  }
};

// Watch online status after component is mounted
watch(online, (isOnline) => {
  if (!mounted.value) return;
  handleOnlineStatus(isOnline);
});

onMounted(() => {
  mounted.value = true;

  // Initialize flash message handling
  toasts.initializeToasts();
});
</script>
