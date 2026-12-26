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
        @escape-key-down="close"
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
                  <Badge v-if="workspace.experimental" variant="outline" data-testid="workspace-experimental">{{ $t('shell.chrome.experimental') }}</Badge>
                </span>
                <span v-if="DESCRIBED_WORKSPACES.includes(workspace.key)" class="mt-0.5 block text-xs text-pretty text-muted-foreground">{{ $t(workspace.description) }}</span>
              </span>
              <ChevronRight :class="['mt-0.5 size-4 shrink-0 text-muted-foreground transition duration-200', workspace.key === previewed?.key ? 'translate-x-0.5 opacity-100' : 'opacity-40']" aria-hidden="true" />
            </Link>
          </li>
        </ul>

        <Transition
          enter-active-class="transition-[opacity,translate] duration-200 ease-out"
          enter-from-class="-translate-x-3 opacity-0"
          leave-active-class="pointer-events-none transition-[opacity,translate] duration-150 ease-in"
          leave-to-class="-translate-x-2 opacity-0"
        >
          <nav
            v-if="previewed"
            ref="pagesEl"
            class="absolute left-full max-h-[calc(100dvh-5rem)] w-64 overflow-y-auto rounded-md border border-border bg-popover py-2"
            :style="{ top: `${pagesTop}px` }"
            :aria-label="$t(previewed.label)"
            data-slot="workspace-pages"
            @pointerenter="cancelPreview"
            @scroll="placeInnerPages"
          >
            <ul :key="previewed.key" :class="LIST_CLASS">
              <li
                v-for="item in previewedItems"
                :key="item.key"
                :class="item.startsGroup && 'mt-2 border-t border-border pt-2'"
              >
                <Link
                  :href="menuItemHref(item)"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  v-bind="ariaCurrent(isActive(item))"
                  :class="[
                    PAGE_CLASS,
                    'pl-3.5 font-medium',
                    isActive(item) ? 'border-brand-fill text-brand' : 'border-transparent text-foreground',
                    item.key === previewedItem?.key && 'bg-brand/8 text-brand',
                  ]"
                  data-slot="workspace-page"
                  :data-page="item.key"
                  :data-previewed-item="item.key === previewedItem?.key || undefined"
                  @focus="previewItemOnKeyboardFocus($event, item.key)"
                  @keydown="onPagesKeydown($event, item)"
                  @pointerenter="previewItemOnHover($event, item.key)"
                  @pointerleave="cancelPreview"
                  @pointerdown="pointerType = $event.pointerType"
                  @click.capture="previewItemOnFirstTap($event, item)"
                  @click="close"
                >
                  <component :is="menuItemIcon(item)" :class="['size-4 shrink-0', isActive(item) || item.key === previewedItem?.key ? 'text-brand' : 'text-muted-foreground']" aria-hidden="true" />
                  <span class="min-w-0 flex-1 truncate">{{ $t(item.label) }}</span>
                  <ChevronRight
                    v-if="item.pages.length > 1"
                    :class="['size-4 shrink-0 text-muted-foreground transition duration-200', item.key === previewedItem?.key ? 'opacity-100' : 'opacity-40', item.key === previewedItem?.key && (fitsThirdPane ? 'translate-x-0.5' : 'rotate-90')]"
                    aria-hidden="true"
                  />
                </Link>
                <Transition
                  enter-active-class="transition-[grid-template-rows,opacity] duration-200 ease-out"
                  enter-from-class="grid-rows-[0fr]! opacity-0"
                  leave-active-class="pointer-events-none transition-[grid-template-rows,opacity] duration-150 ease-in"
                  leave-to-class="grid-rows-[0fr]! opacity-0"
                >
                  <div v-if="!fitsThirdPane && item.key === previewedItem?.key" class="grid grid-rows-[1fr]" :data-inner-pages="item.key">
                    <ul class="min-h-0 overflow-clip">
                      <li v-for="section in innerPages(item)" :key="section.key">
                        <Link
                          :href="sectionHref(section)"
                          prefetch
                          :cache-for="SHELL_PREFETCH_CACHE_FOR"
                          v-bind="ariaCurrent(isCurrentPage(section))"
                          :class="[PAGE_CLASS, 'border-transparent pl-8 font-medium', isCurrentPage(section) ? 'text-brand' : 'text-foreground']"
                          data-slot="workspace-inner-page"
                          @keydown="onInnerPagesKeydown"
                          @click="close"
                        >
                          <component :is="sectionIcon(section)" :class="['size-4 shrink-0', isCurrentPage(section) ? 'text-brand' : 'text-muted-foreground']" aria-hidden="true" />
                          <span class="min-w-0 truncate">{{ $t(section.label) }}</span>
                        </Link>
                      </li>
                    </ul>
                  </div>
                </Transition>
              </li>
            </ul>
          </nav>
        </Transition>

        <Transition
          enter-active-class="transition-[opacity,translate] duration-200 ease-out"
          enter-from-class="-translate-x-3 opacity-0"
          leave-active-class="pointer-events-none transition-[opacity,translate] duration-150 ease-in"
          leave-to-class="-translate-x-2 opacity-0"
        >
          <nav
            v-if="fitsThirdPane && previewedItem"
            ref="innerPagesEl"
            class="absolute left-[calc(100%+16rem-1px)] max-h-[calc(100dvh-5rem)] w-60 overflow-y-auto rounded-md border border-border bg-popover py-2"
            :style="{ top: `${innerPagesTop}px` }"
            :aria-label="$t(previewedItem.label)"
            data-slot="workspace-inner-pages"
            :data-inner-pages="previewedItem.key"
            @pointerenter="cancelPreview"
          >
            <ul :key="previewedItem.key" :class="LIST_CLASS">
              <li v-for="section in previewedItem.pages" :key="section.key">
                <Link
                  :href="sectionHref(section)"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  v-bind="ariaCurrent(isCurrentPage(section))"
                  :class="[PAGE_CLASS, 'pl-3.5 font-medium', isCurrentPage(section) ? 'border-brand-fill text-brand' : 'border-transparent text-foreground']"
                  data-slot="workspace-inner-page"
                  @keydown="onInnerPagesKeydown"
                  @click="close"
                >
                  <component :is="sectionIcon(section)" :class="['size-4 shrink-0', isCurrentPage(section) ? 'text-brand' : 'text-muted-foreground']" aria-hidden="true" />
                  <span class="min-w-0 truncate">{{ $t(section.label) }}</span>
                </Link>
              </li>
            </ul>
          </nav>
        </Transition>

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
import { menuItemIcon, sectionIcon } from '@/Constants/adminSections';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import {
  holdsSection,
  innerPages,
  menuItemHref,
  menuItems,
  sectionHref,
  SHELL_PREFETCH_CACHE_FOR,
  workspaceHref,
  type AdminMenuItem,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useHoverPopover } from '@/Composables/useHoverPopover';
