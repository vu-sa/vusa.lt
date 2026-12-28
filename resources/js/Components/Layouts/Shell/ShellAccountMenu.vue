<template>
  <DropdownMenu v-model:open="isOpen">
    <DropdownMenuTrigger as-child>
      <Button
        variant="ghost"
        voice="plain"
        data-slot="account-menu-trigger"
        :data-impersonating="impersonatorName ? true : undefined"
        :class="[
          'h-8 gap-2 pr-2.5 pl-3 transition-colors u-touch',
          impersonatorName
            ? 'border border-status-attention-border !bg-status-attention-surface'
            : 'focus-visible:bg-foreground/[0.07]',
        ]"
      >
        <span v-if="impersonatorName" class="sr-only">{{ $t('Prisijungei kaip') }} </span>
        <span class="sr-only">{{
          user?.name ? `${user.name}, ${$t('shell.chrome.account')}` : $t('shell.chrome.account')
        }}</span>
        <span class="relative inline-flex" aria-hidden="true">
          <Avatar class="size-7">
            <AvatarImage v-if="user?.profile_photo_path" :src="user.profile_photo_path" alt="" />
            <AvatarFallback
              class="border border-border bg-secondary text-xs font-semibold text-foreground"
            >
              {{ initials(user?.name) }}
            </AvatarFallback>
          </Avatar>
          <!-- Your own ornament shows here below the 32px other avatars need. -->
          <SeasonAvatarBadge
            v-if="decorationsOn && user?.id"
            :user-id="String(user.id)"
            :size="28"
          />
        </span>
        <span
          :class="[
            'max-w-28 truncate text-xs font-semibold text-foreground',
            !impersonatorName && 'hidden lg:inline',
          ]"
          aria-hidden="true"
          >{{ user?.name }}</span
        >
        <ChevronDown
          class="hidden size-3.5 text-muted-foreground transition-transform duration-200 lg:inline"
          :class="{ 'rotate-180': isOpen }"
          aria-hidden="true"
        />
      </Button>
    </DropdownMenuTrigger>

    <DropdownMenuContent align="end" class="w-64">
      <!-- User Identity Header -->
      <div class="px-2 py-1.5">
        <p class="truncate text-sm font-semibold text-foreground">
          {{ user?.name }}
        </p>
        <p class="truncate text-xs text-muted-foreground">
          {{ user?.email }}
        </p>
        <p v-if="impersonatorName" class="mt-1 truncate text-xs text-status-attention">
          {{ $t('Pradinė paskyra') }}: {{ impersonatorName }}
        </p>
      </div>
      <DropdownMenuItem
        v-if="impersonatorName"
        data-slot="impersonation-stop"
        @select="stopImpersonating"
      >
        <Undo2 />
        <span>{{ $t('Grįžti į savo paskyrą') }}</span>
      </DropdownMenuItem>

      <DropdownMenuSeparator />

      <!-- Account navigation -->
      <DropdownMenuItem as-child>
        <Link :href="route('profile')" prefetch>
          <UserRound />
          <span>{{ $t('shell.chrome.account') }}</span>
        </Link>
      </DropdownMenuItem>
      <DropdownMenuItem as-child>
        <Link :href="route('profile.notifications')" prefetch>
          <Bell />
          <span>{{ $t('shell.account.notifications') }}</span>
        </Link>
      </DropdownMenuItem>

      <DropdownMenuSeparator />

      <!-- Preferences -->
      <DropdownMenuItem data-slot="theme-toggle" @select="toggleDarkMode">
        <Sun v-if="isDark" />
        <Moon v-else />
        <span>{{ $t(isDark ? 'shell.account.light' : 'shell.account.dark') }}</span>
      </DropdownMenuItem>
      <DropdownMenuItem data-slot="language-settings" @select="changeLocale">
        <Languages />
        <span :lang="otherLocale">{{ $t('shell.account.language') }}</span>
      </DropdownMenuItem>

      <DropdownMenuSub>
        <DropdownMenuSubTrigger data-slot="appearance-settings-trigger">
          <Palette />
          <span class="flex-1">{{ $t('shell.account.appearance') }}</span>
          <Badge v-if="appearanceSpotlight.isVisible.value" data-slot="appearance-new-badge">{{
            $t('tutorials.spotlight_eyebrow')
          }}</Badge>
        </DropdownMenuSubTrigger>
        <DropdownMenuSubContent class="w-64">
          <DropdownMenuItem as-child>
            <Link :href="route('profile.appearance')" data-slot="appearance-link">
              <Wallpaper />
              <span class="flex-1">{{ $t('appearance.all_settings') }}</span>
              <Badge v-if="appearanceSpotlight.isVisible.value">{{
                $t('tutorials.spotlight_eyebrow')
              }}</Badge>
            </Link>
          </DropdownMenuItem>
          <SeasonAccountMenuItems />
          <DropdownMenuItem
            data-slot="accessibility-settings-open"
            @select="openAccessibilitySettings"
          >
            <IFluentAccessibility24Regular />
            <span>{{ $t('accessibility.menu_title') }}</span>
          </DropdownMenuItem>
        </DropdownMenuSubContent>
      </DropdownMenuSub>

      <DropdownMenuSeparator />

      <DropdownMenuSub>
        <DropdownMenuSubTrigger>
          <CircleHelp />
          <span>{{ $t('shell.account.help') }}</span>
        </DropdownMenuSubTrigger>
        <DropdownMenuSubContent class="w-64">
          <DropdownMenuItem as-child>
            <a :href="docsBase" target="_blank" rel="noopener noreferrer">
              <BookOpen />
              <span class="flex-1">{{ $t('shell.account.docs') }}</span>
              <ArrowUpRight class="size-3.5 shrink-0" />
            </a>
          </DropdownMenuItem>
          <DropdownMenuItem v-if="hasTour" @select="startTour">
            <Map />
            <span>{{ $t('shell.account.tour') }}</span>
          </DropdownMenuItem>
          <DropdownMenuItem as-child>
            <Link :href="reportProblemHref" prefetch>
              <Bug />
              <span>{{ $t('shell.account.report_problem') }}</span>
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem as-child>
            <a :href="changelogHref" target="_blank" rel="noopener noreferrer">
              <Sparkles />
              <span class="flex-1">{{ $t('shell.account.whats_new') }}</span>
              <ArrowUpRight class="size-3.5 shrink-0" />
            </a>
          </DropdownMenuItem>
        </DropdownMenuSubContent>
      </DropdownMenuSub>

      <DropdownMenuSub>
        <DropdownMenuSubTrigger>
          <Info />
          <span>{{ $t('shell.account.about') }}</span>
        </DropdownMenuSubTrigger>
        <DropdownMenuSubContent class="w-56">
          <DropdownMenuLabel>
            {{ lastUpdateDate ?? 'VU SA' }}
          </DropdownMenuLabel>
          <DropdownMenuItem as-child>
            <a href="https://github.com/vu-sa/vusa.lt" target="_blank" rel="noopener noreferrer">
              <ISimpleIconsGithub />
              <span class="flex-1">GitHub</span>
              <ArrowUpRight class="size-3.5 shrink-0" />
            </a>
          </DropdownMenuItem>
        </DropdownMenuSubContent>
      </DropdownMenuSub>

      <DropdownMenuSeparator />

      <DropdownMenuItem data-slot="start-fm-open" @select="startFm.open">
        <Radio />
        <span>{{ $t('shell.account.start_fm') }}</span>
      </DropdownMenuItem>

      <template v-if="canImpersonate || isStaging">
        <DropdownMenuSeparator />
        <DropdownMenuItem
          v-if="canImpersonate"
          data-slot="impersonation-open"
          @select="openImpersonatePicker"
        >
          <UserCog />
          <span>{{ $t('Apsimesti nariu') }}</span>
        </DropdownMenuItem>
        <DropdownMenuItem
          v-if="isStaging"
          data-slot="staging-details-open"
          @select="openStagingDetails"
        >
          <FlaskConical />
          <span>{{ $t('staging.title') }}</span>
        </DropdownMenuItem>
      </template>

      <DropdownMenuSeparator />

      <!-- Session actions -->
      <DropdownMenuItem variant="destructive" @select="logout">
        <LogOut />
        <span>{{ $t('auth.logout') }}</span>
      </DropdownMenuItem>
      <DropdownMenuItem variant="destructive" @select="logoutMicrosoft">
        <ISimpleIconsMicrosoft />
        <span>{{ $t('auth.logout_microsoft') }}</span>
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>

  <Dialog v-model:open="accessibilityOpen">
    <DialogContent close-at="corner" class="w-80 gap-0 p-0" data-slot="admin-accessibility-dialog">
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
  ArrowUpRight,
  Bell,
  BookOpen,
  Bug,
  ChevronDown,
  CircleHelp,
  FlaskConical,
  Info,
  Languages,
  LogOut,
  Map,
  Moon,
  Palette,
  Radio,
  Sparkles,
  Sun,
  Undo2,
  UserCog,
  UserRound,
  Wallpaper,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import IFluentAccessibility24Regular from '~icons/fluent/accessibility-24-regular';
