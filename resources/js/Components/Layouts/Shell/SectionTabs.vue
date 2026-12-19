<template>
  <nav
    v-if="workspace && workspace.sections.length > 1"
    data-slot="section-tabs"
    :aria-label="$t('shell.chrome.sections_nav')"
    class="relative shrink-0 border-b border-(--border-opaque) bg-background/85 [.a11y-contrast_&]:bg-background"
  >
    <SeasonalAnchor name="section-tabs" class="absolute inset-x-0 top-full z-10 mt-px" />
    <div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_auto_auto] px-2 sm:px-4 lg:px-6">
      <!-- Tabs that do not fit stay in the flow (so the measurement is stable) but hidden; the
           Daugiau menu lists exactly those. -->
      <ul ref="listRef" class="flex min-w-0 overflow-hidden">
        <li
          v-for="(section, index) in workspace.sections"
          :key="section.key"
          :ref="(el) => setItemRef(el, index)"
          :class="['shrink-0', overflowIndexes.has(index) && 'invisible', startsGroup(section, index) && 'ml-2 border-l border-border pl-2']"
          :aria-hidden="overflowIndexes.has(index) || undefined"
        >
          <!-- On the trail or a child page, the tab stands in for the current page; the chevron
               keeps the section's other pages one tap away. -->
          <div v-if="trailCrumb(section) || section.children?.length" data-slot="section-tab-crumb" :class="crumbTabClass(section.key === activeSection?.key)">
            <Link
              :href="resolvedHref(section)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              :tabindex="overflowIndexes.has(index) ? -1 : undefined"
              :title="trailCrumb(section)?.title ?? resolvedLabel(section)"
              v-bind="ariaCurrent(section.key === activeSection?.key)"
              class="flex min-w-0 items-center gap-2 pr-1 pl-3 transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
            >
              <component :is="sectionIcon(section)" class="size-4 shrink-0" aria-hidden="true" />
              <span class="sr-only">{{ $t(section.label) }}:</span>
              <span class="max-w-40 truncate">{{ resolvedLabel(section) }}</span>
            </Link>
            <DropdownMenu :modal="false">
              <DropdownMenuTrigger
                data-slot="section-tab-crumb-menu"
                :tabindex="overflowIndexes.has(index) ? -1 : undefined"
                :aria-label="$t('shell.trail.open_section', { section: $t(section.label) })"
                class="flex items-center justify-center pr-2 pl-1 transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-w-11 pointer-coarse:px-3"
              >
                <ChevronDown class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
              </DropdownMenuTrigger>
              <DropdownMenuContent align="start" class="w-60 p-1 shadow-none">
                <DropdownMenuItem
                  v-for="child in section.children"
                  :key="child.key"
                  as-child
                  class="cursor-pointer gap-3 px-3 py-2.5 text-sm font-medium pointer-coarse:min-h-11"
                >
                  <Link :href="sectionChildHref(child)" prefetch :cache-for="SHELL_PREFETCH_CACHE_FOR" v-bind="ariaCurrent(activeSectionChild(section)?.key === child.key)">
                    <span class="flex-1">{{ $t(child.label) }}</span>
                  </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                  v-if="!section.children?.length"
                  as-child
                  class="cursor-pointer gap-3 px-3 py-2.5 text-sm font-medium pointer-coarse:min-h-11"
                >
                  <Link :href="sectionHref(section)" prefetch :cache-for="SHELL_PREFETCH_CACHE_FOR">
                    <component :is="sectionIcon(section)" class="size-4 shrink-0" aria-hidden="true" />
                    <span class="flex-1">{{ $t(section.label) }}</span>
                  </Link>
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
          <Link
            v-else
            :href="sectionHref(section)"
            prefetch
            :cache-for="SHELL_PREFETCH_CACHE_FOR"
            :tabindex="overflowIndexes.has(index) ? -1 : undefined"
            v-bind="ariaCurrent(section.key === activeSection?.key)"
            :class="tabClass(section.key === activeSection?.key)"
          >
            <component :is="sectionIcon(section)" class="size-4 shrink-0" aria-hidden="true" />
            {{ $t(section.label) }}
            <TaskCountBadge v-if="hasTaskBadge(section)" />
          </Link>
        </li>
      </ul>

      <DropdownMenu v-if="overflowing.length > 0" :modal="false">
        <DropdownMenuTrigger
          data-slot="section-tabs-more"
          v-bind="ariaCurrent(activeOverflowing !== undefined)"
          :class="tabClass(activeOverflowing !== undefined)"
        >
          <template v-if="activeOverflowing">
            <component :is="sectionIcon(activeOverflowing)" class="size-4 shrink-0" aria-hidden="true" />
            <span class="max-w-40 truncate">{{ resolvedLabel(activeOverflowing) }}</span>
          </template>
          <template v-else>
            <Ellipsis class="size-4 shrink-0" aria-hidden="true" />
            {{ $t('shell.chrome.more_sections') }}
          </template>
          <ChevronDown class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-60 p-1 shadow-none">
          <template v-for="(section, index) in overflowing" :key="section.key">
            <DropdownMenuSeparator v-if="index > 0 && section.startsGroup" />
            <DropdownMenuItem
              as-child
              class="cursor-pointer gap-3 px-3 py-2.5 text-sm font-medium pointer-coarse:min-h-11"
            >
              <Link
                :href="sectionHref(section)"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                v-bind="ariaCurrent(section.key === activeSection?.key)"
              >
                <component :is="sectionIcon(section)" class="size-4 shrink-0" aria-hidden="true" />
                <span class="flex-1">{{ $t(section.label) }}</span>
                <TaskCountBadge v-if="hasTaskBadge(section)" />
              </Link>
            </DropdownMenuItem>
            <DropdownMenuItem
              v-for="child in section.children"
              :key="child.key"
              as-child
              class="cursor-pointer gap-3 py-2.5 pr-3 pl-10 text-sm text-muted-foreground pointer-coarse:min-h-11"
            >
              <Link
                :href="sectionChildHref(child)"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                v-bind="ariaCurrent(activeSectionChild(section)?.key === child.key)"
                data-slot="section-tabs-more-child"
              >
                <span class="min-w-0 flex-1">{{ $t(child.label) }}</span>
              </Link>
            </DropdownMenuItem>
            <DropdownMenuItem
              v-if="trailCrumb(section)"
              as-child
              class="cursor-pointer gap-3 py-2.5 pr-3 pl-10 text-sm text-muted-foreground pointer-coarse:min-h-11"
            >
              <Link
                :href="trailCrumb(section)!.href"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                :title="trailCrumb(section)!.title"
                data-slot="section-tabs-more-crumb"
              >
                <span class="min-w-0 flex-1 truncate">{{ trailCrumb(section)!.label }}</span>
              </Link>
            </DropdownMenuItem>
          </template>
        </DropdownMenuContent>
      </DropdownMenu>

      <!-- Pradžia has no sections of its own to browse, so its row is where the full map lives. -->
      <Link
        v-if="workspace.key === 'pradzia'"
        data-tour="all-sections"
        data-slot="section-tabs-all-sections"
        :href="route('administration')"
        prefetch
        :cache-for="SHELL_PREFETCH_CACHE_FOR"
        v-bind="ariaCurrent(onAllSections)"
        :class="[tabClass(onAllSections), 'col-start-3']"
      >
        <LayoutGrid class="size-4 shrink-0" aria-hidden="true" />
        {{ $t('shell.chrome.all_sections') }}
      </Link>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown, Ellipsis, LayoutGrid } from '@lucide/vue';
