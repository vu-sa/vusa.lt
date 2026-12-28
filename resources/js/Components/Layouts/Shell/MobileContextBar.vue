<template>
  <!-- Phones: one row says where you are and doubles as the section switcher (the tab row would overflow). -->
  <div
    data-slot="mobile-context-bar"
    class="relative shrink-0 border-b border-(--border-opaque) md:hidden"
  >
    <SeasonalAnchor
      name="context-bar"
      class="pointer-events-none absolute inset-x-0 top-full z-10 mt-px"
    />
    <div class="flex h-12 items-stretch">
      <button
        data-tour="section-switcher"
        type="button"
        aria-haspopup="dialog"
        :aria-expanded="switcherOpen"
        :class="[barButtonClass, 'min-w-0 flex-1 gap-2 px-5 text-left text-sm']"
        @click="openSwitcher"
      >
        <component
          :is="activeWorkspace ? workspaceIcon(activeWorkspace.key) : LayoutGrid"
          class="size-4 shrink-0 text-brand"
          aria-hidden="true"
        />
        <span class="min-w-0 truncate">
          <span class="font-semibold text-foreground">{{ workspaceLabel }}</span>
          <template v-if="placeLabel">
            <span class="px-1.5 text-muted-foreground" aria-hidden="true">·</span>
            <span class="text-foreground">{{ placeLabel }}</span>
          </template>
        </span>
        <ChevronDown class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      </button>

      <button
        data-tour="command-palette-mobile"
        type="button"
        :class="[
          barButtonClass,
          'w-12 shrink-0 justify-center border-l border-border text-muted-foreground',
        ]"
        :aria-label="$t('common.search')"
        @pointerenter="preloadPalette(page.props.auth?.user?.id)"
        @click="toggleSearch"
      >
        <Search class="size-5" aria-hidden="true" />
      </button>
    </div>

    <Sheet v-if="activeWorkspace" v-model:open="switcherOpen">
      <SheetContent
        side="bottom"
        class="max-h-[85svh] gap-0 rounded-none pb-[env(safe-area-inset-bottom,0px)]"
        data-slot="mobile-section-switcher"
      >
        <SheetHeader class="border-b border-border">
          <SheetTitle class="flex items-center gap-2 text-sm font-semibold tracking-wide uppercase">
            <component
              :is="workspaceIcon(activeWorkspace.key)"
              class="size-4 shrink-0 text-brand"
              aria-hidden="true"
            />
            {{ $t(activeWorkspace.label) }}
          </SheetTitle>
          <SheetDescription class="sr-only">
            {{ $t('shell.chrome.switch_section') }}
          </SheetDescription>
        </SheetHeader>

        <ul class="min-h-0 flex-1 overflow-y-auto overscroll-contain py-1">
          <li
            v-for="item in menuItems(activeWorkspace)"
            :key="item.key"
            :class="item.startsGroup && 'mt-2 border-t border-border pt-2'"
          >
            <Link
              :href="menuItemHref(item)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(item.pages[0]?.key === activeSection?.key)"
              :class="[
                'flex items-center gap-3 border-l-2 px-5 py-3 text-sm transition-colors u-touch hover:text-brand',
                'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                holdsSection(item, activeSection)
                  ? 'border-l-brand-fill font-semibold text-foreground'
                  : 'border-l-transparent font-medium text-foreground',
              ]"
              @click="switcherOpen = false"
            >
              <component
                :is="menuItemIcon(item)"
                class="size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span class="flex-1">{{ $t(item.label) }}</span>
            </Link>
            <Link
              v-for="section in innerPages(item)"
              :key="section.key"
              :href="sectionHref(section)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(section.key === activeSection?.key)"
              :class="[
                'flex items-center border-l-2 border-l-transparent py-3 pr-4 pl-11 text-sm transition-colors u-touch hover:text-brand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                section.key === activeSection?.key ? 'text-brand' : 'text-muted-foreground',
              ]"
              data-slot="mobile-section-child"
              @click="switcherOpen = false"
            >
              {{ $t(section.label) }}
            </Link>
          </li>
        </ul>

        <div class="border-t border-border p-2">
          <Button
            variant="ghost"
            class="w-full justify-between u-touch"
            data-slot="mobile-section-switcher-menu"
            @click="openMenu"
          >
            {{ $t('shell.chrome.other_workspaces') }}
            <ArrowRight aria-hidden="true" />
          </Button>
        </div>
      </SheetContent>
    </Sheet>
  </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ChevronDown, LayoutGrid, Search } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { preloadPalette } from '@/Components/CommandPalette/loadPaletteResults';
import { Button } from '@/Components/ui/button';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from '@/Components/ui/sheet';
import {
  holdsSection,
  innerPages,
  menuItemHref,
  menuItems,
  sectionHref,
  SHELL_PREFETCH_CACHE_FOR,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useCommandPalette } from '@/Composables/useCommandPalette';
import { useRecordTrail } from '@/Composables/useRecordTrail';
import { menuItemIcon } from '@/Constants/adminSections';
import { workspaceIcon } from '@/Constants/adminWorkspaces';
import { SeasonalAnchor } from '@/Features/Admin/Seasons';
import { ariaCurrent } from '@/Utils/ariaCurrent';

const props = defineProps<{
  activeWorkspace?: AdminWorkspace;
  activeSection?: AdminSection;
}>();

const emit = defineEmits<{ menu: [] }>();

const page = usePage();
const { crumbFor } = useRecordTrail();
const switcherOpen = ref(false);
const { toggle: toggleSearch } = useCommandPalette();

// Both halves of the bar are the same kind of control: flat, full height, one hover.
const barButtonClass = [
  'u-touch flex items-center transition-colors hover:bg-foreground/[0.06] hover:text-foreground',
  'focus-visible:-outline-offset-2 focus-visible:outline-2 focus-visible:outline-ring',
];

const workspaceLabel = computed(() => $t(props.activeWorkspace?.label ?? 'shell.chrome.product'));

// An overview is the workspace itself, so naming it again would only push the useful part off-screen.
const placeLabel = computed(() => {
  const section = props.activeSection;

  if (!section || section.key === 'apzvalga') {
    return null;
  }

  return crumbFor(section.key)?.label ?? $t(section.label);
});

function openSwitcher(): void {
  if (props.activeWorkspace) {
    switcherOpen.value = true;
  } else {
    emit('menu');
  }
}

function openMenu(): void {
  switcherOpen.value = false;
  emit('menu');
}

watch(
  () => page.url,
  () => {
    switcherOpen.value = false;
  },
);
</script>
