<template>
  <header
    data-slot="shell-top-bar"
    :class="[
      'shrink-0 border-b border-(--border-opaque) bg-background/94 [.a11y-contrast_&]:bg-background',
      home && 'bg-linear-to-r from-brand/[0.08] via-transparent to-transparent',
      // Phones get the context bar instead; a form still needs this bar for its editor controls.
      !focused && 'max-md:hidden',
    ]"
  >
    <div class="mx-auto flex h-14 w-full max-w-7xl items-center gap-2 px-4 sm:px-6 md:h-16 md:gap-3 lg:px-8">
      <Link
        v-if="!focused"
        :href="route('dashboard')"
        prefetch
        :cache-for="SHELL_PREFETCH_CACHE_FOR"
        class="mr-1 flex shrink-0 items-center gap-2 text-foreground transition-colors hover:text-foreground md:mr-3"
      >
        <span
          v-if="home"
          role="img"
          aria-label="VU SA"
          class="h-12 w-28 bg-brand mask-contain mask-center mask-no-repeat"
          :style="{ maskImage: `url(${logoSrc})` }"
        />
        <img v-else :src="logoSrc" alt="VU SA" width="1200" height="428" class="h-10 w-auto dark:invert">
      </Link>

      <!-- A form teleports its editor bar (back, save state, actions, save) in here. Always
           rendered: on a hard load the shell mounts before the form can switch focus on. -->
      <div :id="SHELL_FORM_BAR_ID" :class="focused ? 'flex min-w-0 flex-1 items-center gap-2' : 'contents'" />

      <template v-if="!focused">
        <WorkspacePicker
          data-tour="workspace-picker"
          :home
          class="hidden md:block"
          :workspaces
          :active-workspace
          :active-section
          :show-all-sections
        />

        <div class="flex min-w-0 flex-1 items-center justify-end md:justify-start">
          <PaletteField />
        </div>

        <Button
          v-if="canCreate"
          data-tour="action-create"
          variant="brand"
          size="sm"
          class="hidden h-8 md:inline-flex pointer-coarse:h-11"
          aria-haspopup="dialog"
          @click="emit('create')"
        >
          <MousePointerClick class="size-4" />
          {{ $t('shell.chrome.actions') }}
        </Button>

        <!-- Phones get these from the bottom bar and the menu. -->
        <div class="hidden md:flex md:items-center md:gap-2">
          <SeasonSettingsButton />
          <NotificationsIndicator />
        </div>
        <div data-tour="account-menu" class="hidden md:block">
          <ShellAccountMenu />
        </div>
      </template>
      <slot name="staging-warning" />
    </div>
  </header>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { MousePointerClick } from '@lucide/vue';
import { computed } from 'vue';

import NotificationsIndicator from '@/Components/Layouts/Shell/NotificationsIndicator.vue';
import { Button } from '@/Components/ui/button';
import { SHELL_PREFETCH_CACHE_FOR, type AdminSection, type AdminWorkspace } from '@/Composables/useAdminNavigation';
import { SHELL_FORM_BAR_ID } from '@/Composables/useShellFocus';
import { SeasonSettingsButton } from '@/Features/Admin/Seasons';
import { getAppLogoSrc } from '@/Utils/AppLogo';

import WorkspacePicker from './WorkspacePicker.vue';
import ShellAccountMenu from './ShellAccountMenu.vue';
import PaletteField from './PaletteField.vue';

import type { PageProps } from '@/Types/index';

defineProps<{
  home?: boolean;
  workspaces: AdminWorkspace[];
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
  showAllSections?: boolean;
  /** Hidden, never disabled, when the catalog holds no create action for this user. */
  canCreate?: boolean;
  /** A form is open: navigation chrome gives way to the form's own bar. */
  focused?: boolean;
}>();

const emit = defineEmits<{ create: [] }>();
const page = usePage<PageProps>();
const logoSrc = computed(() => getAppLogoSrc('vusa', page.props.app.locale));
</script>
