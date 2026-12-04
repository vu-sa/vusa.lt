<template>
  <Popover v-model:open="isOpen">
    <PopoverTrigger as-child>
      <button
        type="button"
        :class="cn(controlVariants({ size: 'sm', active: active ?? badgeCount > 0, voice }), 'justify-between', triggerClass)"
        v-bind="$attrs"
        data-slot="facet-popover-trigger"
      >
        <slot name="trigger">
          <span class="truncate">{{ displayLabel }}</span>
          <span v-if="mode === 'checkbox' && badgeCount > 0" :class="controlCountClass">{{ badgeCount }}</span>
        </slot>
        <ChevronDown class="size-3.5 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': isOpen }" aria-hidden="true" />
      </button>
    </PopoverTrigger>

    <PopoverContent
      align="start"
      :class="cn('w-72 p-0 sm:w-80', contentClass)"
      data-slot="facet-popover-content"
    >
      <div class="flex min-h-10 items-center justify-between gap-3 border-b border-border px-3 py-2">
        <span class="text-xs font-semibold uppercase tracking-[0.06em] text-foreground">
          {{ displayLabel }}
          <span v-if="mode === 'checkbox' && badgeCount > 0" class="text-brand">({{ badgeCount }})</span>
        </span>
        <span class="flex shrink-0 items-center gap-3">
          <button
            v-if="selectAll && mode === 'checkbox' && hasUnselected"
            type="button"
            :class="headerActionClass"
            data-slot="facet-popover-select-all"
            @click="emit('selectAll', options.map(option => option.value))"
          >
            {{ $t('Žymėti visus') }}
          </button>
          <button
            v-if="clearable && selected.length > 0"
            type="button"
            :class="headerActionClass"
            data-slot="facet-popover-clear"
            @click="emit('clear')"
          >
            {{ $t('Išvalyti') }}
          </button>
        </span>
      </div>

      <slot>
        <FacetOptionList
          :options
          :selected
          :label="displayLabel"
          :field
          :searchable
          :search-placeholder
          :mode
          :capitalize
          @toggle="onToggle"
        />
      </slot>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type HTMLAttributes } from 'vue';

import { controlCountClass, controlVariants } from '@/Components/ui/control';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { capitalize as capitalizeFirst } from '@/Utils/String';
import { cn } from '@/Utils/Shadcn/utils';

import FacetOptionList, { type FacetListOption } from './FacetOptionList.vue';

/** A filter trigger and its popover, the same on public listings, admin collections and overviews. */
defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<{
  label: string;
  options: FacetListOption[];
  selected: string[];
  field?: string;
  searchable?: boolean;
  searchPlaceholder?: string;
  /** `radio` picks one value and closes; the trigger then shows it through `#trigger`. */
  mode?: 'checkbox' | 'radio';
  /** Public keeps uppercase controls; admin passes `sentence`. */
  voice?: 'brand' | 'sentence';
  /** Shows Išvalyti in the header; the caller must handle `clear`. */
  clearable?: boolean;
  /** Shows Žymėti visus in the header; the caller sets every value from `selectAll` at once. */
  selectAll?: boolean;
  capitalize?: boolean;
  /** Overrides the "something is selected" fill, e.g. for a radio whose default is not a filter. */
  active?: boolean;
  /** Overrides the count and active fill, e.g. 0 where everything ticked means no filter. */
  count?: number;
  triggerClass?: HTMLAttributes['class'];
  contentClass?: HTMLAttributes['class'];
}>(), {
  field: undefined,
  searchPlaceholder: '',
  mode: 'checkbox',
  voice: 'brand',
  // Absent must stay undefined, not Vue's boolean false, so the fill can follow the count.
  // eslint-disable-next-line vue/no-boolean-default
  active: undefined,
  count: undefined,
  triggerClass: undefined,
  contentClass: undefined,
});

const emit = defineEmits<{
  toggle: [value: string];
  clear: [];
  selectAll: [values: string[]];
}>();

defineSlots<{
  trigger?: () => unknown;
  /** Replaces the option list, e.g. year pills. */
  default?: () => unknown;
}>();

const isOpen = ref(false);
const badgeCount = computed(() => props.count ?? props.selected.length);
const hasUnselected = computed(() => props.options.some(option => !props.selected.includes(String(option.value))));
const headerActionClass = 'text-xs font-medium text-muted-foreground transition-colors hover:text-brand pointer-coarse:min-h-11';
const displayLabel = computed(() => (props.capitalize ? capitalizeFirst(props.label) : props.label));

function onToggle(value: string): void {
  emit('toggle', value);
  if (props.mode === 'radio') {
    isOpen.value = false;
  }
}
</script>
