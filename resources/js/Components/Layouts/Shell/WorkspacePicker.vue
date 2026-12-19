<template>
  <!-- Wrapped in a plain element: reka's Popover root is renderless and swallows fallthrough
       classes, so `class="hidden md:block"` from the caller would otherwise vanish. -->
  <div data-slot="workspace-picker">
    <Popover :open @update:open="onOpenChange">
      <PopoverTrigger
        as-child
        @mouseenter="openNow"
        @mouseleave="scheduleClose"
        @focusin="cancelClose"
        @blur="scheduleClose"
      >
        <Button
          variant="outline"
          :class="home && 'border-brand/25! bg-brand/[0.04]! text-brand hover:bg-brand/10!'"
          size="xs"
          class="gap-2 px-3 text-xs font-semibold uppercase tracking-wide pointer-coarse:h-11"
        >
          <component :is="workspaceIcon(activeWorkspace?.key ?? 'pradzia')" class="size-4 text-brand" />
          <span>{{ activeWorkspace ? $t(activeWorkspace.label) : $t('shell.chrome.workspaces') }}</span>
          <TaskCountBadge v-if="onPradzia" />
          <ChevronDown class="size-4 opacity-50 transition-transform" :class="{ 'rotate-180': open }" />
        </Button>
      </PopoverTrigger>

      <!-- `@close-auto-focus.prevent`: reka returns focus to the trigger on close, and on hover
           that would only be noise. `@open-auto-focus` is prevented for hover opens alone, so a
           keyboard open still lands focus in the panel. -->
      <PopoverContent
        align="start"
        class="w-[26rem] max-w-[calc(100vw-2rem)] p-0 shadow-none"
        @mouseenter="openNow"
        @mouseleave="scheduleClose"
        @focusin="openNow"
        @focusout="scheduleClose"
        @open-auto-focus="onOpenAutoFocus"
        @close-auto-focus.prevent
      >
        <ul>
          <li v-for="workspace in workspaces" :key="workspace.key">
            <Link
              :href="workspaceHref(workspace) ?? '#'"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(workspace.key === activeWorkspace?.key, 'true')"
              :class="[
                'group flex items-start gap-3 border-l-2 px-4 py-3 transition-colors hover:bg-brand/8 focus-visible:bg-brand/8 focus-visible:outline-none',
                workspace.key === activeWorkspace?.key ? 'border-brand-fill' : 'border-transparent',
              ]"
              @click="close"
            >
              <component :is="workspaceIcon(workspace.key)" class="mt-0.5 size-4 shrink-0 text-muted-foreground transition-colors group-hover:text-brand group-focus-visible:text-brand" />
              <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wide transition-colors group-hover:text-brand group-focus-visible:text-brand">{{ $t(workspace.label) }}</span>
                  <Badge v-if="workspace.experimental" variant="outline" class="text-[11px]" data-testid="workspace-experimental">{{ $t('shell.chrome.experimental') }}</Badge>
                </span>
                <span class="block text-sm text-muted-foreground">{{ $t(workspace.description) }}</span>
              </span>
              <TaskCountBadge v-if="workspace.key === 'pradzia'" class="ml-auto mt-0.5" />
            </Link>
            <Link
              v-for="quick in workspace.quickSections ?? []"
              :key="quick.key"
              :href="route(quick.routeName, quick.routeParams)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(isQuickActive(workspace, quick.key), 'page')"
              data-slot="workspace-quick-link"
              :class="[
                'group flex items-center gap-2 border-l-2 py-2 pr-4 pl-11 text-sm text-muted-foreground transition-colors',
                'hover:bg-brand/8 hover:text-brand focus-visible:bg-brand/8 focus-visible:text-brand focus-visible:outline-none pointer-coarse:min-h-11',
                workspace.key === activeWorkspace?.key ? 'border-brand-fill' : 'border-transparent',
                isQuickActive(workspace, quick.key) && 'font-medium text-foreground',
              ]"
              @click="close"
            >
              <CornerDownRight class="size-3.5 shrink-0 opacity-60 transition-colors group-hover:text-brand group-focus-visible:text-brand" aria-hidden="true" />
              <span class="min-w-0 truncate">{{ $t(quick.label) }}</span>
              <ArrowRight class="ml-auto size-3.5 shrink-0 opacity-60 transition-colors group-hover:text-brand group-focus-visible:text-brand" aria-hidden="true" />
            </Link>
          </li>
        </ul>

        <div v-if="showAllSections" class="border-t border-border">
          <Link
            :href="route('administration')"
            prefetch
            :cache-for="SHELL_PREFETCH_CACHE_FOR"
            class="flex items-center justify-between px-4 py-3 text-sm text-muted-foreground transition-colors hover:bg-brand/8 hover:text-brand focus-visible:bg-brand/8 focus-visible:text-brand focus-visible:outline-none"
            @click="close"
          >
            {{ $t('shell.chrome.all_sections') }}
            <ArrowRight class="size-4" />
          </Link>
        </div>
      </PopoverContent>
    </Popover>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRight, ChevronDown, CornerDownRight } from '@lucide/vue';
import { computed } from 'vue';

import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import {
  SHELL_PREFETCH_CACHE_FOR,
  workspaceHref,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useHoverPopover } from '@/Composables/useHoverPopover';
import { ariaCurrent } from '@/Utils/ariaCurrent';

import TaskCountBadge from './TaskCountBadge.vue';

const props = defineProps<{
  home?: boolean;
  workspaces: AdminWorkspace[];
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
  /** Whether the user may open `/mano/administration` (Visi skyriai). */
  showAllSections?: boolean;
}>();

const isQuickActive = (workspace: AdminWorkspace, sectionKey: string): boolean =>
  workspace.key === props.activeWorkspace?.key && props.activeSection?.key === sectionKey;

// The count belongs to Mano alone, so the trigger carries it only there.
const onPradzia = computed(() => props.activeWorkspace?.key === 'pradzia');

const { open, openedByHover, openNow, cancelClose, close, scheduleClose, onOpenChange } = useHoverPopover();

function onOpenAutoFocus(event: Event): void {
  if (openedByHover.value) {
    event.preventDefault();
  }
}
</script>