import { computed, ref } from 'vue';

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  activeSectionChild,
  sectionChildHref,
  sectionHref,
  sectionLabel,
  SHELL_PREFETCH_CACHE_FOR,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useOverflowingItems } from '@/Composables/useOverflowingItems';
import { useRecordTrail } from '@/Composables/useRecordTrail';
import { sectionIcon } from '@/Constants/adminSections';
import { ariaCurrent } from '@/Utils/ariaCurrent';
import { SeasonalAnchor } from '@/Features/Admin/Seasons';

import TaskCountBadge from './TaskCountBadge.vue';

const props = defineProps<{
  workspace?: AdminWorkspace;
  activeSection?: AdminSection;
}>();

const listRef = ref<HTMLElement | null>(null);
const page = usePage();
const sections = computed(() => props.workspace?.sections ?? []);
const { trail, crumbFor } = useRecordTrail();
// A record or child page can change the tab width without changing the section.
const { overflowIndexes, setItemRef } = useOverflowingItems(listRef, () => [sections.value, trail.value, page.url]);

const trailCrumb = (section: AdminSection) => crumbFor(section.key);
const resolvedLabel = (section: AdminSection) => {
  // route().current() is not reactive; reading the URL re-renders the label on child pages.
  void page.url;

  return sectionLabel(section, trailCrumb(section));
};
const resolvedHref = (section: AdminSection) => {
  const child = activeSectionChild(section);

  return trailCrumb(section)?.href ?? (child ? sectionChildHref(child) : sectionHref(section));
};

const overflowing = computed(() => sections.value.filter((_, index) => overflowIndexes.value.has(index)));
const activeOverflowing = computed(() => overflowing.value.find(section => section.key === props.activeSection?.key));

// Visi skyriai belongs to no section, so the route itself lights it.
const onAllSections = computed(() => {
  void page.url;
  try {
    return Boolean(route().current('administration'));
  }
  catch {
    return false;
  }
});

const hasTaskBadge = (section: AdminSection) => props.workspace?.key === 'pradzia' && section.key === 'uzduotys';

const startsGroup = (section: AdminSection, index: number) => index > 0 && section.startsGroup;

const crumbTabClass = (active: boolean) => [
  'flex h-10 items-stretch whitespace-nowrap border-b-2 text-sm font-semibold transition-colors pointer-coarse:h-11',
  active
    ? 'border-brand-fill text-brand'
    : 'border-transparent text-muted-foreground',
];

const tabClass = (active: boolean) => [
  'flex h-10 items-center gap-2 whitespace-nowrap border-b-2 px-3 text-sm font-semibold transition-colors pointer-coarse:h-11',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
  active
    ? 'border-brand-fill text-brand'
    : 'border-transparent text-muted-foreground hover:text-foreground',
];
</script>
