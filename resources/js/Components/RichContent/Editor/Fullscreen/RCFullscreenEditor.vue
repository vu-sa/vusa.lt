<template>
  <component
    :is="embedded ? 'div' : Dialog"
    :class="embedded ? 'flex min-h-0 flex-1 flex-col' : undefined"
    :open="true"
    @update:open="(v) => !v && $emit('close')"
  >
    <component
      :is="embedded ? 'div' : DialogContent"
      :class="
        embedded
          ? 'relative min-h-0 flex-1 overflow-hidden border border-border'
          : 'fixed inset-0 top-0 left-0 block h-[100dvh] w-screen max-w-none translate-x-0 translate-y-0 gap-0 overflow-hidden rounded-none border-0 p-0 sm:max-w-none'
      "
      :show-close-button="false"
    >
      <component :is="embedded ? 'h2' : DialogTitle" class="sr-only">
        {{ $t('rich-content.fullscreen_editor') }}
      </component>
      <div class="flex h-full min-h-0 flex-col bg-background text-foreground">
        <!-- Admin chrome, like a form's bar; only the canvas below stands on the public surface. -->
        <div
          ref="bar"
          data-testid="fullscreen-toolbar"
          class="z-40 flex h-14 shrink-0 items-center gap-1 border-b border-border px-2 sm:gap-2 sm:px-4 md:h-16"
        >
          <Button
            v-if="!embedded"
            type="button"
            size="sm"
            variant="outline"
            :title="$t('common.close')"
            @click="$emit('close')"
          >
            <ArrowLeft />
            <span :class="isNarrow && 'sr-only'">{{ $t('common.go_back') }}</span>
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="sm"
            :title="$t('editor.outline')"
            :aria-expanded="outlineOpen"
            @click="outlineOpen = !outlineOpen"
          >
            <ListTree />
            <span :class="isNarrow && 'sr-only'">{{ $t('editor.outline') }}</span>
          </Button>
          <Separator orientation="vertical" class="mx-1 h-5! max-sm:hidden" />
          <Button
            type="button"
            size="icon"
            variant="ghost"
            :title="$t('common.undo')"
            :aria-label="$t('common.undo')"
            :disabled="!history.canUndo"
            @click="history.undo()"
          >
            <Undo2 />
          </Button>
          <Button
            type="button"
            size="icon"
            variant="ghost"
            :title="$t('common.redo')"
            :aria-label="$t('common.redo')"
            :disabled="!history.canRedo"
            @click="history.redo()"
          >
            <Redo2 />
          </Button>

          <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
            <InfoHint
              v-if="!isNarrow"
              :title="$t('rich-content.fullscreen_editor')"
              :text="
                isPreviewing
                  ? $t('rich-content.preview_mode_hint')
                  : $t('rich-content.edit_mode_hint')
              "
            />
            <SegmentedToggle
              v-model="mode"
              class="h-9! pointer-coarse:h-11!"
              voice="sentence"
              :options="modeOptions"
              :label="$t('Rodinys')"
              :icon-only="isNarrow"
            />
            <DarkModeButton v-if="!isNarrow" size="icon" />
            <Button
              type="button"
              variant="brand"
              size="sm"
              data-testid="fullscreen-save"
              :disabled="context?.form.processing || (context && !context.ready.value)"
              @click="context ? context.save() : $emit('save')"
            >
              <Save />
              <span :class="isNarrow && 'sr-only'">{{
                $t(context?.form.processing ? 'common.saving' : 'common.save')
              }}</span>
            </Button>
          </div>
        </div>

        <p
          v-if="context?.error.value"
          class="border-b border-border px-4 py-2 text-sm text-destructive"
          role="alert"
        >
          {{ context.error.value }}
        </p>
        <div class="relative flex min-h-0 flex-1">
          <nav
            v-if="outlineOpen"
            :aria-label="$t('editor.outline')"
            class="absolute inset-y-0 left-0 z-40 w-72 max-w-[85vw] space-y-0.5 overflow-y-auto border-r border-border bg-popover p-2 shadow-lg"
          >
            <button
              v-for="part in contents ?? []"
              :key="getBlockKey(part)"
              type="button"
              :class="OUTLINE_ROW_CLASS"
              @click="
                scrollToBlock(getBlockKey(part));
                outlineOpen = false;
              "
            >
              <component
                :is="getContentType(part.type).icon"
                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium">{{
                  $t(getContentType(part.type).label)
                }}</span>
                <span
                  v-if="hasSummary(part)"
                  class="block truncate text-xs text-muted-foreground"
                  >{{ deriveBlockSummary(part) }}</span
                >
              </span>
            </button>
            <template v-if="outlineAnchors.length">
              <p class="px-3 pt-4 pb-1 text-2xs u-caps text-muted-foreground">
                {{ $t('editor.headings') }}
              </p>
              <button
                v-for="anchor in outlineAnchors"
                :key="anchor.href"
                type="button"
                :class="[OUTLINE_ROW_CLASS, 'text-sm']"
                @click="scrollToAnchor(anchor.href)"
              >
                {{ anchor.title }}
              </button>
            </template>
          </nav>
          <div
            data-surface="public"
            class="flex min-h-0 min-w-0 flex-1 flex-col overflow-x-clip bg-background font-sans text-foreground"
          >
            <div ref="toolbarPortalRef" data-surface="admin" data-rc-smart-toolbar-portal />
            <div
              ref="scrollRoot"
              data-rc-fullscreen-scroll
              class="rc-host min-h-0 flex-1 scroll-pt-16 overflow-y-auto overscroll-contain"
            >
              <main
                ref="canvasRef"
                class="rc-canvas mx-auto py-20 md:py-28"
                style="--rc-measure: 44rem"
              >
                <RCFullscreenCanvasGroup
                  v-for="group in groups"
                  :key="getBlockKey(group.element)"
                  v-model:contents="contents"
                  :group
                  :resolved="resolvedByBlockKey"
                  :bands="bandMap"
                  :preview="isPreviewing"
                  @insert="insertAt"
                  @more="openInsertMenuAt"
                  @move="moveBlock"
                  @remove="removeAt"
                  @form="sideBySideContent = $event"
                />

                <p
                  v-if="(contents?.length ?? 0) === 0 && !isPreviewing"
                  class="py-16 text-center text-sm text-muted-foreground"
                >
                  {{ $t('rich-content.fullscreen_empty') }}
                </p>

                <!-- Trailing insert affordance: doubles as "add the first block" when the
               document is empty (appendType/insertAt(0) are the same operation on an
               empty array), so no separate empty-state control is needed. Always visible
               (not hover-only) — it's the one spot with no block below it whose hover a
               user could stumble onto to discover the control. -->
                <div v-if="!isPreviewing" class="relative">
                  <RCInsertAffordance
                    :quick-add-types
                    always-visible
                    @insert="appendType($event)"
                    @more="openInsertMenuAt(contents?.length ?? 0)"
                  />
                </div>
              </main>
            </div>
          </div>
        </div>
      </div>
    </component>
  </component>

  <!-- "Open in form" escape hatch — the exact same dialog forms mode uses. -->
  <RCSideBySideDialog
    :open="!!sideBySideContent"
    :content="sideBySideContent ?? EMPTY_PART"
    :tenant-id
    @update:open="
      (val) => {
        if (!val) sideBySideContent = null;
      }
    "
    @update:content="updateSideBySideContent"
  />

  <BlockPickerDialog
    :open="insertMenuAt !== null"
    :insert-label="$t('rich-content.insert_content_block')"
    @update:open="
      (val) => {
        if (!val) insertMenuAt = null;
      }
    "
    @select="handleInsertFromMenu"
  />
