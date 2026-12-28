<template>
  <Popover v-model:open="open">
    <PopoverAnchor as-child>
      <div ref="root" :class="cn('relative w-full min-w-0', props.class)" data-slot="picker-field">
        <PopoverTrigger v-if="mode === 'press'" as-child>
          <button
            v-bind="controlAttrs"
            type="button"
            :disabled
            :class="cn(controlClass, 'truncate text-left', !text && 'text-muted-foreground')"
          >
            {{ text || placeholder }}
          </button>
        </PopoverTrigger>
        <!-- Plain input: ui/input's own model would restore a key the picker rejected. -->
        <input
          v-else
          v-bind="controlAttrs"
          ref="input"
          data-slot="input"
          :type="mode === 'native' ? nativeType : 'text'"
          :value="text"
          :placeholder
          :disabled
          :class="controlClass"
          @input="emit('input', $event)"
          @blur="emit('blur')"
          @click="openWhileTyping"
          @keydown.enter="commitAndClose"
          @keydown.esc="closeWhileTyping"
          @keydown.alt.down="openFromKeyboard"
        />

        <template v-if="variant !== 'ghost'">
          <PopoverTrigger v-if="mode === 'type'" as-child>
            <button
              type="button"
              :disabled
              :aria-label="openLabel"
              :class="
                cn(
                  'absolute inset-y-0 left-0 z-1 flex cursor-pointer items-center rounded-l-md text-brand outline-none',
                  'focus-visible:ring-2 focus-visible:ring-brand/40 disabled:pointer-events-none disabled:opacity-50',
                  iconRoomClass,
                )
              "
            >
              <component :is="icon" :class="iconClass" aria-hidden="true" />
            </button>
          </PopoverTrigger>
          <span
            v-else
            :class="
              cn(
                'pointer-events-none absolute inset-y-0 left-0 z-1 flex items-center text-brand',
                iconRoomClass,
                disabled && 'opacity-50',
              )
            "
          >
            <component :is="icon" :class="iconClass" aria-hidden="true" />
          </span>
        </template>

        <button
          v-if="clearable && text && !disabled && variant !== 'ghost'"
          type="button"
          class="absolute inset-y-0 right-0 z-1 flex w-9 items-center justify-center rounded-r-md text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-brand/40 pointer-coarse:w-11"
          :aria-label="$t('common.clear')"
          @click="emit('clear')"
        >
          <X class="size-4" aria-hidden="true" />
        </button>
      </div>
    </PopoverAnchor>
    <PopoverContent
      v-if="mode !== 'native'"
      class="w-auto overflow-hidden p-0"
      align="start"
      @open-auto-focus="(event) => typing && event.preventDefault()"
      @interact-outside="keepOpenInField"
      @close-auto-focus="returnToInput"
    >
      <!-- `focusPicker` is false while the author types: focus then stays in the field. -->
      <slot :focus-picker="!typing" />
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  ref,
  useAttrs,
  useTemplateRef,
  watch,
  type Component,
  type HTMLAttributes,
} from 'vue';

import { inputVariants, type InputVariants } from '@/Components/ui/input';
import { Popover, PopoverAnchor, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

/**
 * The field every date and time picker wears: icon on the left, clear on the right, picker below.
 * Attributes such as `id` and `aria-invalid` land on the control itself.
 */
defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    icon: Component;
    /** What the control shows, half-typed text included. */
    text: string;
    /** `type`: typed, and a click anywhere in the field also opens the picker. `press`: the whole field opens it. `native`: the phone's own picker. */
    mode?: 'type' | 'press' | 'native';
    nativeType?: 'date' | 'time';
    /** Names the icon button, and the control when nothing else labels it. */
    openLabel: string;
    placeholder?: string;
    size?: InputVariants['size'];
    /** `ghost` drops the icon and the frame, for editing in place. */
    variant?: InputVariants['variant'];
    clearable?: boolean;
    disabled?: boolean;
    class?: HTMLAttributes['class'];
  }>(),
  {
    mode: 'type',
    nativeType: 'date',
    placeholder: undefined,
    size: 'default',
    variant: 'default',
    class: undefined,
  },
);

const emit = defineEmits<{
  input: [event: Event];
  /** Enter in a typed field. */
  commit: [];
  clear: [];
  /** The control lost focus, or the picker closed. */
  blur: [];
}>();

const open = defineModel<boolean>('open', { default: false });

const root = useTemplateRef<HTMLElement>('root');
const input = useTemplateRef<HTMLInputElement>('input');
/** Opened by a click into the text, so the caret stays there. */
const typing = ref(false);
let leftField = false;

const attrs = useAttrs();
const fieldLabelId = useFieldLabel();

const controlAttrs = computed(() => {
  if (attrs.id || attrs['aria-label'] || attrs['aria-labelledby']) {
    return attrs;
  }

  return fieldLabelId?.value
    ? { ...attrs, 'aria-labelledby': fieldLabelId.value }
    : { ...attrs, 'aria-label': props.openLabel };
});

const isSmall = computed(() => props.size === 'xs');
const iconClass = computed(() => (isSmall.value ? 'size-3.5' : 'size-4'));
const iconRoomClass = computed(() => (isSmall.value ? 'w-8 pl-2.5' : 'w-10 pl-3'));

const controlClass = computed(() =>
  cn(
    inputVariants({ variant: props.variant, size: props.size }),
    'pointer-coarse:min-h-11',
    props.variant === 'ghost' ? 'px-1 text-center' : isSmall.value ? 'pl-8' : 'pl-10',
    // Kept while empty, so choosing a value never narrows the field.
    props.clearable && props.variant !== 'ghost' && 'pr-9 pointer-coarse:pr-11',
    open.value && 'border-brand ring-2 ring-brand/20',
    // The browser's own icon is hidden but covers the field, so a tap anywhere opens the phone's picker.
    props.mode === 'native' && [
      '[&::-webkit-calendar-picker-indicator]:absolute [&::-webkit-calendar-picker-indicator]:inset-0',
      '[&::-webkit-calendar-picker-indicator]:size-full [&::-webkit-calendar-picker-indicator]:opacity-0',
    ],
  ),
);

watch(open, (isOpen) => {
  if (isOpen) {
    leftField = false;
  } else {
    emit('blur');
  }
});

function openWhileTyping(): void {
  if (props.mode === 'type' && props.variant !== 'ghost' && !open.value) {
    typing.value = true;
    open.value = true;
  }
}

function commitAndClose(): void {
  emit('commit');
  open.value = false;
}

/** Escape closes the picker first; the form would otherwise also leave the field. */
function closeWhileTyping(event: Event): void {
  if (open.value) {
    event.preventDefault();
    open.value = false;
  }
}

function keepOpenInField(event: CustomEvent<{ originalEvent: Event }>): void {
  if (root.value?.contains(event.detail.originalEvent.target as Node | null)) {
    event.preventDefault();
  } else {
    leftField = true;
  }
}

function returnToInput(event: Event): void {
  if (typing.value) {
    event.preventDefault();
    if (!leftField) {
      input.value?.focus();
    }
  }
  typing.value = false;
}

function openFromKeyboard(event: Event): void {
  if (props.mode === 'type' && props.variant !== 'ghost' && !props.disabled) {
    event.preventDefault();
    open.value = true;
  }
}
</script>
