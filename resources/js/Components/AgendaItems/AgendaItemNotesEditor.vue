<template>
  <div
    :class="[
      'agenda-notes-editor tiptap-editor tiptap-editor--framed relative text-base sm:text-sm',
      textareaVariants(),
    ]"
  >
    <BubbleMenu
      v-if="editor"
      :editor
      plugin-key="notesBubble"
      :should-show="bubbleShouldShow"
      :options="{ placement: 'top', offset: textBubbleOffset(editor) }"
      :append-to="() => bubbleMenuParent(editor!)"
      :class="textBubbleClass"
      data-agenda-notes-menu
    >
      <TiptapFormattingButtons :editor :marks="['bold', 'italic', 'strike']" />
      <TiptapLinkPopover v-model:open="linkOpen" :editor />
    </BubbleMenu>

    <div :class="['overflow-y-auto', contentClass]">
      <EditorContent :editor />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { Editor } from '@tiptap/core';
import Collaboration from '@tiptap/extension-collaboration';
import CollaborationCaret from '@tiptap/extension-collaboration-caret';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import Mention from '@tiptap/extension-mention';
import { Placeholder } from '@tiptap/extensions';
import { PluginKey } from '@tiptap/pm/state';
import type { EditorState } from '@tiptap/pm/state';
import { StarterKit } from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { BubbleMenu } from '@tiptap/vue-3/menus';
import { trans as $t } from 'laravel-vue-i18n';
import { onBeforeUnmount, ref } from 'vue';
import type { Awareness } from 'y-protocols/awareness';
import type * as Y from 'yjs';

import AgendaItemNotesMentionList from '@/Components/AgendaItems/AgendaItemNotesMentionList.vue';
import {
  bubbleMenuParent,
  textBubbleClass,
  textBubbleOffset,
} from '@/Components/TipTap/bubbleMenuVisibility';
import { createSuggestionRenderer } from '@/Components/TipTap/composables/createSuggestionRenderer';
import { notesSlashItems, SlashMenu } from '@/Components/TipTap/slashMenu';
import TiptapFormattingButtons from '@/Components/TipTap/TiptapFormattingButtons.vue';
import TiptapLinkPopover from '@/Components/TipTap/TiptapLinkPopover.vue';
import { textareaVariants } from '@/Components/ui/textarea';
import type { NotesMentionUser } from '@/Composables/useAgendaItemNotes';

import '@/Components/TipTap/tiptap-base.css';
import '@/Components/TipTap/mention.css';

const props = withDefaults(
  defineProps<{
    doc: Y.Doc;
    awareness: Awareness;
    userName: string;
    userColor: string;
    representatives?: NotesMentionUser[];
    editable?: boolean;
    placeholder?: string;
    /** Height limits of the text area; it scrolls inside the frame. */
    contentClass?: string;
  }>(),
  {
    representatives: () => [],
    editable: true,
    placeholder: '',
    contentClass: undefined,
  },
);

const emit = defineEmits<{ htmlChange: [html: string]; contentError: [] }>();

const linkOpen = ref(false);
/** The shared notes hold content this build's schema does not know, so its HTML would be missing it. */
let contentInvalid = false;
const mentionPluginKey = new PluginKey('agendaMention');

/** "@" → mention the meeting's student representatives. */
const mentionSuggestion = {
  char: '@',
  pluginKey: mentionPluginKey,
  items: ({ query }: { query: string }) => {
    const q = query.toLowerCase();
    return props.representatives.filter((user) => user.name.toLowerCase().includes(q)).slice(0, 8);
  },
  render: createSuggestionRenderer<NotesMentionUser, { id: string; label: string }>(
    AgendaItemNotesMentionList,
    mentionPluginKey,
  ),
};

/** Waits a microtask: the Yjs binding renders the reduced content just before it reports `contentError`. */
function reportHtml(instance: Editor): void {
  queueMicrotask(() => {
    if (contentInvalid || instance.isDestroyed) return;
    emit('htmlChange', instance.getHTML());
  });
}

const editor = useEditor({
  editable: props.editable,
  // Without it the Yjs binding deletes unknown nodes from the shared doc, for everyone.
  enableContentCheck: true,
  onContentError: ({ editor: instance }) => {
    contentInvalid = true;
    instance.setEditable(false);
    emit('contentError');
  },
  extensions: [
    // Yjs owns history; StarterKit history would conflict with collaborative undo.
    StarterKit.configure({
      undoRedo: false,
      codeBlock: false,
      code: false,
      horizontalRule: false,
      blockquote: false,
      underline: false,
      heading: { levels: [2] },
      link: {
        openOnClick: false,
      },
    }),
    TaskList,
    TaskItem.configure({ nested: true }),
    SlashMenu.configure({ items: notesSlashItems, startOfLine: false }),
    Mention.configure({
      HTMLAttributes: { class: 'notes-mention' },
      suggestion: mentionSuggestion,
    }),
    Placeholder.configure({
      placeholder: props.placeholder || $t('Rašyk bendras pastabas…'),
    }),
    Collaboration.configure({ document: props.doc }),
    CollaborationCaret.configure({
      provider: { awareness: props.awareness },
      user: { name: props.userName, color: props.userColor },
    }),
  ],
  editorProps: {
    attributes: {
      'aria-label': $t('Pastabos'),
      class: 'rc-prose-editing tracking-normal focus:outline-none px-4 py-3 min-h-24',
    },
  },
  onCreate: ({ editor: instance }) => reportHtml(instance),
  onUpdate: ({ editor: instance }) => reportHtml(instance),
});

// --- Menu visibility (focus-gated so menus never linger when the editor is not active) ---

function bubbleShouldShow({
  editor: instance,
  state,
}: {
  editor: Editor;
  state: EditorState;
}): boolean {
  return linkOpen.value || (instance.isFocused && !state.selection.empty);
}

onBeforeUnmount(() => {
  // The parent owns the shared Y.Doc and awareness across remounts.
  editor.value?.destroy();
});
</script>

<style scoped>
/* Remote collaborators' carets + labels (CollaborationCaret renders these;
 * border/background colours are applied inline from the user colour). */
.agenda-notes-editor :deep(.collaboration-carets__caret) {
  position: relative;
  margin-left: -1px;
  margin-right: -1px;
  border-left: 1px solid;
  border-right: 1px solid;
  word-break: normal;
  pointer-events: none;
}

.agenda-notes-editor :deep(.collaboration-carets__label) {
  position: absolute;
  top: -1.4em;
  left: -1px;
  font-size: 11px;
  font-style: normal;
  font-weight: 600;
  line-height: normal;
  white-space: nowrap;
  user-select: none;
  pointer-events: none;
  color: #fff;
  padding: 0.05rem 0.3rem;
  border-radius: 0.25rem 0.25rem 0.25rem 0;
}

.agenda-notes-editor :deep(.collaboration-carets__selection) {
  border-radius: 0.15rem;
  mix-blend-mode: multiply;
}
</style>