</template>

<script setup lang="ts">
import { ArrowLeft, Eye, ListTree, Pencil, Redo2, Save, Undo2 } from '@lucide/vue';
import { useElementSize, useEventListener, useResizeObserver, useTimeoutFn } from '@vueuse/core';
import { moveArrayElement } from '@vueuse/integrations/useSortable';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, provide, ref, useTemplateRef, watch } from 'vue';

import InfoHint from '@/Components/Patterns/InfoHint.vue';
import DarkModeButton from '@/Components/Shared/DarkModeButton.vue';
import { SMART_TIPTAP_TOOLBAR_PORTAL_KEY } from '@/Components/TipTap/smartToolbarPortal';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Dialog, DialogContent, DialogTitle } from '@/Components/ui/dialog';
import { Separator } from '@/Components/ui/separator';
import { preferredScrollBehavior } from '@/Composables/useAccessibilityPreferences';

import { resolveBands, type BandResolution } from '../../bandLayout';
import BlockPickerDialog from '../../BlockPickerDialog.vue';
import { useContentPartPreview } from '../../composables/useContentPartPreview';
import { CONTENT_EDITOR_CONTEXT } from '../../contentEditorContext';
import { groupContent } from '../../groupContent';
import { collectHeadingIds, normalizeHeadingAnchors } from '../../headingAnchors';
import { CONTENT_TENANT_ID } from '../../RCForm/formBlockAccess';
import { extractAnchorLinks, type AnchorablePart } from '../../tocAnchors';
import { createContentItem, getContentType, type ContentPart } from '../../Types';
import { deriveBlockSummary } from '../blockSummary';
import { getQuickAddTypes } from '../quickAddTypes';
import RCInsertAffordance from '../RCInsertAffordance.vue';
import RCSideBySideDialog from '../RCSideBySideDialog.vue';
import RCFullscreenCanvasGroup from './RCFullscreenCanvasGroup.vue';
import { ACTIVE_HOTSPOT_KEY, useActiveHotspot } from './useActiveHotspot';

