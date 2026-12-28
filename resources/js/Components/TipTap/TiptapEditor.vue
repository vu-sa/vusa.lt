<template>
  <div
    class="tiptap-editor relative focus-within:z-20"
    :class="[
      `tiptap-editor--${preset}`,
      isFramed && ['tiptap-editor--framed', textareaVariants()],
      compactHeight && 'tiptap-editor--compact-height',
      // Muted, not half-transparent like a one-line field: a whole text still has to be readable.
      disabled && 'text-muted-foreground',
    ]"
  >
    <p v-if="contentError" class="p-3 text-sm text-destructive" role="alert">
      {{ $t('editor.unsupported_content') }}
    </p>
    <template v-if="editor && !disabled">
      <TiptapContextMenus
        ref="contextMenus"
        :editor
        :show-bold
        :disable-links="!linksEnabled"
        :wiki-only="wikiLinksOnly"
        :text-bubble="!showToolbar"
        :image-menu="preset === 'full'"
        :button-links="tools.buttonLink"
      />
      <TiptapInsertDialogs
        v-if="hasInsertTools(tools) && showToolbar"
        ref="insertDialogs"
        :editor
      />
    </template>

    <TiptapToolbarRow v-if="editor && showToolbar && !disabled">
      <Select
        v-if="tools.headingLevels.length"
        :model-value="commands.currentHeadingLevel.value"
        @update:model-value="commands.setHeadingLevel($event as string)"
      >
        <SelectTrigger
          size="sm"
          class="h-8 w-28 shrink-0 border-transparent bg-transparent text-xs shadow-none hover:bg-accent"
          data-testid="tiptap-heading-select"
          :aria-label="$t('rich-content.text_style')"
        >
          <!-- Reka copies the option's text once, possibly before the translations load. -->
          <SelectValue>{{ headingLevelLabel(commands.currentHeadingLevel.value) }}</SelectValue>
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="paragraph">
            {{ headingLevelLabel('paragraph') }}
          </SelectItem>
          <SelectItem v-for="level in tools.headingLevels" :key="level" :value="String(level)">
            {{ headingLevelLabel(level) }}
          </SelectItem>
        </SelectContent>
      </Select>
      <Separator v-if="tools.headingLevels.length" orientation="vertical" class="mx-0.5 h-5" />

      <TiptapFormattingButtons :editor :show-bold />

      <TiptapToolButton
        v-if="linksEnabled"
        toggle
        data-testid="tiptap-link"
        :active="editor.isActive('link')"
        :label="$t('rich-content.link')"
        @click="contextMenus?.openLinkDialog()"
      >
        <Link />
      </TiptapToolButton>

      <template v-if="tools.lists">
        <Separator orientation="vertical" class="mx-0.5 h-5" />
        <TiptapListButtons :editor />
      </template>

      <template v-if="hasInsertTools(tools)">
        <Separator orientation="vertical" class="mx-0.5 h-5" />
        <TiptapInsertMenu :editor :tools @open="insertDialogs?.open($event)" />
      </template>

      <template v-if="hasMoreMenu" #end>
        <TiptapMoreMenu :editor :tools show-history />
        <div class="hidden items-center gap-0.5 sm:flex">
          <TiptapToolButton
            :label="$t('common.undo')"
            :disabled="!editor.can().undo()"
            @click="editor.chain().focus().undo().run()"
          >
            <Undo2 />
          </TiptapToolButton>
          <TiptapToolButton
            :label="$t('common.redo')"
            :disabled="!editor.can().redo()"
            @click="editor.chain().focus().redo().run()"
          >
            <Redo2 />
          </TiptapToolButton>
        </div>
      </template>
    </TiptapToolbarRow>

    <div
      ref="contentBox"
      :style="
        draggedHeight === null ? undefined : { height: `${draggedHeight}px`, maxHeight: 'none' }
      "
      :class="[
        // The editable fills the box, so a click below the last line still lands in it.
        'tiptap-content flex flex-col [&_.ProseMirror]:grow',
        { 'min-h-48': isMultiLine },
        { 'tiptap-content--prose': isProse },
      ]"
    >
      <EditorContent :editor class="flex shrink-0 grow flex-col" />
    </div>

    <FieldResizeHandle
      v-if="isResizable"
      v-model:height="draggedHeight"
      :target="contentBox"
      data-testid="tiptap-resize"
    />
  </div>
