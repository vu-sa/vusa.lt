<template>
  <TransitionGroup
    tag="ol"
    class="relative flex flex-col gap-2"
    enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
    enter-from-class="-translate-y-2 opacity-0"
    leave-active-class="absolute inset-x-0 transition duration-150 ease-in motion-reduce:transition-none"
    leave-to-class="-translate-y-1 opacity-0"
    move-class="transition-transform duration-200 ease-out motion-reduce:transition-none"
  >
    <li
      v-for="(row, index) in rows"
      :key="row.key"
      class="flex items-start gap-2"
      data-testid="highlight-row"
    >
      <span
        :id="`${id}-${row.key}`"
        :class="[
          'mt-3 flex size-5 shrink-0 items-center justify-center rounded-xs text-2xs font-bold transition-colors duration-300 select-none motion-reduce:transition-none',
          row.html ? 'bg-brand-fill text-brand-foreground' : 'bg-secondary text-muted-foreground',
        ]"
      >
        {{ index + 1 }}
      </span>
      <div class="relative min-w-0 flex-1">
        <TiptapEditor
          :ref="(editor) => setEditor(row.key, editor)"
          :model-value="row.html"
          preset="marks"
          toolbar="bubble"
          html
          framed
          compact-height
          :resizable="false"
          :max-characters="500"
          :placeholder="
            index === 0
              ? $t('pvz. Registruotis galima iki spalio 1 d.')
              : $t('pvz. Atsakymas per 10 darbo dienų')
          "
          :labelledby="[fieldLabelId, `${id}-${row.key}`].filter(Boolean).join(' ')"
          :extensions="[rowKeys(row.key)]"
          class="[&_.tiptap-content]:pr-10"
          @update:model-value="update(row, $event as string)"
        />
        <Button
          v-if="row.html"
          type="button"
          variant="ghost"
          size="icon"
          class="absolute top-0.5 right-0.5 z-30 size-10 text-muted-foreground"
          :aria-label="`${$t('Šalinti')} ${index + 1}`"
          @click="remove(row.key)"
        >
          <X class="size-4" aria-hidden="true" />
        </Button>
      </div>
    </li>
  </TransitionGroup>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';
import { Extension } from '@tiptap/core';
import { trans as $t } from 'laravel-vue-i18n';
import { nextTick, ref, useId, watch } from 'vue';

import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { stripHtml } from '@/Utils/html';

const MAX_HIGHLIGHTS = 3;

interface Row {
  key: number;
  html: string;
}

/** Inline HTML, one entry per point; blank rows never reach the model. */
const highlights = defineModel<string[] | null>();

const id = useId();
const fieldLabelId = useFieldLabel()?.value;

const rows = ref<Row[]>([]);
let nextKey = 0;

/** A point is one line of text: pasted paragraphs and line breaks become spaces. */
function inline(html: string): string {
  if (!stripHtml(html).trim()) return '';
  return html
    .replace(/<\/p>\s*<p[^>]*>|<br[^>]*>/g, ' ')
    .replace(/^<p[^>]*>|<\/p>$/g, '')
    .trim();
}

const filled = () => rows.value.map((row) => inline(row.html)).filter(Boolean);

/** One blank row waits at the end while there is room for another point. */
function keepBlankRow(): void {
  if (rows.value.length < MAX_HIGHLIGHTS && rows.value.at(-1)?.html !== '')
    rows.value.push({ key: nextKey++, html: '' });
}

// Only a change from outside (a restored copy, a saved record) rebuilds the rows; an echo of typing would move the cursor.
watch(
  highlights,
  (value) => {
    const incoming = (value ?? []).filter((html) => inline(html));
    if (rows.value.length && JSON.stringify(incoming.map(inline)) === JSON.stringify(filled()))
      return;
    rows.value = incoming.map((html, index) => ({
      key: rows.value[index]?.key ?? nextKey++,
      html,
    }));
    keepBlankRow();
  },
  { immediate: true },
);

function commit(): void {
  keepBlankRow();
  highlights.value = filled();
}

function update(row: Row, html: string): void {
  row.html = inline(html) && html;
  commit();
}

const editors = new Map<number, { focus: () => void }>();

function setEditor(key: number, editor: unknown): void {
  if (editor) editors.set(key, editor as { focus: () => void });
  else editors.delete(key);
}

function focusRow(index: number): void {
  const row = rows.value[index];
  if (row) editors.get(row.key)?.focus();
}

function remove(key: number): void {
  const index = rows.value.findIndex((row) => row.key === key);
  if (index < 0) return;
  rows.value.splice(index, 1);
  commit();
  void nextTick(() => focusRow(Math.max(0, index - 1)));
}

/** Enter moves on instead of starting a paragraph; Backspace in a blank row takes it away. */
function rowKeys(key: number) {
  const next = () => {
    focusRow(rows.value.findIndex((row) => row.key === key) + 1);
    return true;
  };

  return Extension.create({
    name: 'highlightRowKeys',
    priority: 1000,
    addKeyboardShortcuts: () => ({
      Enter: next,
      'Shift-Enter': next,
      Backspace: ({ editor }) => {
        if (!editor.isEmpty) return false;
        remove(key);
        return true;
      },
    }),
  });
}
</script>