import { usePaneGlide } from '@/Composables/usePaneGlide';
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
const PAGE_CLASS = 'flex items-center gap-3 border-l-2 py-2 pr-3 text-sm transition-colors hover:bg-brand/8 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11';
/** A new list fades in while its pane glides to it. */
const LIST_CLASS = 'animate-in fade-in-0 duration-200';

const isActive = (item: AdminMenuItem): boolean =>
  previewed.value?.key === props.activeWorkspace?.key && holdsSection(item, props.activeSection);

const isCurrentPage = (section: AdminSection): boolean =>
  previewed.value?.key === props.activeWorkspace?.key && section.key === props.activeSection?.key;

const { open, openedByHover, openNow, cancelClose, close, scheduleClose, onOpenChange } = useHoverPopover();

const previewedKey = ref<string>();
const previewed = computed(() => props.workspaces.find(workspace => workspace.key === previewedKey.value));
const previewedItems = computed(() => previewed.value ? menuItems(previewed.value) : []);
const previewedItemKey = ref<string>();
/** Only an entry that holds more than the page it opens has anything to show. */
const previewedItem = computed(() => previewedItems.value.find(item => item.key === previewedItemKey.value && item.pages.length > 1));
/** Beside the pages when there is room; on a narrow tablet the inner pages open under their entry. */
const fitsThirdPane = ref(true);

watch(previewedKey, () => {
  previewedItemKey.value = undefined;
});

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

function afterRest(event: PointerEvent, preview: () => void): void {
  if (event.pointerType === 'touch') {
    return;
  }
  cancelPreview();
  previewTimer = setTimeout(preview, PREVIEW_DELAY_MS);
}