const props = defineProps<{
  tenantId?: number | null;
  embedded?: boolean;
  /** Opens at this block instead of the top. */
  initialBlockKey?: string;
  /** Structural history stays separate from each text editor's undo history. */
  history: {
    commit: () => void;
    undo: () => void;
    redo: () => void;
    canUndo: boolean;
    canRedo: boolean;
  };
}>();

defineEmits<{
  (e: 'close'): void;
  (e: 'save'): void;
}>();

const contents = defineModel<ContentPart[]>('contents');
const mode = ref<'edit' | 'preview'>('edit');
const isPreviewing = computed(() => mode.value === 'preview');
const modeOptions = computed(() => [
  { value: 'edit' as const, label: $t('rich-content.switch_to_edit'), icon: Pencil },
  { value: 'preview' as const, label: $t('rich-content.preview_mode'), icon: Eye },
]);
// The bar also stands in half-width translation panes, so it follows its own width; 0 is "not measured yet".
const { width: barWidth } = useElementSize(useTemplateRef<HTMLElement>('bar'));
const isNarrow = computed(() => barWidth.value > 0 && barWidth.value < 720);
const OUTLINE_ROW_CLASS =
  'flex min-h-11 w-full items-start gap-3 rounded-md px-3 py-2 text-left outline-none transition-colors hover:bg-foreground/[0.07] focus-visible:ring-[3px] focus-visible:ring-ring/40';
const context = inject(CONTENT_EDITOR_CONTEXT, null);
const outlineOpen = ref(false);
const groups = computed(() => groupContent(contents.value ?? []));
const outlineAnchors = computed(() =>
  extractAnchorLinks(contents.value as AnchorablePart[]).flatMap((anchor) => [
    anchor,
    ...anchor.children,
  ]),
);
// Anchors already in the document may be linked to from elsewhere, so a retitle keeps them.
const lockedHeadingIds = collectHeadingIds(contents.value);
watch(contents, (value) => normalizeHeadingAnchors(value, lockedHeadingIds), {
  deep: true,
  immediate: true,
});
function scrollToAnchor(href: string) {
  canvasRef.value
    ?.querySelector(`[id="${href.slice(1)}"]`)
    ?.scrollIntoView({ behavior: preferredScrollBehavior(), block: 'start' });
  outlineOpen.value = false;
}
const canvasRef = ref<HTMLElement | null>(null);
const scrollRoot = ref<HTMLElement | null>(null);
const toolbarPortalRef = ref<HTMLElement | null>(null);

provide(ACTIVE_HOTSPOT_KEY, useActiveHotspot());
provide(SMART_TIPTAP_TOOLBAR_PORTAL_KEY, toolbarPortalRef);
provide(
  CONTENT_TENANT_ID,
  computed(() => props.tenantId ?? null),
);

const quickAddTypes = computed(getQuickAddTypes);

const EMPTY_PART: ContentPart = { type: 'tiptap', json_content: {} };

const hasSummary = (part: ContentPart) => !['', '—'].includes(deriveBlockSummary(part));

function getBlockKey(content: ContentPart): string {
  return String(content.key ?? content.id ?? '');
}

const bandMap = computed<Map<ContentPart, BandResolution>>(() =>
  resolveBands(contents.value ?? []),
);

function findBlock(blockKey: string): HTMLElement | undefined {
  return Array.from(
    canvasRef.value?.querySelectorAll<HTMLElement>('[data-rc-block-key]') ?? [],
  ).find((element) => element.dataset.rcBlockKey === blockKey);
}

function scrollToBlock(blockKey: string): void {
  requestAnimationFrame(() => {
    findBlock(blockKey)?.scrollIntoView({ behavior: preferredScrollBehavior(), block: 'center' });
  });
}

