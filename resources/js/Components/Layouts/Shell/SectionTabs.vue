<template>
  <nav
    v-if="workspace && workspace.sections.length > 1"
    data-slot="section-tabs"
    :aria-label="$t('shell.chrome.sections_nav')"
    class="relative shrink-0 border-b border-(--border-opaque)"
  >
    <SeasonalAnchor name="section-tabs" class="absolute inset-x-0 top-full z-10 mt-px" />
    <div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_auto_auto] px-3 sm:px-6 lg:px-10">
      <!-- Tabs that do not fit stay in the flow (so the measurement is stable) but hidden; the
           Daugiau menu lists exactly those. -->
      <ul ref="listRef" class="flex min-w-0 overflow-hidden">
        <li
          v-for="(item, index) in items"
          :key="item.key"
          :ref="(el) => setItemRef(el, index)"
          :class="[
            'shrink-0',
            overflowIndexes.has(index) && 'invisible',
            item.startsGroup && 'ml-2 border-l border-border pl-2',
          ]"
          :aria-hidden="overflowIndexes.has(index) || undefined"
        >
          <!-- On the trail the tab stands in for the current record; the chevron keeps the entry's
               pages, and the records above this one, one tap away. -->
          <SectionTabMenu
            v-if="shownCrumb(item) || item.pages.length > 1"
            data-slot="section-tab-crumb-menu"
            :tab-class="crumbTabClass(isActive(item))"
            :tabindex="overflowIndexes.has(index) ? -1 : undefined"
            :aria-label="
              $t(item.pages.length > 1 ? 'shell.trail.pages_of' : 'shell.trail.open_section', {
                section: $t(item.label),
              })
            "
            class="flex items-center justify-center pr-2 pl-1 transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:min-w-11 pointer-coarse:px-3"
          >
            <template #tab="{ close }">
              <Link
                :href="shownCrumb(item)?.href ?? menuItemHref(item)"
                prefetch
                :cache-for="SHELL_PREFETCH_CACHE_FOR"
                :tabindex="overflowIndexes.has(index) ? -1 : undefined"
                :title="shownCrumb(item)?.title"
                v-bind="ariaCurrent(isActive(item))"
                class="flex min-w-0 items-center gap-2 pr-1 pl-3 transition-colors hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                @click="close"
              >
                <component :is="menuItemIcon(item)" class="size-4 shrink-0" aria-hidden="true" />
                <span v-if="shownCrumb(item)" class="sr-only">{{ $t(item.label) }}:</span>
                <span :class="['truncate', shownCrumb(item) && 'max-w-40']">{{
                  itemLabel(item)
                }}</span>
              </Link>
            </template>
            <template #trigger>
              <ChevronDown class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
            </template>
            <template v-for="section in item.pages" :key="section.key">
              <DropdownMenuItem as-child>
                <Link
                  :href="sectionHref(section)"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  v-bind="ariaCurrent(isCurrentPage(section))"
                >
                  <component
                    :is="sectionIcon(section)"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                  />
                  <span class="flex-1">{{ $t(section.label) }}</span>
                </Link>
              </DropdownMenuItem>
              <DropdownMenuItem
                v-if="otherCrumb(item, section)"
                as-child
                class="pl-8 text-muted-foreground"
              >
                <Link
                  :href="otherCrumb(item, section)!.href"
                  prefetch
                  :cache-for="SHELL_PREFETCH_CACHE_FOR"
                  :title="otherCrumb(item, section)!.title"
                  data-slot="section-tab-record"
                >
                  <span class="min-w-0 flex-1 truncate">{{
                    otherCrumb(item, section)!.label
                  }}</span>
                </Link>
              </DropdownMenuItem>
            </template>
          </SectionTabMenu>
          <Link
            v-else
            :href="menuItemHref(item)"
            prefetch
            :cache-for="SHELL_PREFETCH_CACHE_FOR"
            :tabindex="overflowIndexes.has(index) ? -1 : undefined"
            v-bind="ariaCurrent(isActive(item))"
            :class="tabClass(isActive(item))"
          >
            <component :is="menuItemIcon(item)" class="size-4 shrink-0" aria-hidden="true" />
            {{ $t(item.label) }}
          </Link>
        </li>
      </ul>

      <SectionTabMenu
        v-if="overflowing.length > 0"
        align="end"
        data-slot="section-tabs-more"
        v-bind="ariaCurrent(activeOverflowing !== undefined)"
        :class="tabClass(activeOverflowing !== undefined)"
      >
        <template #trigger>
          <template v-if="activeOverflowing">
            <component
              :is="menuItemIcon(activeOverflowing)"
              class="size-4 shrink-0"
              aria-hidden="true"
            />
            <span class="max-w-40 truncate">{{ itemLabel(activeOverflowing) }}</span>
          </template>
          <template v-else>
            <Ellipsis class="size-4 shrink-0" aria-hidden="true" />
            {{ $t('common.more') }}
          </template>
          <ChevronDown class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
        </template>
        <template v-for="(item, index) in overflowing" :key="item.key">
          <DropdownMenuSeparator v-if="index > 0 && item.startsGroup" />
          <DropdownMenuItem as-child>
            <Link
              :href="menuItemHref(item)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(isCurrentPage(item.pages[0]))"
            >
              <component :is="menuItemIcon(item)" class="size-4 shrink-0" aria-hidden="true" />
              <span class="flex-1">{{ $t(item.label) }}</span>
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem
            v-for="section in innerPages(item)"
            :key="section.key"
            as-child
            class="pl-8 text-muted-foreground"
          >
            <Link
              :href="sectionHref(section)"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              v-bind="ariaCurrent(isCurrentPage(section))"
              data-slot="section-tabs-more-child"
            >
              <span class="min-w-0 flex-1">{{ $t(section.label) }}</span>
            </Link>
          </DropdownMenuItem>
          <DropdownMenuItem
            v-for="crumb in crumbsOf(item)"
            :key="crumb.href"
            as-child
            class="pl-8 text-muted-foreground"
          >
            <Link
              :href="crumb.href"
              prefetch
              :cache-for="SHELL_PREFETCH_CACHE_FOR"
              :title="crumb.title"
            >
              <span class="min-w-0 flex-1 truncate">{{ crumb.label }}</span>
            </Link>
          </DropdownMenuItem>
        </template>
      </SectionTabMenu>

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
import { ChevronDown, Ellipsis, LayoutGrid } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { DropdownMenuItem, DropdownMenuSeparator } from '@/Components/ui/dropdown-menu';
import {
  holdsSection,
  innerPages,
  menuItemHref,
  menuItems,
  sectionHref,
  SHELL_PREFETCH_CACHE_FOR,
  type AdminMenuItem,
  type AdminSection,
  type AdminWorkspace,
} from '@/Composables/useAdminNavigation';
import { useOverflowingItems } from '@/Composables/useOverflowingItems';
import { useRecordTrail, type TrailCrumb } from '@/Composables/useRecordTrail';
import { menuItemIcon, sectionIcon } from '@/Constants/adminSections';
import { SeasonalAnchor } from '@/Features/Admin/Seasons';
import { ariaCurrent } from '@/Utils/ariaCurrent';

