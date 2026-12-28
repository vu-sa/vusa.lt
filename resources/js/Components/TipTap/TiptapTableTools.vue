<template>
  <div class="flex items-center gap-0.5" data-testid="tiptap-table-tools">
    <TiptapToolButton
      :label="$t('rich-content.table_toggle_header')"
      @click="editor.chain().focus().toggleHeaderRow().run()"
    >
      <IFluentTableFreezeRow24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      :label="$t('common.add_row')"
      @click="editor.chain().focus().addRowAfter().run()"
    >
      <IFluentTableInsertRow24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      :label="$t('common.add_column')"
      @click="editor.chain().focus().addColumnAfter().run()"
    >
      <IFluentTableInsertColumn24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      v-if="editor.can().mergeCells()"
      :label="$t('rich-content.table_merge_cells')"
      @click="editor.chain().focus().mergeCells().run()"
    >
      <IFluentTableCellsMerge24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      v-if="editor.can().splitCell()"
      :label="$t('rich-content.table_split_cell')"
      @click="editor.chain().focus().splitCell().run()"
    >
      <IFluentTableCellsSplit24Regular />
    </TiptapToolButton>
    <Separator orientation="vertical" class="mx-0.5 h-5" />
    <TiptapToolButton
      :label="$t('common.remove_row')"
      @click="editor.chain().focus().deleteRow().run()"
    >
      <IFluentTableDeleteRow24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      :label="$t('common.remove_column')"
      @click="editor.chain().focus().deleteColumn().run()"
    >
      <IFluentTableDeleteColumn24Regular />
    </TiptapToolButton>
    <TiptapToolButton
      :label="$t('rich-content.table_delete')"
      class="text-destructive hover:text-destructive"
      @click="editor.chain().focus().deleteTable().run()"
    >
      <IFluentDelete20Regular />
    </TiptapToolButton>
  </div>
</template>

<script setup lang="ts">
import type { Editor } from '@tiptap/core';
import { trans as $t } from 'laravel-vue-i18n';
import IFluentDelete20Regular from '~icons/fluent/delete20-regular';
import IFluentTableCellsMerge24Regular from '~icons/fluent/table-cells-merge24-regular';
import IFluentTableCellsSplit24Regular from '~icons/fluent/table-cells-split24-regular';
import IFluentTableDeleteColumn24Regular from '~icons/fluent/table-delete-column24-regular';
import IFluentTableDeleteRow24Regular from '~icons/fluent/table-delete-row24-regular';
import IFluentTableFreezeRow24Regular from '~icons/fluent/table-freeze-row24-regular';
import IFluentTableInsertColumn24Regular from '~icons/fluent/table-insert-column24-regular';
import IFluentTableInsertRow24Regular from '~icons/fluent/table-insert-row24-regular';

import { Separator } from '@/Components/ui/separator';

import TiptapToolButton from './TiptapToolButton.vue';

defineProps<{ editor: Editor }>();
</script>
