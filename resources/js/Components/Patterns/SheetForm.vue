<template>
  <div>
    <Sheet :open @update:open="requestOpenChange">
      <SheetContent
        data-slot="sheet-form"
        :side
        :class="['flex flex-col p-0', sizeClasses]"
        @open-auto-focus="focusInitialField"
        @escape-key-down="closeSubviewFirst"
      >
        <div v-show="subview.close.value" ref="subviewHost" class="h-full min-h-0" />
        <form
          v-show="!subview.close.value"
          class="flex h-full min-h-0 flex-col"
          @submit.prevent="emit('submit')"
        >
          <SheetHeader class="border-b border-border px-6 py-4">
            <SheetTitle class="text-xl font-semibold tracking-tight text-foreground">
              {{ title }}
            </SheetTitle>
            <SheetDescription v-if="description" class="text-sm text-muted-foreground">
              {{ description }}
            </SheetDescription>
          </SheetHeader>

          <slot name="body">
            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-5">
              <FormLocaleSwitch
                v-if="availableLocales.length > 1"
                v-model:locale="locale"
                :available-locales
                :missing-locale-counts
              />
              <FormRequiredNote :note="requiredNote" />
              <slot />

              <ModelTimestamps :created-at :updated-at />

              <div v-if="$slots['danger-zone']" class="border-t border-border pt-5">
                <slot name="danger-zone" />
              </div>
            </div>
          </slot>

          <div
            :class="[
              'flex flex-wrap-reverse items-center justify-end gap-3 border-t border-border bg-card px-6 py-4',
              'pb-[max(1rem,env(safe-area-inset-bottom))]',
            ]"
          >
            <slot name="footer">
              <Button
                variant="ghost"
                type="button"
                class="u-touch"
                @click="requestOpenChange(false)"
              >
                {{ $t('common.cancel') }}
              </Button>

              <Button
                variant="brand"
                type="submit"
                class="u-touch"
                :voice="saveVoice"
                :disabled="processing || disabled"
                data-slot="sheet-form-save"
              >
                <Loader2 v-if="processing" class="size-4 animate-spin" />
                {{ saveLabel ?? $t('common.save') }}
              </Button>
            </slot>
          </div>
        </form>
      </SheetContent>
    </Sheet>

    <ConfirmDialog
      v-model:open="discardOpen"
      :title="$t('Uždaryti neišsaugojus?')"
      :description="$t('Tai, ką įvedei šiame lange, nebus išsaugota.')"
      :cancel-label="$t('Grįžti į redagavimą')"
      :confirm-label="$t('Uždaryti neišsaugojus')"
      destructive
      @confirm="close"
    />
  </div>
</template>

<script setup lang="ts">
import { Loader2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, useTemplateRef } from 'vue';

import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import FormRequiredNote from '@/Components/Patterns/FormRequiredNote.vue';
import ModelTimestamps from '@/Components/Patterns/ModelTimestamps.vue';
import { Button } from '@/Components/ui/button';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
} from '@/Components/ui/sheet';
import { useSheetSide } from '@/Composables/useSheetSide';
import { provideSheetSubview } from '@/Composables/useSheetSubview';

const props = withDefaults(
  defineProps<{
    open: boolean;
    title: string;
    createdAt?: string | null;
    updatedAt?: string | null;
    description?: string;
    requiredNote?: boolean | string;
    saveLabel?: string;
    /** `sentence` when saving rearranges rather than creates or edits (e.g. „Išsaugoti tvarką“). */
    saveVoice?: 'brand' | 'sentence';
    processing?: boolean;
    disabled?: boolean;
    /** Closing by the overlay, Esc or Atšaukti then asks before throwing edits away. */
    dirty?: boolean;
    /** Id of the field to focus on open, instead of the first tabbable element. */
    initialFocus?: string;
    /** Sheet width on desktop; `wide` gives room for a side-by-side live preview from `lg`. */
    size?: 'default' | 'narrow' | 'wide';
    /** Opt-in, as on `FormPage`: bind `v-model:locale` and bind fields to `form.x[locale]`. */
    availableLocales?: Array<'lt' | 'en'>;
    missingLocaleCounts?: Record<string, number>;
  }>(),
  {
    size: 'default',
    availableLocales: () => [],
    missingLocaleCounts: () => ({}),
    description: undefined,
    createdAt: undefined,
    updatedAt: undefined,
    initialFocus: undefined,
    saveLabel: undefined,
    saveVoice: 'brand',
  },
);

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'submit'): void;
  (e: 'cancel'): void;
}>();

const locale = defineModel<'lt' | 'en'>('locale', { default: 'lt' });

const { side, sizeClasses } = useSheetSide(props.size);
const discardOpen = ref(false);
const subview = provideSheetSubview(useTemplateRef<HTMLElement>('subviewHost'));

const closeSubviewFirst = (event: Event) => {
  if (!subview.close.value) return;
  event.preventDefault();
  subview.close.value();
};

const focusInitialField = (event: Event) => {
  const field = props.initialFocus ? document.getElementById(props.initialFocus) : null;

  if (field) {
    event.preventDefault();
    field.focus({ preventScroll: true });
    field.scrollIntoView?.({ block: 'center' });
  }
};

const close = () => {
  emit('cancel');
  emit('update:open', false);
};

const requestOpenChange = (next: boolean) => {
  if (next) {
    emit('update:open', true);
    return;
  }

  if (props.dirty && !props.processing) {
    discardOpen.value = true;
    return;
  }

  close();
};
</script>