</template>

<script setup lang="ts">
import { Link, Undo2, Redo2 } from '@lucide/vue';
import { type AnyExtension, Extension } from '@tiptap/core';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, nextTick, ref, watch, onBeforeUnmount, useTemplateRef } from 'vue';

import './accessible-image-commands.d.ts';

import { CONTENT_EDITOR_CONTEXT } from '@/Components/RichContent/contentEditorContext';
import { collectHeadingIds } from '@/Components/RichContent/headingAnchors';
import { FieldResizeHandle } from '@/Components/ui/field-resize';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { Separator } from '@/Components/ui/separator';
import { textareaVariants } from '@/Components/ui/textarea';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { latinizeId } from '@/Utils/String';

import { useTiptapCommands } from './composables/useTiptapCommands';
import { useTiptapFileUpload } from './composables/useTiptapFileUpload';
import { KnowledgeLinkAttribute } from './extensions/KnowledgeLinkAttribute';
import { type EditorPreset, getExtensionsForPreset } from './extensions/presets';
import { Typography } from './extensions/Typography';
import { linkTargetProvider } from './linkTargets';
import { normalizeContent } from './normalizeContent';
import { editorSlashItems, SlashMenu } from './slashMenu';
import TiptapContextMenus from './TiptapContextMenus.vue';
import TiptapFormattingButtons from './TiptapFormattingButtons.vue';
import TiptapInsertDialogs from './TiptapInsertDialogs.vue';
import TiptapInsertMenu from './TiptapInsertMenu.vue';
import TiptapListButtons from './TiptapListButtons.vue';
import TiptapMoreMenu from './TiptapMoreMenu.vue';
import TiptapToolbarRow from './TiptapToolbarRow.vue';
import TiptapToolButton from './TiptapToolButton.vue';
import { headingLevelLabel } from './toolbarOptions';
import { hasInsertTools, profileForPreset, toolsFor, type ToolbarProfile } from './toolbarProfiles';

import './tiptap-base.css';

const fieldLabelId = useFieldLabel()?.value;

const props = withDefaults(
  defineProps<{
    /** Extension schema: 'minimal' | 'marks' | 'full' */
    preset?: EditorPreset;
    /** Controls the toolbar offers; defaults to everything the preset supports. */
    tools?: ToolbarProfile;
    /** Content (JSON object or HTML string) */
    modelValue: string | Record<string, unknown> | null;
    /** Output HTML instead of JSON */
    html?: boolean;
    disableTables?: boolean;
    disableLinks?: boolean;
    /** Links may point only at wiki articles (the article summary): the link dialog offers just the Wiki tab. */
    wikiLinksOnly?: boolean;
    maxCharacters?: number;
    placeholder?: string;
    /** Language of the text, for spell checking and quotation marks; page and news editors take it from their form. */
    lang?: string;
    /** Id of the visible label when the editor is not inside a `FormFieldWrapper`. */
    labelledby?: string;
    /** Keep controls next to a selection instead of reserving space above the editor. */
    toolbar?: 'inline' | 'bubble';
    /** Hide bold where the surrounding component already enforces a bold display style. */
    showBold?: boolean;
    /**
     * One hairline field box with a tinted toolbar row. Defaults on for an inline toolbar;
     * text edited on the page itself (bubble toolbar) stays unframed.
     */
    framed?: boolean;
    /** Feature extensions (e.g. wiki links); read once when the editor is created. */
    extensions?: AnyExtension[];
    /**
     * Let the writer drag the field taller, like a textarea. Defaults on for framed form
     * fields; editors on the page itself grow with their text.
     */
    resizable?: boolean;
    /** Starts as tall as one line of text instead of a writing area; for short entries in a list. */
    compactHeight?: boolean;
    /** Shows the text in the same field without letting anyone change it. */
    disabled?: boolean;
  }>(),
  {
    preset: 'full',
    tools: undefined,
    lang: undefined,
    html: false,
    disableTables: false,
    toolbar: 'inline',
    showBold: true,
    framed: undefined,
    extensions: () => [],
    resizable: undefined,
  },
);

