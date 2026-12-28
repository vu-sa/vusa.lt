<template>
  <Popover v-model:open="isOpen">
    <PopoverTrigger as-child>
      <button
        type="button"
        :class="
          cn(
            controlVariants({ size: 'sm', active: active ?? badgeCount > 0, voice }),
            'justify-between',
            triggerClass,
          )
        "
        v-bind="$attrs"
        data-slot="facet-popover-trigger"
      >
        <slot name="trigger">
          <span class="truncate">{{ displayLabel }}</span>
          <span v-if="mode === 'checkbox' && badgeCount > 0" :class="controlCountClass">{{
            badgeCount
          }}</span>
        </slot>
        <ChevronDown
          class="size-3.5 shrink-0 transition-transform duration-200"
          :class="{ 'rotate-180': isOpen }"
          aria-hidden="true"
        />
      </button>
    </PopoverTrigger>

    <PopoverContent
      align="start"
      :class="cn('w-72 p-0 sm:w-80', contentClass)"
      data-slot="facet-popover-content"
    >
      <div
        class="flex min-h-10 items-center justify-between gap-3 border-b border-border px-3 py-2"
      >
        <span class="text-xs u-caps text-foreground">
          {{ displayLabel }}
          <span v-if="mode === 'checkbox' && badgeCount > 0" class="text-brand"
            >({{ badgeCount }})</span
          >
        </span>
        <span class="flex shrink-0 items-center gap-3">
          <button
            v-if="selectAll && mode === 'checkbox' && hasUnselected"
            type="button"
            :class="headerActionClass"
            data-slot="facet-popover-select-all"
            @click="chooseAll"
          >
            {{ $t('Žymėti visus') }}
          </button>
          <button
            v-if="(clearable || draft) && current.length > 0"
            type="button"
            :class="headerActionClass"
            data-slot="facet-popover-clear"
            @click="draft ? (picked = []) : emit('clear')"
          >
            {{ $t('common.clear') }}
          </button>
        </span>
      </div>

      <slot>
        <FacetOptionList
          :options
          :selected="current"
          :only="draft"
          :label="displayLabel"
          :field
          :searchable
          :search-placeholder
          :mode
          :capitalize
          @toggle="onToggle"
          @only="pickOnly"
        />
      </slot>
      <p
        v-if="draft && current.length === 0"
        class="border-t border-border px-3 py-2 text-xs text-muted-foreground"
        role="status"
      >
        {{ $t('search.facet_none_is_all') }}
      </p>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, type HTMLAttributes } from 'vue';

import { controlCountClass, controlVariants } from '@/Components/ui/control';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { cn } from '@/Utils/Shadcn/utils';
import { capitalize as capitalizeFirst } from '@/Utils/String';

import FacetOptionList, { type FacetListOption } from './FacetOptionList.vue';

/** A filter trigger and its popover, the same on public listings, admin collections and overviews. */
defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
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
    /** Collects the choice and emits it once, as `apply`, when the popover closes; every row also gets „Tik šis“. */
    draft?: boolean;
    capitalize?: boolean;
    /** Overrides the "something is selected" fill, e.g. for a radio whose default is not a filter. */
    active?: boolean;
    /** Overrides the count and active fill, e.g. 0 where everything ticked means no filter. */
    count?: number;
    triggerClass?: HTMLAttributes['class'];
    contentClass?: HTMLAttributes['class'];
  }>(),
  {
    field: undefined,
    searchPlaceholder: '',
    mode: 'checkbox',
    voice: 'brand',
    // Absent must stay undefined, not Vue's boolean false, so the fill can follow the count.

    active: undefined,
    count: undefined,
    triggerClass: undefined,
    contentClass: undefined,
  },
);

const emit = defineEmits<{
  toggle: [value: string];
  clear: [];
  selectAll: [values: string[]];
  /** Only with `draft`: the values picked by the time it closed, if they changed. */
  apply: [values: string[]];
}>();

defineSlots<{
  trigger?: () => unknown;
  /** Replaces the option list, e.g. year pills. */
  default?: () => unknown;
}>();

const isOpen = ref(false);
const badgeCount = computed(() => props.count ?? props.selected.length);
const picked = ref<string[]>([]);
const current = computed(() => (props.draft && isOpen.value ? picked.value : props.selected));
const hasUnselected = computed(() =>
  props.options.some((option) => !current.value.includes(String(option.value))),
);
const headerActionClass =
  'text-xs font-medium text-muted-foreground transition-colors hover:text-brand pointer-coarse:min-h-11';
const displayLabel = computed(() =>
  props.capitalize ? capitalizeFirst(props.label) : props.label,
);

watch(
  isOpen,
  (open) => {
    if (!props.draft) {
      return;
    }
    if (open) {
      picked.value = [...props.selected];
    } else if (
      picked.value.length !== props.selected.length ||
      picked.value.some((value) => !props.selected.includes(value))
    ) {
      emit('apply', picked.value);
    }
  },
  { flush: 'sync' },
);

function chooseAll(): void {
  const all = props.options.map((option) => String(option.value));
  if (props.draft) {
    picked.value = all;
  } else {
    emit('selectAll', all);
  }
}

function pickOnly(value: string): void {
  picked.value = [value];
  isOpen.value = false;
}

function onToggle(value: string): void {
  if (props.draft) {
    picked.value = picked.value.includes(value)
      ? picked.value.filter((entry) => entry !== value)
      : [...picked.value, value];
    return;
  }
  emit('toggle', value);
  if (props.mode === 'radio') {
    isOpen.value = false;
  }
}
</script>
