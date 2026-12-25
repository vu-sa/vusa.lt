<template>
  <div data-slot="palette-field" class="contents">
    <!-- Both copies carry the anchor; the tour highlights whichever one the breakpoint shows. -->
    <button
      data-tour="command-palette"
      type="button"
      :class="[
        'hidden h-8 w-full max-w-md items-center gap-2 lg:flex',
        'rounded-md border border-border bg-field px-3 text-left text-sm text-muted-foreground',
        'transition-colors hover:border-brand hover:text-foreground pointer-coarse:h-11',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
      ]"
      @pointerenter="preload"
      @focus="preload"
      @click="toggle"
    >
      <Search class="size-4 shrink-0" />
      <span class="flex-1 truncate">{{ $t('shell.chrome.search_field') }}</span>
      <kbd class="hidden rounded-md border border-border px-1.5 font-mono text-xs lg:inline">{{ shortcut }}</kbd>
    </button>

    <Button
      data-tour="command-palette"
      variant="ghost"
      size="icon"
      class="u-touch lg:hidden"
      :aria-label="$t('shell.chrome.search')"
      @pointerenter="preload"
      @focus="preload"
      @click="toggle"
    >
      <Search class="size-5" />
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Search } from '@lucide/vue';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import { preloadPalette } from '@/Components/CommandPalette/loadPaletteResults';
import { Button } from '@/Components/ui/button';
import { useCommandPalette } from '@/Composables/useCommandPalette';

const { toggle } = useCommandPalette();
const page = usePage();
const preload = () => preloadPalette(page.props.auth?.user?.id);

const shortcut = computed(() => (typeof navigator !== 'undefined' && /mac/i.test(navigator.platform) ? '⌘K' : 'Ctrl K'));
</script>
