<template>
  <div :class="cn('relative min-w-0', props.class)" data-slot="search-field">
    <LoaderCircle
      v-if="loading"
      :class="[iconClass, 'animate-spin text-brand']"
      aria-hidden="true"
      data-slot="search-field-loading"
    />
    <Search v-else :class="[iconClass, 'text-muted-foreground']" aria-hidden="true" />
    <input
      ref="input"
      v-model="model"
      v-bind="$attrs"
      type="search"
      :placeholder
      :aria-label="ariaLabel ?? ($attrs.id ? undefined : placeholder)"
      autocomplete="off"
      :class="
        cn(
          searchFieldClass,
          size === 'sm'
            ? 'h-9 pr-9 pl-8 pointer-coarse:h-11 pointer-coarse:pr-11'
            : 'pr-10 pointer-coarse:pr-12',
          '[&::-webkit-search-cancel-button]:hidden',
          inputClass,
        )
      "
      @keydown.enter="emit('submit', model)"
    />
    <button
      v-if="model"
      type="button"
      :class="[
        'absolute top-1/2 right-0.5 flex size-8 -translate-y-1/2 items-center justify-center',
        'text-muted-foreground hover:text-foreground pointer-coarse:right-0 pointer-coarse:size-11',
      ]"
      :aria-label="clearLabel ?? $t('common.clear')"
      @click="clear"
    >
      <X class="size-3.5" aria-hidden="true" />
    </button>
  </div>
</template>

<script setup lang="ts">
import { LoaderCircle, Search, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, useTemplateRef, type HTMLAttributes } from 'vue';

import { searchFieldClass } from '@/Components/ui/control';
import { cn } from '@/Utils/Shadcn/utils';

/** The one search field: listing searches on both surfaces and the search inside filter popovers. */
defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    placeholder?: string;
    /** Defaults to the placeholder, which names what is searched. */
    ariaLabel?: string;
    clearLabel?: string;
    /** `sm` sits inside popovers and lists. */
    size?: 'default' | 'sm';
    /** A search is in flight; the results stay visible meanwhile, so the field says so. */
    loading?: boolean;
    class?: HTMLAttributes['class'];
    inputClass?: HTMLAttributes['class'];
  }>(),
  {
    placeholder: undefined,
    ariaLabel: undefined,
    clearLabel: undefined,
    size: 'default',
    class: undefined,
    inputClass: undefined,
  },
);

const model = defineModel<string>({ required: true });

const emit = defineEmits<{
  submit: [query: string];
  clear: [];
}>();

const input = useTemplateRef<HTMLInputElement>('input');

// Raised: the field's blur gives it its own layer, which would cover an icon placed before it.
const iconClass = computed(() => [
  'pointer-events-none absolute z-1 top-1/2 -translate-y-1/2',
  props.size === 'sm' ? 'left-2.5 size-3.5' : 'left-3.5 size-4',
]);

function clear(): void {
  model.value = '';
  emit('clear');
  input.value?.focus();
}

defineExpose({ focus: () => input.value?.focus() });
</script>
