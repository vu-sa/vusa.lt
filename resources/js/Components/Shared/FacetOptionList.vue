<template>
  <div class="flex min-w-0 flex-col" data-slot="facet-option-list">
    <div v-if="showSearch" class="border-b border-border p-2">
      <SearchField
        v-model="term"
        size="sm"
        :loading
        :aria-label="$t('search.facet_search')"
        :placeholder="searchPlaceholder || `${$t('common.search')}...`"
      />
    </div>
    <p v-if="failed" role="status" class="px-3 pt-2 text-xs text-muted-foreground">
      {{ $t('search.facet_search_error') }}
    </p>
    <p v-else-if="loading" role="status" class="sr-only">
      {{ $t('search.facet_search_loading') }}
    </p>

    <div
      v-if="values.length > 0"
      :role="mode === 'radio' ? 'radiogroup' : 'group'"
      :aria-label="label"
      :class="[
        'divide-y divide-border/50',
        !unbounded && 'max-h-72 overflow-y-auto overscroll-contain',
      ]"
    >
      <div v-for="option in values" :key="option.value" class="flex items-stretch">
        <button
          type="button"
          :role="mode"
          :aria-checked="isSelected(option.value)"
          :class="[
            'flex min-h-10 min-w-0 flex-1 items-center justify-between gap-3 px-3 py-2 text-left transition-colors hover:bg-secondary/60 pointer-coarse:min-h-11',
            'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          ]"
          :data-value="option.value"
          @click="emit('toggle', String(option.value))"
        >
          <span
            class="flex min-w-0 items-center gap-1.5"
            :style="
              option.depth && !term ? { paddingInlineStart: `${option.depth}rem` } : undefined
            "
          >
            <Star
              v-if="option.starred"
              class="size-3 shrink-0 fill-current text-brand"
              aria-hidden="true"
            />
            <span
              :class="[
                'truncate text-sm text-foreground',
                isSelected(option.value) ? 'font-semibold' : 'font-medium',
              ]"
            >
              {{ displayLabel(option.label) }}
            </span>
          </span>

          <span class="flex shrink-0 items-center gap-2.5">
            <span
              v-if="showCounts"
              class="text-xs text-muted-foreground tabular-nums"
              data-slot="facet-option-count"
            >
              {{ option.count ?? '–' }}
            </span>
            <span
              v-if="mode === 'checkbox'"
              :class="[
                'flex size-5 shrink-0 items-center justify-center border-2 text-brand-foreground transition-colors',
                isSelected(option.value) ? 'border-brand-fill bg-brand-fill' : 'border-border',
              ]"
              aria-hidden="true"
            >
              <Check v-if="isSelected(option.value)" class="size-3.5" :stroke-width="3" />
            </span>
            <span
              v-else
              class="flex size-5 shrink-0 items-center justify-center"
              aria-hidden="true"
            >
              <Check v-if="isSelected(option.value)" class="size-4 text-brand" :stroke-width="3" />
            </span>
          </span>
        </button>
        <button
          v-if="only"
          type="button"
          class="shrink-0 px-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-secondary/60 hover:text-foreground focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
          :data-only="option.value"
          @click="emit('only', String(option.value))"
        >
          {{ $t('search.facet_only') }}
          <span class="sr-only">{{ displayLabel(option.label) }}</span>
        </button>
      </div>
    </div>
    <p v-else class="p-4 text-center text-xs text-muted-foreground">
      {{ $t('Parinkčių nerasta') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { Check, Star } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { useFacetOptions } from '@/Search/core/useFacetOptions';
import { capitalize as capitalizeFirst } from '@/Utils/String';

import SearchField from './SearchField.vue';

export interface FacetListOption {
  value: string;
  label: string;
  count?: number | null;
  /** Marks an editorially important option (e.g. a document type) with a star. */
  starred?: boolean;
  /** Nesting level under a parent option listed above it; indents the label. */
  depth?: number;
}

const props = withDefaults(
  defineProps<{
    options: FacetListOption[];
    selected: string[];
    /** Names the list for assistive tech. */
    label?: string;
    /** The search field for remote option search; local filtering works without it. */
    field?: string;
    searchable?: boolean;
    searchPlaceholder?: string;
    mode?: 'checkbox' | 'radio';
    capitalize?: boolean;
    /** Grows with its options instead of scrolling inside a fixed height, for a sheet that scrolls itself. */
    unbounded?: boolean;
    /** Adds „Tik šis“ to every row, which emits `only`. */
    only?: boolean;
  }>(),
  {
    label: undefined,
    field: undefined,
    searchPlaceholder: '',
    mode: 'checkbox',
  },
);

const emit = defineEmits<{
  toggle: [value: string];
  only: [value: string];
}>();

const { term, values, loading, failed } = useFacetOptions(
  () => props.field,
  () => props.options,
  () => props.selected,
);

const showSearch = computed(() => props.searchable || props.options.length > 8);
const showCounts = computed(
  () => Boolean(props.field) || props.options.some((option) => option.count !== undefined),
);

const isSelected = (value: string): boolean => props.selected.includes(String(value));
const displayLabel = (label: string): string => (props.capitalize ? capitalizeFirst(label) : label);
</script>
