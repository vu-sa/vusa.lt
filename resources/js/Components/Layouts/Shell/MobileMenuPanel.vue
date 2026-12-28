<template>
  <!-- A full-viewport panel, not a sheet — the same gesture as the public mobile menu
       (`Public/Nav/Mobile/MobileNavigation.vue`): the menu is the page itself. -->
  <Teleport to="body">
    <Transition
      enter-active-class="transition-[opacity,translate] duration-200 ease-out"
      leave-active-class="transition-[opacity,translate] duration-150 ease-in"
      enter-from-class="translate-y-2 opacity-0"
      leave-to-class="translate-y-2 opacity-0"
    >
      <!-- Traps Tab while open and hands focus back to Meniu on close. -->
      <FocusScope
        v-if="open"
        as="div"
        trapped
        loop
        data-slot="mobile-menu-panel"
        class="fixed inset-0 z-[60] flex flex-col bg-background text-foreground md:hidden"
        role="dialog"
        aria-modal="true"
        :aria-label="$t('shell.chrome.menu')"
        @mount-auto-focus="focusClose"
      >
        <div class="flex h-14 shrink-0 items-center justify-between border-b border-border px-4">
          <span class="flex items-baseline gap-1 text-sm font-semibold tracking-wide uppercase">
            <span>{{ $t('shell.chrome.product').split(' ')[0] }}</span>
            <span class="text-brand">{{
              $t('shell.chrome.product').split(' ').slice(1).join(' ')
            }}</span>
          </span>
          <Button
            ref="closeRef"
            variant="ghost"
            size="icon"
            class="u-touch"
            :aria-label="$t('shell.chrome.close_menu')"
            @click="close"
          >
            <X class="size-5" />
          </Button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
          <ul>
            <li
              v-for="workspace in workspaces"
              :key="workspace.key"
              class="border-b border-border"
              data-slot="mobile-menu-workspace"
            >
              <button
                type="button"
                :class="[
                  'flex w-full items-center justify-between gap-3 px-4 py-4 text-left',
                  'text-base font-semibold tracking-wide text-foreground uppercase',
                  'transition-colors hover:text-brand',
                  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                ]"
                :aria-expanded="expandedWorkspaceKey === workspace.key"
                :aria-controls="`mobile-menu-sections-${workspace.key}`"
                @click="toggleWorkspace(workspace.key)"
              >
                <span class="flex items-center gap-2">
                  <component
                    :is="workspaceIcon(workspace.key)"
                    class="size-4 shrink-0 text-brand"
                    aria-hidden="true"
                  />
                  {{ $t(workspace.label) }}
                  <Badge v-if="workspace.experimental" variant="outline">{{
                    $t('shell.chrome.experimental')
                  }}</Badge>
                </span>
                <Plus
                  :class="[
                    'size-5 shrink-0 text-brand transition-transform duration-200',
                    expandedWorkspaceKey === workspace.key && 'rotate-45',
                  ]"
                  aria-hidden="true"
                />
              </button>
              <ul
                v-show="expandedWorkspaceKey === workspace.key"
                :id="`mobile-menu-sections-${workspace.key}`"
                class="bg-(--inset) pb-2"
              >
                <li
                  v-for="item in menuItems(workspace)"
                  :key="item.key"
                  :class="
                    item.startsGroup
                      ? 'mt-2 border-t border-border pt-2'
                      : 'border-t border-border/50'
                  "
                >
                  <Link
                    :href="menuItemHref(item)"
                    prefetch
                    :cache-for="SHELL_PREFETCH_CACHE_FOR"
                    v-bind="ariaCurrent(isCurrent(workspace, item.pages[0]))"
                    :class="[
                      'flex items-center gap-2 border-l-2 py-3 pr-4 pl-11 text-sm u-touch',
                      'transition-colors hover:text-brand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                      item.pages.some((section) => isCurrent(workspace, section))
                        ? 'border-l-brand-fill font-semibold text-foreground'
                        : 'border-l-transparent font-medium text-foreground',
                    ]"
                    @click="close"
                  >
                    <span class="flex-1">{{ $t(item.label) }}</span>
                    <TaskCountBadge v-if="workspace.key === 'pradzia' && item.key === 'uzduotys'" />
                  </Link>
                  <Link
                    v-for="section in innerPages(item)"
                    :key="section.key"
                    :href="sectionHref(section)"
                    prefetch
                    :cache-for="SHELL_PREFETCH_CACHE_FOR"
                    v-bind="ariaCurrent(isCurrent(workspace, section))"
                    :class="[
                      'flex items-center py-3 pr-4 pl-16 text-sm transition-colors u-touch hover:text-brand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                      isCurrent(workspace, section) ? 'text-brand' : 'text-muted-foreground',
                    ]"
                    data-slot="mobile-menu-section-child"
                    @click="close"
                  >
                    {{ $t(section.label) }}
                  </Link>
                </li>
              </ul>
            </li>
          </ul>

          <Link
            :href="route('administration')"
            prefetch
            :cache-for="SHELL_PREFETCH_CACHE_FOR"
            v-bind="ariaCurrent(onAllSections)"
            :class="[ROW_CLASS, 'border-b border-border']"
            data-slot="mobile-menu-all-sections"
            @click="close"
          >
            <LayoutGrid class="size-5 text-muted-foreground" aria-hidden="true" />
            <span class="flex-1">{{ $t('shell.chrome.all_sections') }}</span>
            <ArrowRight class="size-4 text-muted-foreground" aria-hidden="true" />
          </Link>

          <div class="border-b border-border py-2">
            <p
              class="px-4 py-1.5 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
              {{ $t('shell.chrome.account') }}
            </p>
            <div v-if="user" class="px-4 py-1.5">
              <span class="block truncate text-sm font-semibold text-foreground">{{
                user.name
              }}</span>
              <span class="block truncate text-xs text-muted-foreground">{{ user.email }}</span>
              <span
                v-if="impersonatorName"
                class="mt-1 block truncate text-xs text-status-attention"
              >
                {{ $t('Pradinė paskyra') }}: {{ impersonatorName }}
              </span>
            </div>
            <ul>
              <li v-if="impersonatorName">
                <button
                  type="button"
                  :class="ROW_CLASS"
                  data-slot="mobile-menu-impersonation-stop"
                  @click="stopImpersonating"
                >
                  <Undo2 class="size-5 text-status-attention" />
                  {{ $t('Grįžti į savo paskyrą') }}
                </button>
              </li>
              <li>
                <Link
                  :href="route('profile')"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  :class="ROW_CLASS"
                  @click="close"
                >
                  <UserRound class="size-5 text-muted-foreground" />
                  {{ $t('shell.chrome.account') }}
                </Link>
              </li>
              <li>
                <Link
                  :href="route('profile.notifications')"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  :class="ROW_CLASS"
                  @click="close"
                >
                  <Bell class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.notifications') }}
                </Link>
              </li>
            </ul>
          </div>

          <div class="border-b border-border py-2">
            <p
              class="px-4 py-1.5 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
              {{ $t('shell.account.appearance') }}
            </p>
            <ul>
              <li>
                <button type="button" :class="ROW_CLASS" @click="toggleDarkMode">
                  <span class="flex items-center gap-3">
                    <Sun v-if="isDark" class="size-5 text-muted-foreground" />
                    <Moon v-else class="size-5 text-muted-foreground" />
                    {{ $t(isDark ? 'shell.account.light' : 'shell.account.dark') }}
                  </span>
                </button>
              </li>
              <li>
                <Link
                  :href="route('profile.appearance')"
                  :class="ROW_CLASS"
                  data-slot="mobile-menu-appearance"
                  @click="close"
                >
                  <span class="flex items-center gap-3">
                    <Wallpaper class="size-5 text-muted-foreground" />
                    {{ $t('appearance.all_settings') }}
                    <Badge v-if="appearanceSpotlight.isVisible.value">{{
                      $t('tutorials.spotlight_eyebrow')
                    }}</Badge>
                  </span>
                </Link>
              </li>
              <li>
                <button type="button" :class="ROW_CLASS" @click="changeLocale">
                  <span class="flex items-center gap-3">
                    <Languages class="size-5 text-muted-foreground" />
                    <span :lang="otherLocale">{{ $t('shell.account.language') }}</span>
                  </span>
                </button>
              </li>
              <li>
                <button
                  type="button"
                  :class="ROW_CLASS"
                  data-slot="mobile-menu-accessibility"
                  @click="openAccessibility"
                >
                  <IFluentAccessibility24Regular class="size-5 text-muted-foreground" />
                  {{ $t('accessibility.menu_title') }}
                </button>
              </li>
              <li v-if="season">
                <SeasonSettingsButton variant="row" @navigate="close" />
              </li>
            </ul>
          </div>

          <div class="border-b border-border py-2">
            <p
              class="px-4 py-1.5 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
              {{ $t('shell.account.help') }}
            </p>
            <ul>
              <li>
                <a
                  :href="docsBase"
                  target="_blank"
                  rel="noopener noreferrer"
                  :class="ROW_CLASS"
                  @click="close"
                >
                  <BookOpen class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.docs') }}
                </a>
              </li>
              <li v-if="hasTour">
                <button
                  type="button"
                  data-slot="mobile-menu-tour"
                  :class="ROW_CLASS"
                  @click="replayTour"
                >
                  <Map class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.tour') }}
                </button>
              </li>
              <li>
                <Link :href="reportProblemHref" prefetch :class="ROW_CLASS" @click="close">
                  <Bug class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.report_problem') }}
                </Link>
              </li>
              <li>
                <a
                  :href="changelogHref"
                  target="_blank"
                  rel="noopener noreferrer"
                  :class="ROW_CLASS"
                  @click="close"
                >
                  <Sparkles class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.whats_new') }}
                </a>
              </li>
            </ul>
          </div>

          <div class="border-b border-border py-2">
            <ul>
              <li>
                <button
                  type="button"
                  :class="ROW_CLASS"
                  @click="
                    startFm.open();
                    close();
                  "
                >
                  <Radio class="size-5 text-muted-foreground" />
                  {{ $t('shell.account.start_fm') }}
                </button>
              </li>
            </ul>
          </div>

          <div class="py-2">
            <ul>
              <li v-if="canImpersonate">
                <button
                  type="button"
                  :class="ROW_CLASS"
                  data-slot="mobile-menu-impersonate"
                  @click="closeThen(openImpersonatePicker)"
                >
                  <UserCog class="size-5 text-muted-foreground" />
                  {{ $t('Apsimesti nariu') }}
                </button>
              </li>
              <li v-if="isStaging">
                <button
                  type="button"
                  :class="ROW_CLASS"
                  data-slot="mobile-menu-staging"
                  @click="closeThen(openStagingDetails)"
                >
                  <FlaskConical class="size-5 text-muted-foreground" />
                  {{ $t('staging.title') }}
                </button>
              </li>
              <li>
                <button
                  type="button"
                  :class="cn(ROW_CLASS, 'text-destructive')"
                  data-slot="mobile-menu-logout"
                  @click="logout"
                >
                  <LogOut class="size-5" />
                  {{ $t('auth.logout') }}
                </button>
              </li>
              <li>
                <button
                  type="button"
                  :class="cn(ROW_CLASS, 'text-destructive')"
                  data-slot="mobile-menu-logout-microsoft"
                  @click="logoutMicrosoft"
                >
                  <ISimpleIconsMicrosoft class="size-5" />
                  {{ $t('auth.logout_microsoft') }}
                </button>
              </li>
            </ul>
          </div>
        </div>
      </FocusScope>
    </Transition>
  </Teleport>

  <Dialog v-model:open="accessibilityOpen">
    <DialogContent close-at="corner" class="w-80 gap-0 p-0" data-slot="mobile-accessibility-dialog">
      <DialogTitle class="sr-only">
        {{ $t('accessibility.menu_title') }}
      </DialogTitle>
      <AccessibilitySettings />
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
  ArrowRight,
  Bell,
  BookOpen,
  Bug,
  FlaskConical,
  Languages,
  LayoutGrid,
  LogOut,
  Map,
  Moon,
  Plus,
  Radio,
  Sparkles,
  Sun,
  Undo2,
  UserCog,
  UserRound,
  Wallpaper,
  X,
} from '@lucide/vue';
import { onKeyStroke, useScrollLock } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { FocusScope } from 'reka-ui';
import { computed, nextTick, ref, watch } from 'vue';
import IFluentAccessibility24Regular from '~icons/fluent/accessibility-24-regular';
import ISimpleIconsMicrosoft from '~icons/simple-icons/microsoft';

