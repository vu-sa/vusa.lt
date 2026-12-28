<template>
  <!-- Wrapped in a plain element: reka's Popover root is renderless and swallows fallthrough
       classes, so `class="hidden md:block"` from the caller would otherwise vanish. -->
  <div data-slot="workspace-picker">
    <Popover :open @update:open="onOpenChange">
      <PopoverTrigger
        as-child
        @pointerenter="unlessTouch($event, openNow)"
        @pointerleave="unlessTouch($event, scheduleClose)"
        @focusin="cancelClose"
        @blur="scheduleClose"
      >
        <Button
          variant="outline"
          size="xs"
          class="gap-2 px-3 text-xs font-semibold tracking-wide uppercase pointer-coarse:h-11"
        >
          <component
            :is="workspaceIcon(activeWorkspace?.key ?? 'pradzia')"
            class="size-4 text-brand"
          />
          <span>{{
            activeWorkspace ? $t(activeWorkspace.label) : $t('shell.chrome.workspaces')
          }}</span>
          <ChevronDown
            class="size-4 opacity-50 transition-transform"
            :class="{ 'rotate-180': open }"
          />
        </Button>
      </PopoverTrigger>

      <!-- Auto-focus is skipped for hover opens alone: a keyboard open lands in the panel and Esc returns to the trigger. -->
      <PopoverContent
        align="start"
        class="relative w-60 p-0"
        @pointerenter="unlessTouch($event, openNow)"
        @pointerleave="unlessTouch($event, scheduleClose)"
        @focusin="openNow"
        @focusout="scheduleClose"
        @open-auto-focus="skipForHover"
        @close-auto-focus="skipForHover"
        @escape-key-down="close"
      >
        <ul ref="workspacesEl" class="p-1">
          <li v-for="workspace in workspaces" :key="workspace.key">
            <Link
              :href="workspaceHref(workspace) ?? '#'"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(workspace.key === activeWorkspace?.key, 'true')"
              data-slot="workspace-link"
              :data-workspace="workspace.key"
              :data-previewed="workspace.key === previewed?.key || undefined"
              :class="
                cn(
                  ROW_CLASS,
                  'static items-start',
                  workspace.key === previewed?.key && 'bg-(--menu-highlight)',
                )
              "
              @focus="previewOnKeyboardFocus($event, workspace.key)"
              @keydown="onWorkspaceKeydown"
              @pointerenter="previewOnHover($event, workspace.key)"
              @pointerleave="cancelPreview"
              @pointerdown="pointerType = $event.pointerType"
              @click.capture="previewOnFirstTap($event, workspace.key)"
              @click="close"
            >
              <component :is="workspaceIcon(workspace.key)" class="mt-0.5" aria-hidden="true" />
              <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-center gap-2">
                  <span data-workspace-name class="font-medium">{{ $t(workspace.label) }}</span>
                  <Badge
                    v-if="workspace.experimental"
                    variant="outline"
                    data-testid="workspace-experimental"
                    >{{ $t('shell.chrome.experimental') }}</Badge
                  >
                </span>
                <span
                  v-if="DESCRIBED_WORKSPACES.includes(workspace.key)"
                  class="block text-xs text-pretty text-muted-foreground"
                  >{{ $t(workspace.description) }}</span
                >
              </span>
              <ChevronRight
                :class="[
                  'mt-0.5 transition-opacity',
                  workspace.key !== previewed?.key && 'opacity-40',
                ]"
                aria-hidden="true"
              />
            </Link>
          </li>
        </ul>

        <!-- One pane for every workspace: it glides to the hovered one and takes its size. -->
        <Transition v-bind="PANE_TRANSITION" @before-leave="retire">
          <nav
            v-if="previewed"
            ref="pagesEl"
            :class="[
              overlayPanelClass,
              'absolute left-full max-h-[calc(100dvh-5rem)] w-64 overflow-y-auto p-1 transition-none',
            ]"
            :style="{ top: `${pagesTop}px` }"
            :aria-label="$t(previewed.label)"
            data-slot="workspace-pages"
            @pointerenter="cancelPreview"
            @scroll="placeInnerPages"
          >
            <ul :key="previewed.key" :class="ROWS_ENTER_CLASS">
              <li
                v-for="item in previewedItems"
                :key="item.key"
                :class="item.startsGroup && '-mx-1 mt-1 border-t border-border px-1 pt-1'"
              >
                <Link
                  :href="menuItemHref(item)"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  v-bind="ariaCurrent(isActive(item))"
                  :class="[ROW_CLASS, item.key === previewedItem?.key && 'bg-(--menu-highlight)']"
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
                  <component :is="menuItemIcon(item)" aria-hidden="true" />
                  <span
                    class="min-w-0 flex-1 truncate"
                    :class="item.featured ? 'font-semibold' : 'font-normal'"
                    >{{ $t(item.label) }}</span
                  >
                  <ChevronRight
                    v-if="item.pages.length > 1"
                    :class="[
                      'transition',
                      item.key !== previewedItem?.key && 'opacity-40',
                      !fitsThirdPane && 'rotate-90',
                    ]"
                    aria-hidden="true"
                  />
                </Link>
                <ul v-if="!fitsThirdPane && item.key === previewedItem?.key" data-inner-pages>
                  <li v-for="section in innerPages(item)" :key="section.key">
                    <Link
                      :href="sectionHref(section)"
                      prefetch
                      :cache-for="SHELL_PREFETCH_CACHE_FOR"
                      v-bind="ariaCurrent(isCurrentPage(section))"
                      :class="cn(ROW_CLASS, 'pl-8')"
                      data-slot="workspace-inner-page"
                      @keydown="onInnerPagesKeydown"
                      @click="close"
                    >
                      <component :is="sectionIcon(section)" aria-hidden="true" />
                      <span class="min-w-0 truncate">{{ $t(section.label) }}</span>
                    </Link>
                  </li>
                </ul>
              </li>
            </ul>
          </nav>
        </Transition>

        <Transition v-bind="PANE_TRANSITION" @before-leave="retire">
          <nav
            v-if="fitsThirdPane && previewedItem"
            ref="innerPagesEl"
            :class="[
              overlayPanelClass,
              'absolute left-[calc(100%+16rem-1px)] max-h-[calc(100dvh-5rem)] w-60 overflow-y-auto p-1 transition-none',
            ]"
            :style="{ top: `${innerPagesTop}px` }"
            :aria-label="$t(previewedItem.label)"
            data-slot="workspace-inner-pages"
            data-inner-pages
            @pointerenter="cancelPreview"
          >
            <ul :key="previewedItem.key" :class="ROWS_ENTER_CLASS">
              <li v-for="section in previewedItem.pages" :key="section.key">
                <Link
                  :href="sectionHref(section)"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  v-bind="ariaCurrent(isCurrentPage(section))"
                  :class="ROW_CLASS"
                  data-slot="workspace-inner-page"
                  @keydown="onInnerPagesKeydown"
                  @click="close"
                >
                  <component :is="sectionIcon(section)" aria-hidden="true" />
                  <span class="min-w-0 truncate">{{ $t(section.label) }}</span>
                </Link>
              </li>
            </ul>
          </nav>
        </Transition>

        <div v-if="showAllSections" class="border-t border-border p-1">
          <Link
            :href="route('administration')"
            prefetch
            :cache-for="SHELL_PREFETCH_CACHE_FOR"
            :class="ROW_CLASS"
            @click="close"
          >
            <LayoutGrid aria-hidden="true" />
            {{ $t('shell.chrome.all_sections') }}
          </Link>
        </div>
      </PopoverContent>
    </Popover>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, LayoutGrid } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { menuRowClass, overlayPanelClass } from '@/Components/ui/menu';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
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
import { menuItemIcon, sectionIcon } from '@/Constants/adminSections';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import { ariaCurrent } from '@/Utils/ariaCurrent';
import { cn } from '@/Utils/Shadcn/utils';

