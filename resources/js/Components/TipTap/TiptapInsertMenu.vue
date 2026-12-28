<template>
  <!-- Non-modal, and dialogs mount outside the menu: a modal menu closing while a
       dialog opens leaves reka's pointer-events lock on <body>. -->
  <DropdownMenu :modal="false">
    <DropdownMenuTrigger as-child>
      <Button
        type="button"
        size="sm"
        voice="sentence"
        variant="ghost"
        class="gap-1 px-2"
        data-testid="tiptap-insert-menu"
        :title="$t('common.insert')"
      >
        <IFluentAdd20Regular />
        <span class="hidden sm:inline">{{ $t('common.insert') }}</span>
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent data-rc-smart-toolbar-layer align="start" class="w-56">
      <DropdownMenuItem
        v-if="tools.image"
        data-testid="tiptap-insert-image"
        @select="$emit('open', 'image')"
      >
        <IFluentImage24Regular />
        {{ $t('rich-content.select_image') }}
      </DropdownMenuItem>
      <DropdownMenuItem
        v-if="tools.youtube"
        data-testid="tiptap-insert-youtube"
        @select="$emit('open', 'youtube')"
      >
        <IFluentVideoClip24Regular />
        {{ $t('rich-content.insert_youtube') }}
      </DropdownMenuItem>
      <DropdownMenuItem
        v-if="tools.video"
        data-testid="tiptap-insert-video"
        @select="$emit('open', 'video')"
      >
        <IFluentVideo24Regular />
        {{ $t('rich-content.insert_video') }}
      </DropdownMenuItem>
      <DropdownMenuItem
        v-if="tools.table && !editor.isActive('table')"
        data-testid="tiptap-insert-table"
        @select="commands.insertTable()"
      >
        <IFluentTableAdd24Regular />
        {{ $t('rich-content.insert_table') }}
      </DropdownMenuItem>
      <DropdownMenuItem
        v-if="tools.horizontalRule"
        data-testid="tiptap-insert-rule"
        @select="commands.insertHorizontalRule()"
      >
        <IFluentLineHorizontal120Regular />
        {{ $t('rich-content.insert_horizontal_rule') }}
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import type { Editor } from '@tiptap/core';
import { trans as $t } from 'laravel-vue-i18n';
import IFluentAdd20Regular from '~icons/fluent/add20-regular';
import IFluentImage24Regular from '~icons/fluent/image24-regular';
import IFluentLineHorizontal120Regular from '~icons/fluent/line-horizontal-1-20-regular';
import IFluentTableAdd24Regular from '~icons/fluent/table-add24-regular';
import IFluentVideoClip24Regular from '~icons/fluent/video-clip24-regular';
import IFluentVideo24Regular from '~icons/fluent/video24-regular';

import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

import { useTiptapCommands } from './composables/useTiptapCommands';
import type { InsertDialog } from './slashMenu';
import type { ToolbarTools } from './toolbarProfiles';

const props = defineProps<{
  editor: Editor;
  tools: ToolbarTools;
}>();

defineEmits<{ open: [dialog: InsertDialog] }>();

const commands = useTiptapCommands(() => props.editor);
</script>
