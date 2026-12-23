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
          size="xs"
          class="gap-2 px-3 text-xs font-semibold uppercase tracking-wide pointer-coarse:h-11"
        >
          <component :is="workspaceIcon(activeWorkspace?.key ?? 'pradzia')" class="size-4 text-brand" />
          <span>{{ activeWorkspace ? $t(activeWorkspace.label) : $t('shell.chrome.workspaces') }}</span>
          <ChevronDown class="size-4 opacity-50 transition-transform" :class="{ 'rotate-180': open }" />
        </Button>
      </PopoverTrigger>

      <!-- Auto-focus is skipped for hover opens alone: a keyboard open lands in the panel and Esc returns to the trigger. -->
      <PopoverContent
        align="start"
        class="relative w-60 p-0 shadow-none"
        @mouseenter="openNow"
        @mouseleave="scheduleClose"
        @focusin="openNow"
        @focusout="scheduleClose"
        @open-auto-focus="skipForHover"
        @close-auto-focus="skipForHover"
      >
        <ul class="py-1">
          <li v-for="workspace in workspaces" :key="workspace.key">
            <Link
              :href="workspaceHref(workspace) ?? '#'"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(workspace.key === activeWorkspace?.key, 'true')"
              data-slot="workspace-link"
              :data-workspace="workspace.key"
              :data-previewed="workspace.key === previewed?.key || undefined"
              :class="[
                'group flex items-start gap-3 border-l-2 py-2.5 pr-3 pl-4 transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11',
                workspace.key === activeWorkspace?.key ? 'border-brand-fill' : 'border-transparent',
                workspace.key === previewed?.key && 'bg-brand/8',
              ]"
              @focus="previewOnKeyboardFocus($event, workspace.key)"
              @keydown="onWorkspaceKeydown"
              @pointerenter="previewOnHover($event, workspace.key)"
              @pointerleave="cancelPreview"
              @pointerdown="pointerType = $event.pointerType"
              @click.capture="previewOnFirstTap($event, workspace.key)"
              @click="close"
            >
              <component :is="workspaceIcon(workspace.key)" :class="['mt-0.5 size-4 shrink-0 transition-colors', workspace.key === previewed?.key ? 'text-brand' : 'text-muted-foreground']" aria-hidden="true" />
              <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-center gap-2">
                  <span data-workspace-name :class="['text-xs leading-5 font-semibold uppercase tracking-wide transition-colors', workspace.key === previewed?.key && 'text-brand']">{{ $t(workspace.label) }}</span>
                  <Badge v-if="workspace.experimental" variant="outline" class="text-[11px]" data-testid="workspace-experimental">{{ $t('shell.chrome.experimental') }}</Badge>
                </span>
                <span v-if="DESCRIBED_WORKSPACES.includes(workspace.key)" class="mt-0.5 block text-xs text-pretty text-muted-foreground">{{ $t(workspace.description) }}</span>
              </span>
              <ChevronRight :class="['mt-0.5 size-4 shrink-0 text-muted-foreground transition-opacity', workspace.key === previewed?.key ? 'opacity-100' : 'opacity-40']" aria-hidden="true" />
            </Link>
          </li>
        </ul>

        <nav
          v-if="previewed"
          ref="pagesEl"
          class="absolute left-full max-h-[calc(100dvh-5rem)] w-72 overflow-y-auto rounded-md border border-border bg-popover py-1"
          :style="{ top: `${pagesTop}px` }"
          :aria-label="$t(previewed.label)"
          data-slot="workspace-pages"
          @pointerenter="cancelPreview"
        >
          <ul>
            <li
              v-for="(section, index) in previewed.sections"
              :key="section.key"
              :class="index > 0 && section.startsGroup && 'mt-1 border-t border-border pt-1'"
            >
              <Link
                :href="sectionHref(section)"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                v-bind="ariaCurrent(isActive(section))"
                :class="[PAGE_CLASS, 'gap-3 px-4 text-foreground', isActive(section) && 'font-semibold text-brand']"
                data-slot="workspace-page"
                @keydown="onPagesKeydown"
                @click="close"
              >
                <component :is="sectionIcon(section)" class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span class="min-w-0 truncate">{{ $t(section.label) }}</span>
              </Link>
              <Link
                v-for="child in section.children"
                :key="child.key"
                :href="sectionChildHref(child)"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                v-bind="ariaCurrent(isActive(section) && activeSectionChild(section)?.key === child.key)"
                :class="[PAGE_CLASS, 'pr-4 pl-11 text-muted-foreground hover:text-foreground']"
                data-slot="workspace-page-child"
                @keydown="onPagesKeydown"
                @click="close"
              >
                <span class="min-w-0 truncate">{{ $t(child.label) }}</span>
              </Link>
            </li>
          </ul>
        </nav>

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
import { ArrowRight, ChevronDown, ChevronRight } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { sectionIcon } from '@/Constants/adminSections';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import {
  activeSectionChild,
  sectionChildHref,
  sectionHref,
  SHELL_PREFETCH_CACHE_FOR,
  workspaceHref,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useHoverPopover } from '@/Composables/useHoverPopover';
