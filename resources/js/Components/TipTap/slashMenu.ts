import {
  Film,
  Heading2,
  Heading3,
  Heading4,
  ImagePlus,
  List,
  ListChecks,
  ListOrdered,
  Minus,
  Quote,
  SquarePlay,
  Table2,
} from '@lucide/vue';
/** The "/" menu: each item deletes the typed "/query", then applies its block command. */
import { type Editor, Extension, type Range } from '@tiptap/core';
import { PluginKey } from '@tiptap/pm/state';
import { Suggestion } from '@tiptap/suggestion';
import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import { createSuggestionRenderer } from './composables/createSuggestionRenderer';
import TiptapSlashMenu from './TiptapSlashMenu.vue';
import { headingLevelLabel } from './toolbarOptions';
import type { ToolbarTools } from './toolbarProfiles';

export type InsertDialog = 'image' | 'youtube' | 'video';

export interface SlashCommandItem {
  title: string;
  icon: Component;
  command: (props: { editor: Editor; range: Range }) => void;
}

const headingIcons = { 2: Heading2, 3: Heading3, 4: Heading4 } as const;

function headingItem(level: 2 | 3 | 4, title: string): SlashCommandItem {
  return {
    title,
    icon: headingIcons[level],
    command: ({ editor, range }) =>
      editor.chain().focus().deleteRange(range).setHeading({ level }).run(),
  };
}

function listItems(): SlashCommandItem[] {
  return [
    {
      title: $t('rich-content.bullet_list'),
      icon: List,
      command: ({ editor, range }) =>
        editor.chain().focus().deleteRange(range).toggleBulletList().run(),
    },
    {
      title: $t('rich-content.ordered_list'),
      icon: ListOrdered,
      command: ({ editor, range }) =>
        editor.chain().focus().deleteRange(range).toggleOrderedList().run(),
    },
  ];
}

export function notesSlashItems(): SlashCommandItem[] {
  return [
    headingItem(2, $t('Skyriaus antraštė')),
    ...listItems(),
    {
      title: $t('Užduočių sąrašas'),
      icon: ListChecks,
      command: ({ editor, range }) =>
        editor.chain().focus().deleteRange(range).toggleTaskList().run(),
    },
  ];
}

/** The same blocks the editor's toolbar offers; media needs `openDialog`, so without it they are left out. */
export function editorSlashItems(
  tools: ToolbarTools,
  openDialog?: (dialog: InsertDialog) => void,
): SlashCommandItem[] {
  const dialogItem = (dialog: InsertDialog, title: string, icon: Component): SlashCommandItem => ({
    title,
    icon,
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).run();
      openDialog?.(dialog);
    },
  });

  return [
    ...tools.headingLevels.map((level) =>
      headingItem(
        level,
        $t('rich-content.heading_with_level', { level: headingLevelLabel(level) }),
      ),
    ),
    ...(tools.lists ? listItems() : []),
    ...(tools.blockquote
      ? [
          {
            title: $t('rich-content.blockquote'),
            icon: Quote,
            command: ({ editor, range }) =>
              editor.chain().focus().deleteRange(range).toggleBlockquote().run(),
          } satisfies SlashCommandItem,
        ]
      : []),
    ...(tools.image && openDialog
      ? [dialogItem('image', $t('rich-content.select_image'), ImagePlus)]
      : []),
    ...(tools.youtube && openDialog
      ? [dialogItem('youtube', $t('rich-content.insert_youtube'), SquarePlay)]
      : []),
    ...(tools.video && openDialog
      ? [dialogItem('video', $t('rich-content.insert_video'), Film)]
      : []),
    ...(tools.table
      ? [
          {
            title: $t('rich-content.insert_table'),
            icon: Table2,
            command: ({ editor, range }) =>
              editor
                .chain()
                .focus()
                .deleteRange(range)
                .insertTable({ rows: 3, cols: 3, withHeaderRow: true })
                .run(),
          } satisfies SlashCommandItem,
        ]
      : []),
    ...(tools.horizontalRule
      ? [
          {
            title: $t('rich-content.insert_horizontal_rule'),
            icon: Minus,
            command: ({ editor, range }) =>
              editor.chain().focus().deleteRange(range).setHorizontalRule().run(),
          } satisfies SlashCommandItem,
        ]
      : []),
  ];
}

const plain = (value: string) =>
  value
    .toLowerCase()
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '');

export function filterSlashItems(items: SlashCommandItem[], query: string): SlashCommandItem[] {
  return items.filter((item) => plain(item.title).includes(plain(query)));
}

export interface SlashMenuOptions {
  items: () => SlashCommandItem[];
  /** On for page text, where a "/" inside a sentence is just a slash. */
  startOfLine: boolean;
}

export const SlashMenu = Extension.create<SlashMenuOptions>({
  name: 'slashMenu',
  addOptions() {
    return { items: () => [], startOfLine: true };
  },
  addProseMirrorPlugins() {
    const pluginKey = new PluginKey('slashMenu');

    return [
      Suggestion<SlashCommandItem, SlashCommandItem>({
        pluginKey,
        editor: this.editor,
        char: '/',
        startOfLine: this.options.startOfLine,
        items: ({ query }) => filterSlashItems(this.options.items(), query),
        command: ({ editor, range, props: item }) => item.command({ editor, range }),
        render: createSuggestionRenderer<SlashCommandItem, SlashCommandItem>(
          TiptapSlashMenu,
          pluginKey,
        ),
      }),
    ];
  },
});
