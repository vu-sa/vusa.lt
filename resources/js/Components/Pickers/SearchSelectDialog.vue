<template>
  <Dialog :open @update:open="$emit('update:open', $event)">
    <DialogTrigger v-if="$slots.trigger" as-child>
      <slot name="trigger" />
    </DialogTrigger>
    <DialogContent
      :show-close-button="false"
      :class="[
        dockedDialogClass,
        'fixed top-auto bottom-0 left-0 flex h-[90dvh] w-full max-w-none',
        'translate-x-0 translate-y-0 flex-col gap-0 overflow-hidden p-0',
        'md:top-1/2 md:bottom-auto md:left-1/2 md:h-[85dvh] md:w-[calc(100%-2rem)]',
        'md:max-w-5xl md:-translate-x-1/2 md:-translate-y-1/2',
      ]"
      @open-auto-focus.prevent
    >
      <SheetHandle class="md:hidden" />
      <DialogHeader class="border-b px-5 py-4 text-left">
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription v-if="description">
          {{ description }}
        </DialogDescription>
      </DialogHeader>

      <div class="flex min-h-0 flex-1 flex-col p-3 sm:p-5">
        <slot
          v-if="open"
          :selected-ids
          :multiple
          :toggle="onToggle"
          :pinned-hits="initialHits ?? []"
        />
      </div>

      <DialogFooter
        class="flex-row flex-wrap items-center justify-between gap-3 border-t px-3 py-3 sm:px-5"
      >
        <Button
          v-if="clearLabel && initialHits?.length"
          variant="ghost"
          voice="sentence"
          class="mr-auto"
          data-testid="search-select-clear"
          @click="clear"
        >
          {{ clearLabel }}
        </Button>
        <span v-else class="text-sm text-muted-foreground">
          {{ $t(':count pasirinkta', { count: String(selectedCount) }) }}
        </span>
        <div class="flex items-center gap-2">
          <Button variant="outline" voice="sentence" @click="cancel">
            {{ $t('common.cancel') }}
          </Button>
          <Button
            variant="brand"
            voice="sentence"
            :disabled="!allowEmpty && selectedCount === 0"
            @click="confirm"
          >
            {{ confirmLabel ?? $t('Pridėti pasirinktus') }}
          </Button>
        </div>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, shallowRef, watch } from 'vue';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/Components/ui/dialog';
import { dockedDialogClass, SheetHandle } from '@/Components/ui/sheet';

const props = defineProps<{
  open: boolean;
  multiple: boolean;
  title: string;
  description?: string;
  confirmLabel?: string;
  /** Hits selected when the dialog opens (pre-checked + pinned first). */
  initialHits?: NormalizedSearchHit[];
  /** Allow confirming with nothing selected (single-select "clear" support). */
  allowEmpty?: boolean;
  /** Names the action that drops the current selection ("Atsieti…"); shown only when there is one. */
  clearLabel?: string;
}>();

const emit = defineEmits<{
  'update:open': [open: boolean];
  confirm: [hits: NormalizedSearchHit[]];
}>();

// Map retains selected hit objects in selection order even after a new search hides them.
const selected = shallowRef<Map<string, NormalizedSearchHit>>(new Map());
const selectedIds = computed(() => new Set(selected.value.keys()));
const selectedCount = computed(() => selected.value.size);

// Reseed on every open so pre-selected hits appear checked and unconfirmed edits discard.
watch(
  () => props.open,
  (open) => {
    if (open) {
      selected.value = new Map((props.initialHits ?? []).map((hit) => [hit.id, hit]));
    }
  },
  { immediate: true },
);

const onToggle = (hit: NormalizedSearchHit) => {
  const next = new Map(selected.value);
  if (next.has(hit.id)) {
    next.delete(hit.id);
  } else {
    if (!props.multiple) {
      next.clear();
    }
    next.set(hit.id, hit);
  }
  selected.value = next;
};

const cancel = () => {
  emit('update:open', false);
};

const clear = () => {
  emit('confirm', []);
  emit('update:open', false);
};

const confirm = () => {
  emit('confirm', [...selected.value.values()]);
  emit('update:open', false);
};
</script>
