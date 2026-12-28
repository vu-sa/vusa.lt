<template>
  <!-- Everything else — other workspaces, account, help — sits behind Meniu. -->
  <nav
    data-slot="mobile-bottom-bar"
    :aria-label="$t('shell.chrome.main_nav')"
    :class="[
      'flex h-(--shell-bottom-bar) shrink-0 items-stretch border-t border-border bg-background pb-[env(safe-area-inset-bottom,0px)] md:hidden',
      'pr-[max(12px,env(safe-area-inset-right))] pl-[max(12px,env(safe-area-inset-left))]',
      'touch-manipulation select-none [-webkit-tap-highlight-color:transparent]',
      // Out of the root cross-fade, so a tapped tab's marker animates once (view-transitions.css).
      '[view-transition-name:admin-bottom-bar]',
    ]"
  >
    <Link
      :href="route('dashboard')"
      prefetch
      :cache-for="SHELL_PREFETCH_CACHE_FOR"
      :data-active="activeTab === 'pradzia'"
      v-bind="ariaCurrent(activeTab === 'pradzia')"
      :class="tabClass(activeTab === 'pradzia')"
      @start="press('pradzia')"
      @finish="clearPending('pradzia')"
    >
      <span :class="markerClass(activeTab === 'pradzia')" aria-hidden="true" />
      <span :class="iconClass">
        <component :is="workspaceIcon('pradzia')" class="size-5" />
      </span>
      <span>{{ $t('shell.workspaces.pradzia.title') }}</span>
    </Link>

    <Link
      :href="route('tasks.index')"
      prefetch
      :cache-for="SHELL_PREFETCH_CACHE_FOR"
      :data-active="activeTab === 'uzduotys'"
      v-bind="ariaCurrent(activeTab === 'uzduotys')"
      :class="tabClass(activeTab === 'uzduotys')"
      @start="press('uzduotys')"
      @finish="clearPending('uzduotys')"
    >
      <span :class="markerClass(activeTab === 'uzduotys')" aria-hidden="true" />
      <span :class="['relative', iconClass]">
        <component :is="sectionTaskIcon" class="size-5" />
        <TaskCountBadge compact class="absolute -top-1.5 left-3.5" />
      </span>
      <span>{{ $t('shell.sections.uzduotys') }}</span>
    </Link>

    <div v-if="canCreate" class="flex flex-1 items-center justify-center">
      <Button
        data-tour="action-create-mobile"
        variant="brand"
        size="icon"
        class="transition-transform duration-150 ease-out u-touch active:scale-90"
        :aria-label="$t('common.actions')"
        aria-haspopup="dialog"
        @click="emit('create')"
      >
        <MousePointerClick class="size-5" />
      </Button>
    </div>

    <Link
      :href="route('notifications.index')"
      prefetch
      :cache-for="SHELL_PREFETCH_CACHE_FOR"
      :data-active="activeTab === 'pranesimai'"
      v-bind="ariaCurrent(activeTab === 'pranesimai')"
      :class="tabClass(activeTab === 'pranesimai')"
      @start="press('pranesimai')"
      @finish="clearPending('pranesimai')"
    >
      <span :class="markerClass(activeTab === 'pranesimai')" aria-hidden="true" />
      <span :class="['relative', iconClass]">
        <Bell class="size-5" />
        <span
          v-if="unreadCount > 0"
          :key="unreadPops"
          data-slot="notification-count"
          :class="[
            'absolute -top-1.5 left-3.5 flex h-4 min-w-4 items-center justify-center bg-brand-fill px-0.5 text-2xs leading-none font-semibold text-brand-foreground tabular-nums',
            unreadPops > 0 && 'animate-badge-pop',
          ]"
        >
          <span aria-hidden="true">{{ unreadCount > 9 ? '9+' : unreadCount }}</span>
          <span class="sr-only">{{
            $t('shell.badges.notifications_unread', { count: String(unreadCount) })
          }}</span>
        </span>
      </span>
      <span>{{ $t('shell.sections.pranesimai') }}</span>
    </Link>

    <button
      data-tour="mobile-menu"
      type="button"
      :data-active="menuActive"
      :class="tabClass(menuActive)"
      :aria-expanded="menuOpen"
      @click="emit('menu')"
    >
      <span :class="markerClass(menuActive)" aria-hidden="true" />
      <span :class="['relative', iconClass]">
        <Menu class="size-5" />
        <span
          v-if="isImpersonating"
          data-slot="impersonation-mark"
          class="absolute -top-1 -right-1.5 size-2.5 border border-background bg-status-attention"
        >
          <span class="sr-only"
            >{{ $t('Prisijungei kaip') }} {{ page.props.auth?.user?.name }}</span
          >
        </span>
      </span>
      <span>{{ $t('shell.chrome.menu') }}</span>
    </button>
  </nav>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Menu, MousePointerClick } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  SHELL_PREFETCH_CACHE_FOR,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useImpersonation } from '@/Composables/useImpersonation';
import { useUnreadNotificationCount } from '@/Composables/useUnreadNotificationCount';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { ModelEnum } from '@/Types/enums';
import { ariaCurrent } from '@/Utils/ariaCurrent';

import TaskCountBadge from './TaskCountBadge.vue';

type Tab = 'pradzia' | 'uzduotys' | 'pranesimai' | 'menu';

const props = defineProps<{
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
  canCreate?: boolean;
  menuOpen?: boolean;
}>();

const emit = defineEmits<{ create: []; menu: [] }>();

const sectionTaskIcon = getEntityTypeDefinition(ModelEnum.TASK)?.icon;

const unreadCount = useUnreadNotificationCount();

// Notifications have no section tab, so the route itself lights Pranešimai.
const onNotifications = (): boolean => {
  void page.url;
  try {
    return Boolean(route().current('notifications.*'));
  } catch {
    return false;
  }
};

const routeTab = computed<Tab | null>(() => {
  if (onNotifications()) {
    return 'pranesimai';
  }

  if (props.activeWorkspace?.key !== 'pradzia') {
    return props.activeWorkspace === undefined ? null : 'menu';
  }

  const section = props.activeSection?.key;

  return section === 'uzduotys' ? section : 'pradzia';
});

// Light the tapped tab straight away rather than after the server answers; a slow phone otherwise feels ignored.
const pending = ref<Tab | null>(null);
const activeTab = computed(() => pending.value ?? routeTab.value);
const menuActive = computed(() => props.menuOpen || activeTab.value === 'menu');

const clearPending = (tab: Tab) => {
  if (pending.value === tab) {
    pending.value = null;
  }
};

const press = (tab: Tab) => {
  pending.value = tab === routeTab.value ? null : tab;
};

const page = usePage();
const { isImpersonating } = useImpersonation();

watch(
  () => page.url,
  () => {
    pending.value = null;
  },
);

// Re-keyed only on a rise, so the badge pops for new notifications but not on every page it reappears on.
const unreadPops = ref(0);

watch(unreadCount, (next, previous) => {
  if (next > previous) {
    unreadPops.value++;
  }
});

const tabClass = (active: boolean) => [
  'group u-touch relative flex flex-1 flex-col items-center justify-center gap-0.5 text-xs transition-colors active:bg-muted',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
  active ? 'font-semibold text-brand' : 'text-muted-foreground',
];

const markerClass = (active: boolean) => [
  'absolute inset-x-0 mx-auto w-8 top-0 h-0.5 origin-center bg-brand-fill transition-transform duration-200 ease-out',
  active ? 'scale-x-100' : 'scale-x-0',
];

const iconClass = 'transition-transform duration-150 ease-out group-active:scale-90';
</script>