import { ariaCurrent } from '@/Utils/ariaCurrent';

const props = defineProps<{
  workspaces: AdminWorkspace[];
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
  /** Whether the user may open `/mano/administration` (Visi skyriai). */
  showAllSections?: boolean;
}>();

/** The two whose names say nothing to a newcomer; the pages beside them explain the rest. */
const DESCRIBED_WORKSPACES = ['pradzia', 'atstovavimas'];
const PAGE_CLASS = 'flex items-center py-2 text-sm transition-colors hover:bg-brand/8 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11';

const isActive = (section: AdminSection): boolean =>
  previewed.value?.key === props.activeWorkspace?.key && section.key === props.activeSection?.key;

const { open, openedByHover, openNow, cancelClose, close, scheduleClose, onOpenChange } = useHoverPopover();

const previewedKey = ref<string>();
const previewed = computed(() => props.workspaces.find(workspace => workspace.key === previewedKey.value));

watch(open, (isOpen) => {
  cancelPreview();
  if (isOpen) {
    previewedKey.value = undefined;
  }
});

/** Long enough to cross other workspaces on the way to the pages without switching to them. */
const PREVIEW_DELAY_MS = 90;
let previewTimer: ReturnType<typeof setTimeout> | undefined;
const pointerType = ref('mouse');

function cancelPreview(): void {
  clearTimeout(previewTimer);
}

onBeforeUnmount(cancelPreview);

function previewOnHover(event: PointerEvent, key: string): void {
  if (event.pointerType === 'touch') {
    return;
  }
  cancelPreview();
  previewTimer = setTimeout(() => {
    previewedKey.value = key;
  }, PREVIEW_DELAY_MS);
}

function previewOnKeyboardFocus(event: FocusEvent, key: string): void {
  if ((event.target as HTMLElement).matches(':focus-visible')) {
    previewedKey.value = key;
  }
}

/** Touch has no hover, so the first tap shows a workspace's pages and the second opens it. */
function previewOnFirstTap(event: MouseEvent, key: string): void {
  if (pointerType.value === 'touch' && previewed.value?.key !== key) {
    event.preventDefault();
    // Inertia's own click handler sits on this same link.
    event.stopImmediatePropagation();
    previewedKey.value = key;
  }
}

const pagesEl = ref<HTMLElement | null>(null);
const pagesTop = ref(0);
const VIEWPORT_MARGIN_PX = 12;

/** Offsets, not client rects: the panel is still scaling in when a keyboard open previews its first workspace. */
function centreOf(element: HTMLElement): number {
  return element.offsetTop + element.offsetHeight / 2;
}

/** The first page sits beside its workspace; a list too long for that moves up just enough to fit. */
watch(previewedKey, () => {
  const pages = pagesEl.value;
  const panel = pages?.parentElement;
  const name = panel?.querySelector<HTMLElement>('[data-previewed] [data-workspace-name]');
  const firstPage = pages?.querySelector<HTMLElement>('a');
  if (!pages || !panel || !name || !firstPage) {
    return;
  }
  pages.scrollTop = 0;
  const beside = centreOf(name) - pages.clientTop - centreOf(firstPage);
  const lowest = window.innerHeight - VIEWPORT_MARGIN_PX - panel.getBoundingClientRect().top - pages.offsetHeight;
  pagesTop.value = Math.max(0, Math.min(beside, lowest));
}, { flush: 'post' });

function moveFocus(event: KeyboardEvent): void {
  const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
  if (!step) {
    return;
  }
  event.preventDefault();
  const links = [...((event.currentTarget as HTMLElement).closest('ul')?.querySelectorAll<HTMLElement>('a') ?? [])];
  links[links.indexOf(event.currentTarget as HTMLElement) + step]?.focus();
}

async function onWorkspaceKeydown(event: KeyboardEvent): Promise<void> {
  if (event.key === 'ArrowRight') {
    event.preventDefault();
    previewedKey.value = (event.currentTarget as HTMLElement).dataset.workspace;
    await nextTick();
    pagesEl.value?.querySelector('a')?.focus();
    return;
  }
  moveFocus(event);
}

function onPagesKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowLeft') {
    event.preventDefault();
    pagesEl.value?.parentElement?.querySelector<HTMLElement>('[data-previewed]')?.focus();
    return;
  }
  moveFocus(event);
}

function skipForHover(event: Event): void {
  if (openedByHover.value) {
    event.preventDefault();
  }
}
</script>