// Blocks above keep growing while images and lists load, so the target is held until things settle or the author acts.
const openingAt = ref(props.initialBlockKey);
const holdOpeningBlock = () => {
  if (openingAt.value)
    findBlock(openingAt.value)?.scrollIntoView({ behavior: 'instant', block: 'start' });
};
const releaseOpeningBlock = () => {
  openingAt.value = undefined;
};
useResizeObserver(canvasRef, holdOpeningBlock);
for (const event of ['wheel', 'pointerdown', 'touchstart', 'keydown'] as const) {
  useEventListener(scrollRoot, event, releaseOpeningBlock, { passive: true });
}
watch(
  canvasRef,
  (canvas) => {
    if (!canvas || !openingAt.value) return;
    requestAnimationFrame(() => {
      holdOpeningBlock();
      findBlock(openingAt.value ?? '')
        ?.querySelector<HTMLElement>('[contenteditable="true"]')
        ?.focus({ preventScroll: true });
    });
    releaseLater();
  },
  { flush: 'post' },
);
const { start: releaseLater } = useTimeoutFn(releaseOpeningBlock, 2000, { immediate: false });

function moveBlock(from: number, to: number): void {
  if (!contents.value || to < 0 || to >= contents.value.length) return;
  const movedBlockKey = getBlockKey(contents.value[from]!);
  props.history.commit();
  moveArrayElement(contents.value, from, to);
  scrollToBlock(movedBlockKey);
  requestAnimationFrame(() => props.history.commit());
}

function removeAt(index: number): void {
  if (!contents.value) return;
  props.history.commit();
  contents.value.splice(index, 1);
  requestAnimationFrame(() => props.history.commit());
}

function insertAt(type: string, index: number): void {
  if (!contents.value) return;
  props.history.commit();
  const item = createContentItem(type);
  item.expanded = true;
  contents.value.splice(index, 0, item);
  requestAnimationFrame(() => props.history.commit());
}

function appendType(type: string): void {
  if (!contents.value) return;
  props.history.commit();
  const item = createContentItem(type);
  item.expanded = true;
  contents.value.push(item);
  requestAnimationFrame(() => props.history.commit());
}

const insertMenuAt = ref<number | null>(null);

function openInsertMenuAt(index: number): void {
  insertMenuAt.value = index;
}

function handleInsertFromMenu(type: string): void {
  if (insertMenuAt.value !== null) {
    insertAt(type, insertMenuAt.value);
  }
  insertMenuAt.value = null;
}

const sideBySideContent = ref<ContentPart | null>(null);

function updateSideBySideContent(value: ContentPart): void {
  sideBySideContent.value = value;
  const index = (contents.value ?? []).findIndex((c) => getBlockKey(c) === getBlockKey(value));
  if (index !== -1 && contents.value) contents.value[index] = value;
}

// Server-resolved preview data for every resolvable block — the full-screen editor has
// no "preview all" toggle to gate this behind, it always shows the real thing. Keyed by
// `getBlockKey()` (saved id or the block's generated client-side key), NOT `content.id`
// — a *saved* id would leave a just-added or still-unsaved block (link-list, event-list,
// news, calendar) with no dynamic data at all until the page is saved once, which is
// exactly the "preview doesn't show the fetched events" gap this fixes.
const { debouncedFetchPreview } = useContentPartPreview(
  () => props.tenantId,
  () =>
    context
      ? { kind: context.kind, record_id: context.form.id, locale: context.form.lang }
      : undefined,
);
const resolvedByBlockKey = ref<Record<string, unknown>>({});

watch(
  () => [contents.value, props.tenantId, context?.form.lang] as const,
  async ([currentContents]) => {
    const resolvableParts = (currentContents ?? []).filter(
      (part) => !!getContentType(part.type).serverResolved,
    );
    if (resolvableParts.length === 0) {
      resolvedByBlockKey.value = {};
      return;
    }
    const resolved = await debouncedFetchPreview(
      resolvableParts.map((part) => ({
        key: getBlockKey(part),
        type: part.type,
        json_content: part.json_content,
        options: part.options ?? null,
      })),
    );
    // `debouncedFetchPreview` resolves a *superseded* call's promise to `undefined`
    // (vueuse's `useDebounceFn`, `rejectOnCancel: false` by default) rather than the
    // newer call's result — e.g. every keystroke on a toolbar's NumberField re-fires this
    // watcher, cancelling the previous in-flight request. Skip the assignment rather than
    // clobbering already-shown data with `undefined`: the call that actually wins the
    // debounce (the latest one) still resolves normally and updates this ref then.
    if (resolved) {
      resolvedByBlockKey.value = resolved;
    }
  },
  { deep: true, immediate: true },
);
</script>
