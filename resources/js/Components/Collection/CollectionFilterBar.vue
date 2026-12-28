<template>
  <!-- From md the facets sit in a row of popovers, toggled by Filtrai; below md the same
       facets stack in a bottom sheet (.ai/rules/js-pages-admin.md). -->
  <div
    v-if="(inline || isAtLeastMd) && open && (facets.length > 0 || trash)"
    class="flex flex-wrap items-center gap-2"
    data-slot="collection-filter-bar"
  >
    <FacetPopover
      v-for="facet in facets"
      :key="facet.field"
      :label="facet.label"
      :options="facet.values"
      :selected="selectedValues(facet)"
      :field="facet.remote ? facet.field : undefined"
      voice="sentence"
      capitalize
      clearable
      :select-all="!facet.single && facet.type !== 'year-pills'"
      @toggle="(value) => emit('toggle', facet.field, value)"
      @select-all="(values) => emit('setFacet', facet.field, values)"
      @clear="emit('setFacet', facet.field, undefined)"
    >
      <template v-if="facet.type === 'year-pills'" #default>
        <CollectionFacetOptions
          :facet
          class="p-2"
          @toggle="(field, value) => emit('toggle', field, value)"
        />
      </template>
    </FacetPopover>
    <button
      v-if="trash"
      type="button"
      :aria-pressed="trash.active"
      :class="controlVariants({ size: 'sm', active: trash.active, voice: 'sentence' })"
      @click="emit('toggleTrash')"
    >
      <Trash2 class="size-4" aria-hidden="true" />
      {{ $t('trash.title') }}
      <span v-if="trash.count > 0" :class="controlCountClass">{{ trash.count }}</span>
    </button>
  </div>

  <Sheet
    v-if="!inline && !isAtLeastMd"
    :open="sheetOpen"
    @update:open="(value) => emit('update:sheetOpen', value)"
  >
    <SheetContent side="bottom" class="max-h-[85dvh] overflow-y-auto">
      <SheetHeader>
        <SheetTitle>{{ $t('Filtrai') }}</SheetTitle>
        <SheetDescription class="sr-only">
          {{ $t('Siaurink sąrašą pagal savybes.') }}
        </SheetDescription>
      </SheetHeader>

      <div class="flex flex-col gap-5 px-4 pb-4">
        <CollectionQuickFilters
          :filters="quickFilters"
          wrap
          @toggle="(id) => emit('quickFilter', id)"
        />
        <section v-for="facet in facets" :key="facet.field">
          <div class="mb-1 flex items-center justify-between gap-3">
            <h3 class="text-2xs u-caps text-muted-foreground">
              {{ capitalize(facet.label) }}
            </h3>
            <button
              v-if="
                !facet.single &&
                facet.type !== 'year-pills' &&
                facet.values.some((value) => !value.isSelected)
              "
              type="button"
              class="min-h-11 text-xs font-medium text-muted-foreground hover:text-brand"
              @click="
                emit(
                  'setFacet',
                  facet.field,
                  facet.values.map((value) => value.value),
                )
              "
            >
              {{ $t('Žymėti visus') }}
            </button>
          </div>
          <CollectionFacetOptions
            :facet
            unbounded
            class="border-y border-border"
            @toggle="(field, value) => emit('toggle', field, value)"
          />
        </section>
        <button
          v-if="trash"
          type="button"
          :aria-pressed="trash.active"
          :class="controlVariants({ active: trash.active, voice: 'sentence' })"
          @click="emit('toggleTrash')"
        >
          <Trash2 class="size-4" aria-hidden="true" />
          {{ $t('trash.title') }}
          <span v-if="trash.count > 0" :class="controlCountClass">{{ trash.count }}</span>
        </button>
      </div>

      <SheetFooter class="flex-row justify-between gap-2 border-t border-border p-4">
        <Button variant="ghost" :disabled="activeCount === 0" @click="emit('clear')">
          {{ $t('Išvalyti visus') }}
        </Button>
        <Button variant="brand" @click="emit('update:sheetOpen', false)">
          {{ $t('Rodyti rezultatus') }}
        </Button>
      </SheetFooter>
    </SheetContent>
  </Sheet>
</template>

<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import FacetPopover from '@/Components/Shared/FacetPopover.vue';
import { Button } from '@/Components/ui/button';
import { controlCountClass, controlVariants } from '@/Components/ui/control';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
} from '@/Components/ui/sheet';
import type { CollectionFacet } from '@/Composables/useCollectionSource';
import { capitalize } from '@/Utils/String';

import CollectionFacetOptions from './CollectionFacetOptions.vue';
import CollectionQuickFilters from './CollectionQuickFilters.vue';
import type { CollectionQuickFilter, CollectionTrash } from './types';

defineProps<{
  facets: CollectionFacet[];
  quickFilters?: CollectionQuickFilter[];
  /** The inline row is shown (md and up). */
  open: boolean;
  /** The bottom sheet is shown (below md). */
  sheetOpen: boolean;
  isAtLeastMd: boolean;
  /** Render the inline popover row at every viewport width (for pickers already inside a dialog or sheet). */
  inline?: boolean;
  activeCount: number;
  trash?: CollectionTrash;
}>();

const emit = defineEmits<{
  toggle: [field: string, value: string];
  /** Sets a whole facet at once (select all, clear), so the source fetches once. */
  setFacet: [field: string, values: string[] | undefined];
  quickFilter: [id: string];
  clear: [];
  toggleTrash: [];
  'update:sheetOpen': [open: boolean];
}>();

const selectedValues = (facet: CollectionFacet) =>
  facet.values.filter((value) => value.isSelected).map((value) => value.value);
</script>