const previewOnHover = (event: PointerEvent, key: string) => afterRest(event, () => {
  previewedKey.value = key;
});

const previewItemOnHover = (event: PointerEvent, key: string) => afterRest(event, () => {
  previewedItemKey.value = key;
});

function previewItemOnKeyboardFocus(event: FocusEvent, key: string): void {
  if ((event.target as HTMLElement).matches(':focus-visible')) {
    previewedItemKey.value = key;
  }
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

function previewItemOnFirstTap(event: MouseEvent, item: AdminMenuItem): void {
  if (pointerType.value === 'touch' && item.pages.length > 1 && previewedItem.value?.key !== item.key) {
    event.preventDefault();
    event.stopImmediatePropagation();
    previewedItemKey.value = item.key;
  }
}

const pagesEl = ref<HTMLElement | null>(null);
const pagesTop = ref(0);
const innerPagesEl = ref<HTMLElement | null>(null);
const innerPagesTop = ref(0);
const THIRD_PANE_PX = 240;
const VIEWPORT_MARGIN_PX = 12;

/** Offsets, not client rects: the panel is still scaling in when a keyboard open previews its first workspace. */
function centreOf(element: HTMLElement): number {
  return element.offsetTop + element.offsetHeight / 2;
}

/** The first link sits level with what opened the pane; a list too long for that moves up just enough to fit. */
function topFor(pane: HTMLElement, openerCentre: number): number {
  const firstLink = pane.querySelector<HTMLElement>('a');
  const panel = pane.parentElement;
  if (!firstLink || !panel) {
    return 0;
  }
  const beside = openerCentre - pane.clientTop - centreOf(firstLink);
  const lowest = window.innerHeight - VIEWPORT_MARGIN_PX - panel.getBoundingClientRect().top - pane.offsetHeight;

  return Math.max(0, Math.min(beside, lowest));
}

const pagesGlide = usePaneGlide(pagesEl);
const innerPagesGlide = usePaneGlide(innerPagesEl);

watch(previewedKey, pagesGlide.remember);
watch(previewedKey, () => {
  const pages = pagesEl.value;
  const panel = pages?.parentElement;
  const name = panel?.querySelector<HTMLElement>('[data-previewed] [data-workspace-name]');
  if (!pages || !panel || !name) {
    return;
  }
  pages.scrollTop = 0;
  pagesTop.value = topFor(pages, centreOf(name));
  pagesGlide.glideTo(pagesTop.value);
}, { flush: 'post' });

/** Measured per entry, before it renders: a keyboard open previews its first workspace before the panel is positioned. */
function measureThirdPane(): void {
  const pages = pagesEl.value;
  const panel = pages?.parentElement;
  if (pages && panel) {
    fitsThirdPane.value = panel.getBoundingClientRect().left + panel.offsetWidth + pages.offsetWidth + THIRD_PANE_PX + VIEWPORT_MARGIN_PX <= window.innerWidth;
  }
}

function placeInnerPages(): void {
  const pages = pagesEl.value;
  const opener = pages?.querySelector<HTMLElement>('[data-previewed-item]');
  if (pages && opener && innerPagesEl.value) {
    innerPagesTop.value = topFor(innerPagesEl.value, pagesTop.value + pages.clientTop - pages.scrollTop + centreOf(opener));
  }
}

watch(previewedItemKey, () => {
  measureThirdPane();
  innerPagesGlide.remember();
});
watch(previewedItemKey, () => {
  placeInnerPages();
  innerPagesGlide.glideTo(innerPagesTop.value);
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

async function onPagesKeydown(event: KeyboardEvent, item: AdminMenuItem): Promise<void> {
  if (event.key === 'ArrowLeft') {
    event.preventDefault();
    pagesEl.value?.parentElement?.querySelector<HTMLElement>('[data-previewed]')?.focus();
    return;
  }
  if (event.key === 'ArrowRight' && item.pages.length > 1) {
    event.preventDefault();
    previewedItemKey.value = item.key;
    await nextTick();
    pagesEl.value?.parentElement?.querySelector<HTMLElement>(`[data-inner-pages="${item.key}"] a`)?.focus();
    return;
  }
  moveFocus(event);
}

function onInnerPagesKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowLeft') {
    event.preventDefault();
    pagesEl.value?.querySelector<HTMLElement>('[data-previewed-item]')?.focus();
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
