<template>
  <div ref="containerRef" class="relative">
    <p v-if="contentError" class="text-sm text-destructive" role="alert">
      {{ $t('editor.unsupported_content') }}
    </p>
    <template v-if="editable">
      <RCSmartTiptapToolbar v-if="editor" :editor :container-ref />

      <TiptapContextMenus
        v-if="editor"
        :editor
        :text-bubble="false"
        hide-table-menu
        image-menu
        button-links
      />
      <TiptapInsertDialogs v-if="editor" ref="insertDialogs" :editor />

      <EditorContent :editor="editor ?? undefined" />
    </template>

    <TiptapDisplay v-else :element />
  </div>
</template>

<script setup lang="ts">
import { Editor, EditorContent } from '@tiptap/vue-3';
import { trans as $t } from 'laravel-vue-i18n';
import { inject, ref, shallowRef, useTemplateRef, watch, onMounted, onBeforeUnmount } from 'vue';

import { useTiptapFileUpload } from '@/Components/TipTap/composables/useTiptapFileUpload';
import { createFullExtensions } from '@/Components/TipTap/extensions/presets';
import { Typography } from '@/Components/TipTap/extensions/Typography';
import { normalizeContent } from '@/Components/TipTap/normalizeContent';
import RCSmartTiptapToolbar from '@/Components/TipTap/RCSmartTiptapToolbar.vue';
import { editorSlashItems, SlashMenu } from '@/Components/TipTap/slashMenu';
import TiptapContextMenus from '@/Components/TipTap/TiptapContextMenus.vue';
import TiptapInsertDialogs from '@/Components/TipTap/TiptapInsertDialogs.vue';
import { toolsFor } from '@/Components/TipTap/toolbarProfiles';

import { CONTENT_EDITOR_CONTEXT } from '../contentEditorContext';
import TiptapDisplay from './TiptapDisplay.vue';

import '@/Components/TipTap/tiptap-base.css';

const props = withDefaults(
  defineProps<{
    element: {
      id?: number;
      type?: string;
      html?: string | null;
      json_content?: Record<string, unknown> | null;
      options?: Record<string, unknown> | null;
    };
    editable?: boolean;
    blockKey?: string;
  }>(),
  { editable: true },
);

const emit = defineEmits<(e: 'update:element', value: typeof props.element) => void>();

const containerRef = ref<HTMLElement | null>(null);
const editor = shallowRef<Editor | null>(null);
const contentError = ref(false);
const insertDialogs = useTemplateRef<InstanceType<typeof TiptapInsertDialogs>>('insertDialogs');
const contentLang = inject(CONTENT_EDITOR_CONTEXT, undefined)?.form.lang ?? 'lt';

const { handleFileDrop, handleFilePaste, clearPendingUploads } = useTiptapFileUpload();

function initEditor(): void {
  if (editor.value || !props.editable) return;

  editor.value = new Editor({
    enableContentCheck: true,
    onContentError: ({ editor: currentEditor }) => {
      contentError.value = true;
      currentEditor.setEditable(false);
    },
    content: normalizeContent(props.element.json_content ?? null),
    editorProps: {
      attributes: {
        'aria-label': $t('rich-content.content'),
        lang: contentLang,
        class: 'rc-prose-editing tracking-normal focus:outline-none min-h-[80px]',
      },
    },
    extensions: [
      ...createFullExtensions({
        placeholder: $t('rich-content.text_placeholder_blocks'),
        onFileDrop: handleFileDrop,
        onFilePaste: handleFilePaste,
      }),
      Typography.configure({ lang: () => contentLang }),
      SlashMenu.configure({
        items: () =>
          editorSlashItems(toolsFor('full'), (dialog) => insertDialogs.value?.open(dialog)),
      }),
    ],
    editable: true,
    onUpdate: ({ editor: currentEditor }) => {
      if (contentError.value) return;
      emit('update:element', {
        ...props.element,
        json_content: currentEditor.getJSON(),
      });
    },
  });
}

onMounted(() => {
  if (props.editable) {
    initEditor();
  }
});

watch(
  () => props.editable,
  (val) => {
    if (val) {
      initEditor();
    } else if (editor.value) {
      editor.value.destroy();
      editor.value = null;
    }
  },
);

watch(
  () => props.element.json_content,
  (newContent) => {
    if (!editor.value) return;
    // Heading ids are assigned document-wide by the parent; re-setting content for them alone moves the caret.
    const withoutIds = (value: unknown) =>
      JSON.stringify(value, (key, child) => (key === 'id' ? undefined : child));
    const isSame = withoutIds(editor.value.getJSON()) === withoutIds(newContent);
    if (!isSame) {
      editor.value.commands.setContent(normalizeContent(newContent ?? null), { emitUpdate: false });
    }
  },
);

onBeforeUnmount(() => {
  clearPendingUploads();
  editor.value?.destroy();
  editor.value = null;
});
</script>