const emit = defineEmits<{
  'update:modelValue': [value: string | Record<string, unknown> | null];
}>();

const insertDialogs = useTemplateRef<InstanceType<typeof TiptapInsertDialogs>>('insertDialogs');
const contextMenus = useTemplateRef<InstanceType<typeof TiptapContextMenus>>('contextMenus');

const showToolbar = computed(() => props.toolbar !== 'bubble');
/** Longer text reads like the published page; a `marks` line takes the type of the element it sits in. */
const isProse = computed(() => props.preset !== 'marks');
const isFramed = computed(() => props.framed ?? showToolbar.value);
const isResizable = computed(() => !props.disabled && (props.resizable ?? isFramed.value));
const isMultiLine = computed(() => isFramed.value && props.preset === 'full');

const contentBox = useTemplateRef<HTMLElement>('contentBox');
const draggedHeight = ref<number | null>(null);

const tools = computed(() =>
  toolsFor(props.tools ?? profileForPreset(props.preset), { disableTables: props.disableTables }),
);
const hasMoreMenu = computed(() => {
  const t = tools.value;
  return t.lists || t.blockquote || t.clearFormatting || t.alignment || t.tag || t.headingStyle;
});
const contentContext = inject(CONTENT_EDITOR_CONTEXT, undefined);
const contentLang = computed(() => props.lang ?? contentContext?.form.lang ?? 'lt');

const linksEnabled = computed(
  () =>
    !props.disableLinks &&
    Boolean(editor.value?.schema.marks.link) &&
    (!props.wikiLinksOnly || linkTargetProvider(editor.value) !== null),
);

const { handleFileDrop, handleFilePaste, clearPendingUploads } = useTiptapFileUpload();

/** ⌘K / Ctrl+K opens the link dialog, as in most editors. */
const LinkShortcut = Extension.create({
  name: 'linkDialogShortcut',
  addKeyboardShortcuts() {
    return {
      'Mod-k': () => {
        if (!linksEnabled.value) return false;
        contextMenus.value?.openLinkDialog();
        return true;
      },
    };
  },
});

const placeholderText =
  props.placeholder ??
  $t(
    props.preset === 'full'
      ? 'rich-content.text_placeholder_blocks'
      : 'rich-content.text_placeholder',
  );
const extensions = [
  ...getExtensionsForPreset(props.preset, {
    placeholder: placeholderText,
    maxCharacters: props.maxCharacters ?? null,
    disableTables: props.disableTables,
    disableLinks: props.disableLinks,
    onFileDrop: props.preset === 'full' ? handleFileDrop : undefined,
    onFilePaste: props.preset === 'full' ? handleFilePaste : undefined,
  }),
  LinkShortcut,
  Typography.configure({ lang: () => contentLang.value }),
  ...(props.preset === 'full'
    ? [
        SlashMenu.configure({
          // A dialog takes focus, which closes an editor on the page itself, so media stays with the toolbar.
          items: () =>
            editorSlashItems(
              tools.value,
              showToolbar.value ? (dialog) => insertDialogs.value?.open(dialog) : undefined,
            ),
        }),
      ]
    : []),
  KnowledgeLinkAttribute,
  ...props.extensions,
];

