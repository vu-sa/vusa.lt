<template>
  <div data-slot="agenda-items-editor" class="flex flex-col gap-2">
    <div v-for="(item, index) in items" :key="index" class="flex items-center gap-2">
      <span class="w-5 shrink-0 text-right text-sm text-muted-foreground tabular-nums"
        >{{ index + 1 }}.</span
      >
      <Input
        :ref="(el: unknown) => setInputRef(el, index)"
        :model-value="item"
        :aria-label="$t('action_window.meeting.agenda.item_label', { n: String(index + 1) })"
        :placeholder="$t('action_window.meeting.agenda.placeholder')"
        class="min-w-0 flex-1"
        @update:model-value="(value: string | number) => update(index, String(value))"
        @keydown.enter.prevent="addAfter(index)"
        @keydown.backspace="removeIfEmpty(index, $event)"
      />
      <Button
        type="button"
        data-action="toggle-private"
        :variant="isPrivate(index) ? 'outline' : 'ghost'"
        size="icon"
        :class="[
          'shrink-0',
          isPrivate(index)
            ? 'border-status-attention-border bg-status-attention-surface text-status-attention hover:border-status-attention'
            : 'text-muted-foreground hover:text-foreground',
        ]"
        :aria-pressed="isPrivate(index)"
        :aria-label="
          isPrivate(index)
            ? $t('meetings.privacy.mark_public')
            : $t('meetings.privacy.mark_private')
        "
        :title="
          isPrivate(index)
            ? $t('meetings.privacy.internal_only')
            : $t('meetings.privacy.mark_private')
        "
        @click="togglePrivate(index)"
      >
        <Lock v-if="isPrivate(index)" class="size-4" aria-hidden="true" />
        <LockOpen v-else class="size-4" aria-hidden="true" />
      </Button>
      <Button
        type="button"
        data-action="remove-agenda-item"
        variant="ghost"
        size="icon"
        class="shrink-0 text-muted-foreground hover:text-destructive"
        :aria-label="$t('action_window.meeting.agenda.remove')"
        :disabled="items.length === 1 && !item"
        @click="remove(index)"
      >
        <X class="size-4" />
      </Button>
    </div>

    <StudentNumberWarning :texts="items.filter((_, index) => !isPrivate(index))" />
    <p class="text-xs text-muted-foreground">
      {{ $t('meetings.privacy.creation_hint') }}
    </p>
    <Button
      type="button"
      variant="ghost"
      size="sm"
      class="gap-1.5 self-start"
      @click="addAfter(items.length - 1)"
    >
      <Plus class="size-4" />
      {{ $t('action_window.meeting.agenda.add_another') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { Lock, LockOpen, Plus, X } from '@lucide/vue';
import { nextTick, ref } from 'vue';

import StudentNumberWarning from '@/Components/AgendaItems/StudentNumberWarning.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';

const items = defineModel<string[]>({ required: true });
const privateFlags = defineModel<boolean[]>('privateFlags', { default: () => [] });

const inputs = ref<Array<HTMLInputElement | null>>([]);

const setInputRef = (el: unknown, index: number) => {
  // shadcn's Input forwards attrs onto a real <input>, so the ref is either that
  // element or the component instance wrapping it.
  const instance = el as { $el?: HTMLElement } | HTMLElement | null;
  const root = instance && '$el' in instance ? instance.$el : instance;

  inputs.value[index] =
    (root as HTMLElement | null)?.querySelector?.('input') ?? (root as HTMLInputElement | null);
};

const focus = (index: number) => nextTick(() => inputs.value[index]?.focus());

const isPrivate = (index: number) => Boolean(privateFlags.value[index]);

const togglePrivate = (index: number) => {
  privateFlags.value = items.value.map((_, i) => (i === index ? !isPrivate(i) : isPrivate(i)));
};

const update = (index: number, value: string) => {
  items.value = items.value.map((item, i) => (i === index ? value : item));
};

/** Enter behaves like a list editor: it opens the next line rather than submitting. */
const addAfter = (index: number) => {
  const flags = items.value.map((_, i) => Boolean(privateFlags.value[i]));
  flags.splice(index + 1, 0, false);
  privateFlags.value = flags;
  const next = [...items.value];
  next.splice(index + 1, 0, '');
  items.value = next;
  focus(index + 1);
};

const remove = (index: number) => {
  privateFlags.value = items.value
    .map((_, i) => Boolean(privateFlags.value[i]))
    .filter((_, i) => i !== index);
  const next = items.value.filter((_, i) => i !== index);
  items.value = next.length > 0 ? next : [''];
  focus(Math.max(0, index - 1));
};

/** Backspace on an empty line removes it, the way every list editor behaves. */
const removeIfEmpty = (index: number, event: KeyboardEvent) => {
  if (items.value[index] === '' && items.value.length > 1) {
    event.preventDefault();
    remove(index);
  }
};
</script>
