<template>
  <RCBlockToolbarShell
    :content :block-key :reference
    :can-move-up :can-move-down :can-delete
    @update:content="$emit('update:content', $event)"
    @move-up="$emit('move-up')"
    @move-down="$emit('move-down')"
    @delete="$emit('delete')"
    @open-form="$emit('open-form')"
  >
    <div class="flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <FieldLabel>{{ $t('rich-content.width') }}</FieldLabel>
        <RCWidthPicker :model-value="currentWidth" :allowed-widths @update:model-value="$emit('update:content', withWidth(content, $event))" />
      </div>
      <FormBlockFields :form-id="content.options?.formId" @update:form-id="setFormId" />
    </div>
  </RCBlockToolbarShell>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import { FieldLabel } from '@/Components/ui/field';

import RCBlockToolbarShell from '../Editor/Fullscreen/RCBlockToolbarShell.vue';
import RCWidthPicker from '../Editor/RCWidthPicker.vue';
import { withWidth } from '../Editor/blockWidth';
import { getContentType, type BlockWidth, type ContentPart } from '../Types';

import FormBlockFields from './FormBlockFields.vue';

const props = defineProps<{
  content: ContentPart;
  blockKey: string;
  reference?: Element | null;
  canMoveUp: boolean;
  canMoveDown: boolean;
  canDelete: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:content', value: ContentPart): void;
  (e: 'move-up'): void;
  (e: 'move-down'): void;
  (e: 'delete'): void;
  (e: 'open-form'): void;
}>();

const contentType = getContentType('form');
const allowedWidths = contentType.allowedWidths ?? [contentType.defaultWidth];
const currentWidth = computed(() => (props.content.options?.width as BlockWidth | undefined) ?? contentType.defaultWidth);

function setFormId(formId: string | null | undefined) {
  emit('update:content', { ...props.content, options: { ...(props.content.options ?? {}), formId: formId ?? null } });
}
</script>