const labelId = props.labelledby ?? fieldLabelId;
const contentError = ref(false);
const editor = useEditor({
  editable: !props.disabled,
  enableContentCheck: true,
  onContentError: ({ editor: currentEditor }) => {
    contentError.value = true;
    currentEditor.setEditable(false);
  },
  editorProps: {
    attributes: {
      // On the canvas no label stands beside the text, so its placeholder names it.
      ...(labelId ? { 'aria-labelledby': labelId } : { 'aria-label': placeholderText }),
      // Long text scrolls, so the keyboard still has to reach it.
      ...(props.disabled && { 'aria-readonly': 'true', tabindex: '0' }),
      lang: contentLang.value,
      class: [
        'focus:outline-none w-full',
        !props.compactHeight && 'min-h-[80px]',
        // 16px on a phone: iOS Safari zooms into anything smaller.
        isFramed.value ? 'text-base leading-relaxed sm:text-sm' : '',
        props.compactHeight ? 'px-3 py-1' : isFramed.value ? 'px-4 py-3' : 'px-3 py-2',
        isProse.value && 'rc-prose-editing tracking-normal',
      ]
        .filter(Boolean)
        .join(' '),
    },
  },
  extensions,
  content: normalizeContent(props.modelValue),
  onUpdate: () => {
    if (contentError.value) return;
    if (props.preset === 'full') {
      updateHeadingIds();
    }

    nextTick(() => {
      if (props.html) {
        emit('update:modelValue', editor.value?.getHTML() ?? null);
      } else {
        emit('update:modelValue', editor.value?.getJSON() ?? null);
      }
    });
  },
});

const commands = useTiptapCommands(editor);

defineExpose({ focus: () => editor.value?.commands.focus('end') });

// Heading ID generation for TOC support. Anchors the block loaded with survive a retitle;
// a heading typed now follows its text.
const lockedHeadingIds = collectHeadingIds(props.modelValue);

function updateHeadingIds() {
  if (!editor.value) return;

  const innerHeadings: { level: number; text: string; id: string }[] = [];
  const transaction = editor.value.state.tr;

  editor.value.state.doc.descendants((node, pos) => {
    if (node.type.name === 'heading') {
      const base =
        (lockedHeadingIds.has(node.attrs.id) ? node.attrs.id : latinizeId(node.textContent)) ||
        'heading';
      let id = base;

      let counter = 1;
      while (innerHeadings.some((heading) => heading.id === id)) {
        id = `${base}-${counter}`;
        counter++;
      }

      if (node.attrs.id !== id) {
        transaction.setNodeAttribute(pos, 'id', id);
      }

      innerHeadings.push({
        level: node.attrs.level,
        text: node.textContent,
        id,
      });
    }
  });

  transaction.setMeta('addToHistory', false);
  transaction.setMeta('preventUpdate', true);

  editor.value.view.dispatch(transaction);
}

watch(
  () => props.modelValue,
  (value) => {
    if (!editor.value) return;
    const current = props.html ? editor.value.getHTML() : editor.value.getJSON();
    if (JSON.stringify(current) !== JSON.stringify(value))
      editor.value.commands.setContent(normalizeContent(value), { emitUpdate: false });
  },
  { deep: true },
);

watch(
  () => props.disabled,
  (disabled) => editor.value?.setEditable(!disabled && !contentError.value, false),
);

onBeforeUnmount(() => {
  clearPendingUploads();
  editor.value?.destroy();
});
</script>

<style scoped>
.tiptap-editor {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.tiptap-editor--framed {
  gap: 0;
}

.tiptap-content {
  min-height: 80px;
  max-height: 400px;
  overflow-y: auto;
}

.tiptap-editor--compact-height .tiptap-content {
  min-height: 0;
  max-height: none;
}

/* Rich-content blocks get more room — a keyhole editing viewport for a full article
   discourages exactly the long-form writing this preset exists to support. */
.tiptap-content--prose {
  max-height: min(70vh, 40rem);
}

.tiptap-editor--full .tiptap-content {
  min-height: 120px;
}

.tiptap-editor--minimal .tiptap-content {
  min-height: 60px;
}
</style>