import AccessibilitySettings from '@/Components/Shared/AccessibilitySettings.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/Components/ui/dialog';
import {
  innerPages,
  menuItemHref,
  menuItems,
  sectionHref,
  SHELL_PREFETCH_CACHE_FOR,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useDocsUpdateIndicator } from '@/Composables/useDocsUpdateIndicator';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { useLogout } from '@/Composables/useLogout';
import { useShellAccountActions } from '@/Composables/useShellAccountActions';
import { useStartFm } from '@/Composables/useStartFm';
import { useTour } from '@/Composables/useTourProvider';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import { SeasonSettingsButton, useSeason } from '@/Features/Admin/Seasons';
import type { PageProps } from '@/Types/index';
import { ariaCurrent } from '@/Utils/ariaCurrent';
import { cn } from '@/Utils/Shadcn/utils';

import TaskCountBadge from './TaskCountBadge.vue';

const props = defineProps<{
  workspaces: AdminWorkspace[];
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
}>();

const open = defineModel<boolean>('open', { default: false });
const expandedWorkspaceKey = ref<string | null>(props.activeWorkspace?.key ?? null);

const page = usePage<PageProps>();
const user = computed(() => page.props.auth?.user);

const ROW_CLASS = [
  'u-touch flex w-full items-center gap-3 px-4 py-3 text-left text-sm text-foreground transition-colors hover:bg-foreground/[0.05]',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
].join(' ');

