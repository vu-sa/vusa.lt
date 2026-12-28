<template>
  <PaletteDialog
    v-model:open="isOpen"
    :title="$t('Komandų paletė')"
    :description="$t('Ieškok veiksmų, posėdžių ir darbotvarkės klausimų')"
  >
    <!-- Custom search input (not CommandInput to avoid internal filtering) -->
    <div class="relative flex h-14 items-center gap-3 border-b border-border px-4 pr-12">
      <Search class="size-4 shrink-0 text-muted-foreground" />
      <input
        ref="searchInputRef"
        v-model="query"
        type="text"
        :placeholder="$t('shell.chrome.search_field')"
        :aria-label="$t('shell.chrome.search_field')"
        class="h-14 flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground sm:text-sm"
        @keydown.escape="close"
        @keydown.down="focusFirstResult"
      />
      <TopProgressBar :active="isSearching" class="absolute inset-x-0 -bottom-px" />
    </div>

    <PaletteResults v-model:searching="isSearching" />

    <!-- Footer with keyboard hints -->
    <div
      class="hidden items-center gap-5 border-t border-border bg-secondary/50 px-4 py-2.5 text-xs text-muted-foreground sm:flex"
    >
      <span class="flex items-center gap-1.5">
        <span class="flex gap-0.5">
          <kbd
            class="inline-flex size-5 items-center justify-center border border-border bg-background"
            ><ArrowUp class="size-3"
          /></kbd>
          <kbd
            class="inline-flex size-5 items-center justify-center border border-border bg-background"
            ><ArrowDown class="size-3"
          /></kbd>
        </span>
        {{ $t('naršyti') }}
      </span>
      <span class="flex items-center gap-1.5">
        <kbd
          class="inline-flex h-5 items-center justify-center border border-border bg-background px-1.5 font-mono"
          >↵</kbd
        >
        {{ $t('pasirinkti') }}
      </span>
      <span class="flex items-center gap-1.5">
        <kbd
          class="inline-flex h-5 items-center justify-center border border-border bg-background px-1.5 font-mono"
          >esc</kbd
        >
        {{ $t('uždaryti') }}
      </span>
    </div>
  </PaletteDialog>
</template>

<script setup lang="ts">
import { ArrowDown, ArrowUp, Search } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { defineAsyncComponent, nextTick, ref, watch } from 'vue';

import TopProgressBar from '@/Components/Patterns/TopProgressBar.vue';
import { useCommandPalette } from '@/Composables/useCommandPalette';

import { loadPaletteResults } from './loadPaletteResults';
import PaletteDialog from './PaletteDialog.vue';
import PaletteSkeleton from './results/PaletteSkeleton.vue';

/** The window and its field ship with the layout, so they open at once; everything the search needs loads apart. */
const PaletteResults = defineAsyncComponent({
  loader: loadPaletteResults,
  loadingComponent: PaletteSkeleton,
  delay: 0,
});

const { isOpen, query, close } = useCommandPalette();

const isSearching = ref(false);
const searchInputRef = ref<HTMLInputElement | null>(null);

watch(
  isOpen,
  (opened) => {
    if (!opened) return;

    // Focus the search input after dialog opens with fallback for animation delay
    nextTick(() => {
      searchInputRef.value?.focus();
      // Fallback in case dialog animation delays rendering
      setTimeout(() => {
        const input = searchInputRef.value;
        if (input && !input.closest('[role="dialog"]')?.contains(document.activeElement)) {
          input.focus();
        }
      }, 50);
    });
  },
  { immediate: true },
);

function focusFirstResult(event: KeyboardEvent): void {
  if (event.isComposing) return;

  const list = searchInputRef.value
    ?.closest('[data-slot="command"]')
    ?.querySelector<HTMLElement>('[data-slot="command-list"]');

  if (!list?.querySelector('[role="row"]')) return;

  event.preventDefault();
  // Let the list highlight and focus its first row in one step.
  list.dispatchEvent(
    new KeyboardEvent('keydown', { key: 'Home', bubbles: true, cancelable: true }),
  );
}
</script>