import ISimpleIconsGithub from '~icons/simple-icons/github';
import ISimpleIconsMicrosoft from '~icons/simple-icons/microsoft';

import AccessibilitySettings from '@/Components/Shared/AccessibilitySettings.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/Components/ui/dialog';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { useDocsUpdateIndicator } from '@/Composables/useDocsUpdateIndicator';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { useLogout } from '@/Composables/useLogout';
import { useShellAccountActions } from '@/Composables/useShellAccountActions';
import { useStartFm } from '@/Composables/useStartFm';
import { useTour } from '@/Composables/useTourProvider';
import { SeasonAccountMenuItems, SeasonAvatarBadge, useSeason } from '@/Features/Admin/Seasons';
import type { PageProps } from '@/Types';
import { initials } from '@/Utils/String';

const page = usePage<PageProps>();
const user = computed(() => page.props.auth?.user);

const { decorationsOn } = useSeason();

const isOpen = ref(false);
const appearanceSpotlight = useFeatureSpotlight('appearance-page-v2');
const accessibilityOpen = ref(false);

function openAccessibilitySettings(): void {
  isOpen.value = false;
  accessibilityOpen.value = true;
}

const { logout, logoutMicrosoft } = useLogout();
const { hasTour, startTour } = useTour();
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
const { lastUpdateDate, docsBase, changelogHref } = useDocsUpdateIndicator();
</script>