const onAllSections = computed(() => {
  void page.url;
  try {
    return Boolean(route().current('administration'));
  } catch {
    return false;
  }
});

const closeRef = ref<{ $el: HTMLElement } | null>(null);
const scrollLock = useScrollLock(typeof document === 'undefined' ? null : document.body);

const { logout, logoutMicrosoft } = useLogout();
const startFm = useStartFm();
const {
  isDark,
  otherLocale,
  reportProblemHref,
  toggleDarkMode,
  changeLocale,
  canImpersonate,
  impersonatorName,
  openImpersonatePicker,
  stopImpersonating,
  isStaging,
  openStagingDetails,
} = useShellAccountActions();
const { season } = useSeason();
const appearanceSpotlight = useFeatureSpotlight('appearance-page-v2');

const { docsBase, changelogHref } = useDocsUpdateIndicator();

const isCurrent = (workspace: AdminWorkspace, section: AdminSection | undefined) =>
  section !== undefined &&
  section.key === props.activeSection?.key &&
  workspace.key === props.activeWorkspace?.key;

function toggleWorkspace(key: string): void {
  expandedWorkspaceKey.value = expandedWorkspaceKey.value === key ? null : key;
}

const close = () => {
  open.value = false;
};

const { hasTour, startTour } = useTour();

const accessibilityOpen = ref(false);

// The panel traps focus and covers the page, so it has to be gone before a dialog or the tour opens.
function closeThen(open: () => void): void {
  close();
  nextTick(open);
}

function openAccessibility(): void {
  closeThen(() => {
    accessibilityOpen.value = true;
  });
}

function replayTour(): void {
  closeThen(startTour);
}

function focusClose(event: Event): void {
  event.preventDefault();
  closeRef.value?.$el?.focus();
}

watch(open, (isOpen) => {
  scrollLock.value = isOpen;

  if (isOpen) {
    expandedWorkspaceKey.value = props.activeWorkspace?.key ?? null;
  }
});

watch(() => page.url, close);

onKeyStroke('Escape', () => {
  if (open.value) {
    close();
  }
});
</script>