import { usePaneGlide } from './usePaneGlide';

const props = defineProps<{
  workspaces: AdminWorkspace[];
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
  /** Whether the user may open `/mano/administration` (Visi skyriai). */
  showAllSections?: boolean;
}>();

/** The two whose names say nothing to a newcomer; the pages beside them explain the rest. */
const DESCRIBED_WORKSPACES = ['pradzia', 'atstovavimas'];
const ROW_CLASS = `${menuRowClass} hover:bg-(--menu-highlight) focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring`;
const PANE_TRANSITION = {
  enterActiveClass: 'animate-in fade-in-0 duration-120 ease-out',
  leaveActiveClass: 'animate-out fade-out-0 duration-80 ease-out',
};

/** Never from nothing: the pane is already there, only its rows change. */
const ROWS_ENTER_CLASS = 'animate-in fade-in-40 duration-150 ease-out';

/** A closing pane takes no pointer, focus or screen reader. */
const retire = (pane: Element): void => {
  pane.toggleAttribute('inert', true);
};

const isActive = (item: AdminMenuItem): boolean =>
  previewed.value?.key === props.activeWorkspace?.key && holdsSection(item, props.activeSection);

const isCurrentPage = (section: AdminSection): boolean =>
  previewed.value?.key === props.activeWorkspace?.key && section.key === props.activeSection?.key;

const { open, openedByHover, openNow, cancelClose, close, scheduleClose, onOpenChange } =
  useHoverPopover();

/** A tap also enters and leaves, which would close the menu it just opened. */
function unlessTouch(event: PointerEvent, act: () => void): void {
  if (event.pointerType !== 'touch') {
    act();
  }
}