import SectionTabMenu from './SectionTabMenu.vue';

const props = defineProps<{
  workspace?: AdminWorkspace;
  activeSection?: AdminSection;
}>();

const listRef = ref<HTMLElement | null>(null);
const page = usePage();
const items = computed(() => (props.workspace ? menuItems(props.workspace) : []));
const { trail, crumbFor } = useRecordTrail();
// A record can change the tab width without changing the section.
const { overflowIndexes, setItemRef } = useOverflowingItems(listRef, () => [
  items.value,
  trail.value,
  page.url,
]);

const isActive = (item: AdminMenuItem) => holdsSection(item, props.activeSection);
const isCurrentPage = (section: AdminSection | undefined) =>
  section !== undefined && section.key === props.activeSection?.key;

const crumbsOf = (item: AdminMenuItem): TrailCrumb[] =>
  item.pages.map((section) => crumbFor(section.key)).filter((crumb) => crumb !== undefined);

/** The record the tab is named after: the open one, or else the outermost on the trail. */
const shownCrumb = (item: AdminMenuItem): TrailCrumb | undefined =>
  (props.activeSection && isActive(item) ? crumbFor(props.activeSection.key) : undefined) ??
  crumbsOf(item)[0];

const otherCrumb = (item: AdminMenuItem, section: AdminSection): TrailCrumb | undefined => {
  const crumb = crumbFor(section.key);

  return crumb && crumb.href !== shownCrumb(item)?.href ? crumb : undefined;
};

const itemLabel = (item: AdminMenuItem) => shownCrumb(item)?.label ?? $t(item.label);

const overflowing = computed(() =>
  items.value.filter((_, index) => overflowIndexes.value.has(index)),
);
const activeOverflowing = computed(() => overflowing.value.find(isActive));

// Visi skyriai belongs to no section, so the route itself lights it.
const onAllSections = computed(() => {
  void page.url;
  try {
    return Boolean(route().current('administration'));
  } catch {
    return false;
  }
});

const crumbTabClass = (active: boolean) => [
  'flex h-10 items-stretch whitespace-nowrap border-b-2 text-sm font-semibold transition-colors pointer-coarse:h-11',
  active ? 'border-brand-fill text-brand' : 'border-transparent text-muted-foreground',
];

const tabClass = (active: boolean) => [
  'flex h-10 items-center gap-2 whitespace-nowrap border-b-2 px-3 text-sm font-semibold transition-colors pointer-coarse:h-11',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
  active
    ? 'border-brand-fill text-brand'
    : 'border-transparent text-muted-foreground hover:text-foreground',
];
</script>