const previewedKey = ref<string>();
const previewed = computed(() =>
  props.workspaces.find((workspace) => workspace.key === previewedKey.value),
);
const previewedItems = computed(() => (previewed.value ? menuItems(previewed.value) : []));
const previewedItemKey = ref<string>();
/** Only an entry that holds more than the page it opens has anything to show. */
const previewedItem = computed(() =>
  previewedItems.value.find((item) => item.key === previewedItemKey.value && item.pages.length > 1),
);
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

const previewOnHover = (event: PointerEvent, key: string) =>
  afterRest(event, () => {
    previewedKey.value = key;
  });

const previewItemOnHover = (event: PointerEvent, key: string) =>
  afterRest(event, () => {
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
  if (
    pointerType.value === 'touch' &&
    item.pages.length > 1 &&
    previewedItem.value?.key !== item.key
  ) {
    event.preventDefault();
    event.stopImmediatePropagation();
    previewedItemKey.value = item.key;
  }
}

const workspacesEl = ref<HTMLElement | null>(null);
const panelEl = () => workspacesEl.value?.parentElement;
const pagesEl = ref<HTMLElement | null>(null);
const pagesTop = ref(0);
const innerPagesEl = ref<HTMLElement | null>(null);
const innerPagesTop = ref(0);
const THIRD_PANE_PX = 240;
const VIEWPORT_MARGIN_PX = 12;
const { rememberPlace: rememberPages, glideTo: glidePagesTo } = usePaneGlide(pagesEl);
const { rememberPlace: rememberInnerPages, glideTo: glideInnerPagesTo } =
  usePaneGlide(innerPagesEl);

watch([previewedKey, previewedItemKey], () => {
  rememberPages();
  rememberInnerPages();
});

/** Offsets, not client rects: the panel is still scaling in when a keyboard open previews its first workspace. */
function centreOf(element: HTMLElement): number {
  return element.offsetTop + element.offsetHeight / 2;
}

/** The first link sits level with what opened the pane; a list too long for that moves up just enough to fit. */
function topFor(pane: HTMLElement, openerCentre: number): number {
  const firstLink = pane.querySelector<HTMLElement>('a');
  const panel = panelEl();
  if (!firstLink || !panel) {
    return 0;
  }
  const beside = openerCentre - pane.clientTop - centreOf(firstLink);
  const lowest =
    window.innerHeight - VIEWPORT_MARGIN_PX - panel.getBoundingClientRect().top - pane.offsetHeight;

  return Math.max(0, Math.min(beside, lowest));
}

watch(
  previewedKey,
  () => {
    const pages = pagesEl.value;
    const panel = panelEl();
    const name = panel?.querySelector<HTMLElement>('[data-previewed] [data-workspace-name]');
    if (!pages || !panel || !name) {
      return;
    }
    pages.scrollTop = 0;
    pagesTop.value = topFor(pages, centreOf(name));
  },
  { flush: 'post' },
);

/** Measured per entry, before it renders: a keyboard open previews its first workspace before the panel is positioned. */
function measureThirdPane(): void {
  const pages = pagesEl.value;
  const panel = panelEl();
  if (pages && panel) {
    fitsThirdPane.value =
      panel.getBoundingClientRect().left +
        panel.offsetWidth +
        pages.offsetWidth +
        THIRD_PANE_PX +
        VIEWPORT_MARGIN_PX <=
      window.innerWidth;
  }
}

function placeInnerPages(): void {
  const pages = pagesEl.value;
  const opener = pages?.querySelector<HTMLElement>('[data-previewed-item]');
  if (pages && opener && innerPagesEl.value) {
    innerPagesTop.value = topFor(
      innerPagesEl.value,
      pagesTop.value + pages.clientTop - pages.scrollTop + centreOf(opener),
    );
  }
}

watch(previewedItemKey, measureThirdPane);
watch(previewedItemKey, placeInnerPages, { flush: 'post' });
// After both panes are placed. The pages also grow and shrink when an entry's own pages open under it.
watch(
  [previewedKey, previewedItemKey],
  () => {
    glidePagesTo(pagesTop.value);
    glideInnerPagesTo(innerPagesTop.value);
  },
  { flush: 'post' },
);

function moveFocus(event: KeyboardEvent): void {
  const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
  if (!step) {
    return;
  }
  event.preventDefault();
  const links = [
    ...((event.currentTarget as HTMLElement).closest('ul')?.querySelectorAll<HTMLElement>('a') ??
      []),
  ];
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
    workspacesEl.value?.querySelector<HTMLElement>('[data-previewed]')?.focus();
    return;
  }
  if (event.key === 'ArrowRight' && item.pages.length > 1) {
    event.preventDefault();
    previewedItemKey.value = item.key;
    await nextTick();
    (innerPagesEl.value ?? pagesEl.value?.querySelector('[data-inner-pages]'))
      ?.querySelector('a')
      ?.focus();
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
